<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Rules;

use MSpirkov\Yii2\Rector\Analyzers\BaseObjectAnalyzer;
use MSpirkov\Yii2\Rector\Resolvers\PropertyTagResolver;
use PhpParser\Node;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Stmt\Expression;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Rector\StaticTypeMapper\Resolver\ClassNameFromObjectTypeResolver;
use Symplify\RuleDocGenerator\Contract\DocumentedRuleInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use yii\base\BaseObject;
use yii\base\Component;

final class ReplaceSetterWithPropertyRector extends AbstractRector implements DocumentedRuleInterface
{
    private const SETTER_METHOD_NAME_PATTERN = '/^set(?<property>[A-Z]\w*)$/';

    /**
     * The classes whose `__get()` and `__set()` a class can inherit for its magic properties to reach its getters and
     * setters. Others, like `BaseActiveRecord` and `DynamicModel`, write an attribute before looking for a setter.
     *
     * @var list<class-string>
     */
    private const KNOWN_MAGIC_ACCESSOR_DECLARING_CLASSES = [BaseObject::class, Component::class];

    private ReflectionProvider $reflectionProvider;

    private PropertyTagResolver $propertyTagResolver;

    private BaseObjectAnalyzer $baseObjectAnalyzer;

    public function __construct(
        ReflectionProvider $reflectionProvider,
        PropertyTagResolver $propertyTagResolver,
        BaseObjectAnalyzer $baseObjectAnalyzer
    ) {
        $this->reflectionProvider = $reflectionProvider;
        $this->propertyTagResolver = $propertyTagResolver;
        $this->baseObjectAnalyzer = $baseObjectAnalyzer;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace a `yii\base\BaseObject` setter call with the equivalent magic-property assignment, '
                . 'when the property is documented via a class-level `@property` or `@property-write` tag '
                . 'whose type matches the setter\'s parameter type. A class whose `__get()`/`__set()` is '
                . 'overridden by something other than `yii\base\BaseObject` or `yii\base\Component`, such as an '
                . 'ActiveRecord model, is skipped entirely, since its magic property may not call the setter',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        /**
                         * @property-write string $prop
                         */
                        class Example extends \yii\base\BaseObject
                        {
                            private string $_prop;

                            public function setProp(string $value): void
                            {
                                $this->_prop = $value;
                            }
                        }

                        (new Example())->setProp('value');
                        CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                        /**
                         * @property-write string $prop
                         */
                        class Example extends \yii\base\BaseObject
                        {
                            private string $_prop;

                            public function setProp(string $value): void
                            {
                                $this->_prop = $value;
                            }
                        }

                        (new Example())->prop = 'value';
                        CODE_SAMPLE
                ),
            ]
        );
    }

    public function getNodeTypes(): array
    {
        return [Expression::class];
    }

    /**
     * @param Expression $node
     */
    public function refactor(Node $node): ?Node
    {
        // Only a call whose result is discarded is rewritten, since an assignment returns the value instead
        $methodCall = $node->expr;

        if (!$methodCall instanceof MethodCall) {
            return null;
        }

        // A chain is left whole: its earlier calls can't become assignments, which return the value, not the object
        // the next call needs
        if ($methodCall->var instanceof MethodCall) {
            return null;
        }

        if (\count($methodCall->getArgs()) !== 1) {
            return null;
        }

        $arg = $methodCall->getArgs()[0];

        if ($arg->unpack) {
            return null;
        }

        if (!$this->isObjectType($methodCall->var, new ObjectType(BaseObject::class))) {
            return null;
        }

        $methodName = $this->getName($methodCall->name);

        if ($methodName === null) {
            return null;
        }

        $propertyName = $this->resolvePropertyName($methodName);

        if ($propertyName === null) {
            return null;
        }

        $className = ClassNameFromObjectTypeResolver::resolve($this->getType($methodCall->var));

        if ($className === null || !$this->reflectionProvider->hasClass($className)) {
            return null;
        }

        $classReflection = $this->reflectionProvider->getClass($className);

        if ($this->baseObjectAnalyzer->hasCustomMagicAccessors($classReflection, self::KNOWN_MAGIC_ACCESSOR_DECLARING_CLASSES)) {
            return null;
        }

        if (!$this->hasMatchingProperty($classReflection, ScopeFetcher::fetch($node), $propertyName, $methodName)) {
            return null;
        }

        $node->expr = new Assign(new PropertyFetch($methodCall->var, $propertyName), $arg->value);

        return $node;
    }

    private function resolvePropertyName(string $methodName): ?string
    {
        if (\preg_match(self::SETTER_METHOD_NAME_PATTERN, $methodName, $matches) !== 1) {
            return null;
        }

        return \lcfirst($matches['property']);
    }

    private function hasMatchingProperty(
        ClassReflection $classReflection,
        Scope $scope,
        string $propertyName,
        string $methodName
    ): bool {
        // `BaseObject::__set()` only calls a method the class declares, not one from a `@method` tag
        if (!$classReflection->hasNativeMethod($methodName)) {
            return false;
        }

        $methodReflection = $classReflection->getNativeMethod($methodName);

        // `BaseObject::__set()` calls the setter from its own scope, which can't reach a private method of a subclass.
        // A static method isn't counted as a setter either, as in `BaseObjectAnalyzer::findPropertyUsableMethod()`.
        if ($methodReflection->isPrivate() || $methodReflection->isStatic()) {
            return false;
        }

        // PHP writes a property the call site can access directly, or fails to, without calling the setter
        if ($this->baseObjectAnalyzer->isNativePropertyAccessible($classReflection, $propertyName, $scope)) {
            return false;
        }

        $propertyTag = $this->propertyTagResolver->resolve($classReflection, $propertyName);

        if ($propertyTag === null || !$propertyTag->isWritable()) {
            return false;
        }

        $parameters = ParametersAcceptorSelector::combineAcceptors($methodReflection->getVariants())->getParameters();

        if ($parameters === []) {
            return false;
        }

        $propertyType = $propertyTag->getWritableType();
        $paramType = $parameters[0]->getType();

        // Two `mixed` types are equal without showing that the tag describes the setter
        if ($propertyType instanceof MixedType || $paramType instanceof MixedType) {
            return false;
        }

        return $propertyType->equals($paramType);
    }
}
