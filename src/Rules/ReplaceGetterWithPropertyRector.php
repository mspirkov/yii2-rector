<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Rules;

use MSpirkov\Yii2\Rector\Analyzers\BaseObjectAnalyzer;
use MSpirkov\Yii2\Rector\Resolvers\PropertyTagResolver;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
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

final class ReplaceGetterWithPropertyRector extends AbstractRector implements DocumentedRuleInterface
{
    private const GETTER_METHOD_NAME_PATTERN = '/^get(?<property>[A-Z]\w*)$/';

    /**
     * The classes whose `__get()` and `__set()` a class can inherit for its magic properties to reach its getters and
     * setters. Others, like `BaseActiveRecord` and `DynamicModel`, return an attribute before looking for a getter.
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
            'Replace a `yii\base\BaseObject` getter call with the equivalent magic-property access, '
                . 'when the property is documented via a class-level `@property` or `@property-read` tag '
                . 'whose type matches the getter\'s return type. A class whose `__get()`/`__set()` is overridden '
                . 'by something other than `yii\base\BaseObject` or `yii\base\Component`, such as an ActiveRecord '
                . 'model, is skipped entirely, since its magic property may not call the getter',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        /**
                         * @property-read string $prop
                         */
                        class Example extends BaseObject
                        {
                            private string $_prop;

                            public function getProp(): string
                            {
                                return $this->_prop;
                            }
                        }

                        $value = (new Example())->getProp();
                        CODE_SAMPLE,
                    <<<'CODE_SAMPLE'
                        /**
                         * @property-read string $prop
                         */
                        class Example extends BaseObject
                        {
                            private string $_prop;

                            public function getProp(): string
                            {
                                return $this->_prop;
                            }
                        }

                        $value = (new Example())->prop;
                        CODE_SAMPLE
                ),
            ]
        );
    }

    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    /**
     * @param MethodCall $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node->getArgs() !== []) {
            return null;
        }

        if (!$this->isObjectType($node->var, new ObjectType(BaseObject::class))) {
            return null;
        }

        $methodName = $this->getName($node->name);

        if ($methodName === null) {
            return null;
        }

        $propertyName = $this->resolvePropertyName($methodName);

        if ($propertyName === null) {
            return null;
        }

        $className = ClassNameFromObjectTypeResolver::resolve($this->getType($node->var));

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

        return new PropertyFetch($node->var, $propertyName);
    }

    private function resolvePropertyName(string $methodName): ?string
    {
        if (\preg_match(self::GETTER_METHOD_NAME_PATTERN, $methodName, $matches) !== 1) {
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
        // `BaseObject::__get()` only calls a method the class declares, not one from a `@method` tag
        if (!$classReflection->hasNativeMethod($methodName)) {
            return false;
        }

        $methodReflection = $classReflection->getNativeMethod($methodName);

        // `BaseObject::__get()` calls the getter from its own scope, which can't reach a private method of a subclass.
        // A static method isn't counted as a getter either, as in `BaseObjectAnalyzer::findPropertyUsableMethod()`.
        if ($methodReflection->isPrivate() || $methodReflection->isStatic()) {
            return false;
        }

        // PHP reads a property the call site can access directly, without calling the getter
        if ($this->baseObjectAnalyzer->isNativePropertyAccessible($classReflection, $propertyName, $scope)) {
            return false;
        }

        $propertyTag = $this->propertyTagResolver->resolve($classReflection, $propertyName);

        if ($propertyTag === null || !$propertyTag->isReadable()) {
            return false;
        }

        $propertyType = $propertyTag->getReadableType();
        $returnType = ParametersAcceptorSelector::combineAcceptors($methodReflection->getVariants())->getReturnType();

        // Two `mixed` types are equal without showing that the tag describes the getter
        if ($propertyType instanceof MixedType || $returnType instanceof MixedType) {
            return false;
        }

        return $propertyType->equals($returnType);
    }
}
