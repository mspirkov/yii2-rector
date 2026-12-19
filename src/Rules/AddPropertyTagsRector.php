<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Rules;

use MSpirkov\Yii2\Rector\Analyzers\BaseObjectAnalyzer;
use MSpirkov\Yii2\Rector\Analyzers\ParamAnalyzer;
use MSpirkov\Yii2\Rector\ValueObjects\PropertyTagInsertBeforeConfiguration;
use MSpirkov\Yii2\Rector\ValueObjects\PropertyTagSkipConfiguration;
use MSpirkov\Yii2\Rector\Helpers\StringHelper;
use MSpirkov\Yii2\Rector\Analyzers\TypeAnalyzer;
use MSpirkov\Yii2\Rector\Resolvers\PropertyTagResolver;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocChildNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PropertyTagValueNode;
use PHPStan\PhpDocParser\Ast\Type\ArrayTypeNode;
use PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode;
use PHPStan\PhpDocParser\Ast\Type\NullableTypeNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\PhpDocParser\Ast\Type\UnionTypeNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ArrayType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Rector\BetterPhpDocParser\PhpDocInfo\PhpDocInfo;
use Rector\BetterPhpDocParser\PhpDocInfo\PhpDocInfoFactory;
use Rector\Comments\NodeDocBlock\DocBlockUpdater;
use Rector\Contract\Rector\ConfigurableRectorInterface;
use Rector\NodeTypeResolver\Node\AttributeKey;
use Rector\PhpParser\AstResolver;
use Rector\Rector\AbstractRector;
use Rector\StaticTypeMapper\StaticTypeMapper;
use Symplify\RuleDocGenerator\Contract\DocumentedRuleInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use yii\base\BaseObject;
use yii\base\Component;
use yii\base\DynamicModel;
use yii\db\ActiveQueryInterface;
use yii\db\BaseActiveRecord;

/**
 * @phpstan-type PropertyTypeInfo array{typeNode: TypeNode, type: Type, description: string}
 */
final class AddPropertyTagsRector extends AbstractRector implements ConfigurableRectorInterface, DocumentedRuleInterface
{
    /**
     * @internal
     */
    public const SKIPPED_CLASSES = 'skippedClasses';

    /**
     * @internal
     */
    public const INSERT_BEFORE_TAGS = 'insertBeforeTags';

    private const GETTER_METHOD_NAME_PATTERN = '/^get(?<property>[A-Z]\w*)$/';

    private const SETTER_METHOD_NAME_PATTERN = '/^set(?<property>[A-Z]\w*)$/';

    /** @var list<string> */
    private const RELATION_METHOD_NAMES = ['hasOne', 'hasMany'];

    /** @var list<string> */
    private const PROPERTY_TAG_NAMES = ['@property', '@property-read', '@property-write'];

    /**
     * The classes whose `__get()` and `__set()` call the getters and setters, so that a class inheriting them can have
     * tags for its getters and setters.
     *
     * @var list<class-string>
     */
    private const KNOWN_MAGIC_ACCESSOR_DECLARING_CLASSES = [
        BaseObject::class,
        Component::class,
        BaseActiveRecord::class,
        DynamicModel::class,
    ];

    private ReflectionProvider $reflectionProvider;

    private PhpDocInfoFactory $phpDocInfoFactory;

    private DocBlockUpdater $docBlockUpdater;

    private StaticTypeMapper $staticTypeMapper;

    private PropertyTagResolver $propertyTagResolver;

    private TypeAnalyzer $typeAnalyzer;

    private ParamAnalyzer $paramAnalyzer;

    private BaseObjectAnalyzer $baseObjectAnalyzer;

    private AstResolver $astResolver;

    private PropertyTagSkipConfiguration $skippedClassesConfiguration;

    private PropertyTagInsertBeforeConfiguration $insertBeforeTagsConfiguration;

    public function __construct(
        ReflectionProvider $reflectionProvider,
        PhpDocInfoFactory $phpDocInfoFactory,
        DocBlockUpdater $docBlockUpdater,
        StaticTypeMapper $staticTypeMapper,
        PropertyTagResolver $propertyTagResolver,
        TypeAnalyzer $typeAnalyzer,
        ParamAnalyzer $paramAnalyzer,
        BaseObjectAnalyzer $baseObjectAnalyzer,
        AstResolver $astResolver
    ) {
        $this->reflectionProvider = $reflectionProvider;
        $this->phpDocInfoFactory = $phpDocInfoFactory;
        $this->docBlockUpdater = $docBlockUpdater;
        $this->staticTypeMapper = $staticTypeMapper;
        $this->propertyTagResolver = $propertyTagResolver;
        $this->typeAnalyzer = $typeAnalyzer;
        $this->paramAnalyzer = $paramAnalyzer;
        $this->baseObjectAnalyzer = $baseObjectAnalyzer;
        $this->astResolver = $astResolver;
        $this->skippedClassesConfiguration = PropertyTagSkipConfiguration::init();
        $this->insertBeforeTagsConfiguration = PropertyTagInsertBeforeConfiguration::init();
    }

    /**
     * @param mixed[] $configuration
     */
    public function configure(array $configuration): void
    {
        $this->skippedClassesConfiguration = PropertyTagSkipConfiguration::fromConfiguration(
            $configuration,
            self::SKIPPED_CLASSES
        );

        $this->insertBeforeTagsConfiguration = PropertyTagInsertBeforeConfiguration::fromConfiguration(
            $configuration,
            self::INSERT_BEFORE_TAGS
        );
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Add (or correct) `@property`/`@property-read`/`@property-write` tags on a '
            . '`yii\base\BaseObject` subclass, based on its own `getXxx()`/`setXxx()` method pairs '
            . 'and ActiveRecord relation getters (`hasOne()`/`hasMany()`). A class whose '
            . '`__get()`/`__set()` is overridden by something other than `yii\base\BaseObject`, '
            . '`yii\base\Component`, `yii\db\BaseActiveRecord`, or `yii\base\DynamicModel` is '
            . 'skipped entirely, since such magic properties may not correspond to '
            . '`getXxx()`/`setXxx()` methods. Configurable via '
            . '`skippedClasses` — a plain array value (e.g. `\'App\\Foo\'`) fully skips a class, while '
            . 'a string key mapped to a list of property names (e.g. `\'App\\Bar\' => [\'name\']`) '
            . 'skips only those properties — and `insertBeforeTags`, a list of PHPDoc tag names '
            . '(defaulting to `[\'@author\', \'@since\', \'@mixin\']`) before which newly added '
            . '`@property*` tags are inserted',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        class Product extends BaseObject
                        {
                            private string $_name;

                            private int $_price;

                            private float $_discount;

                            /**
                             * @return string The product name.
                             */
                            public function getName(): string
                            {
                                return $this->_name;
                            }

                            /**
                             * @param string $name The product name.
                             */
                            public function setName(string $name): void
                            {
                                $this->_name = $name;
                            }

                            public function getPrice(): int
                            {
                                return $this->_price;
                            }

                            public function setDiscount(float $discount): void
                            {
                                $this->_discount = $discount;
                            }
                        }
                        CODE_SAMPLE
                    ,
                    <<<'CODE_SAMPLE'
                        /**
                         * @property string $name The product name.
                         * @property-read int $price
                         * @property-write float $discount
                         */
                        class Product extends BaseObject
                        {
                            private string $_name;

                            private int $_price;

                            private float $_discount;

                            /**
                             * @return string The product name.
                             */
                            public function getName(): string
                            {
                                return $this->_name;
                            }

                            /**
                             * @param string $name The product name.
                             */
                            public function setName(string $name): void
                            {
                                $this->_name = $name;
                            }

                            public function getPrice(): int
                            {
                                return $this->_price;
                            }

                            public function setDiscount(float $discount): void
                            {
                                $this->_discount = $discount;
                            }
                        }
                        CODE_SAMPLE
                ),
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        class Order extends ActiveRecord
                        {
                            public function getCustomer(): ActiveQuery
                            {
                                return $this->hasOne(Customer::class, ['id' => 'customer_id']);
                            }

                            public function getItems(): ActiveQuery
                            {
                                return $this->hasMany(OrderItem::class, ['order_id' => 'id']);
                            }
                        }
                        CODE_SAMPLE
                    ,
                    <<<'CODE_SAMPLE'
                        /**
                         * @property-read Customer|null $customer
                         * @property-read OrderItem[] $items
                         */
                        class Order extends ActiveRecord
                        {
                            public function getCustomer(): ActiveQuery
                            {
                                return $this->hasOne(Customer::class, ['id' => 'customer_id']);
                            }

                            public function getItems(): ActiveQuery
                            {
                                return $this->hasMany(OrderItem::class, ['order_id' => 'id']);
                            }
                        }
                        CODE_SAMPLE
                ),
            ]
        );
    }

    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        if ($node->isAnonymous()) {
            return null;
        }

        if (!$this->isObjectType($node, new ObjectType(BaseObject::class))) {
            return null;
        }

        /** @var string $className */
        $className = $this->getName($node);

        if ($this->skippedClassesConfiguration->isClassSkipped($className)) {
            return null;
        }

        $classReflection = $this->reflectionProvider->getClass($className);
        if ($this->baseObjectAnalyzer->hasCustomMagicAccessors($classReflection, self::KNOWN_MAGIC_ACCESSOR_DECLARING_CLASSES)) {
            return null;
        }

        $desiredTagsByProperty = $this->collectDesiredPropertyTags($node, $classReflection);

        foreach ($this->skippedClassesConfiguration->getSkippedProperties($className) as $skippedProperty) {
            unset($desiredTagsByProperty[$skippedProperty]);
        }

        if ($desiredTagsByProperty === []) {
            return null;
        }

        $classPhpDocInfo = $this->phpDocInfoFactory->createFromNodeOrEmpty($node);
        $hasChanged = false;

        foreach ($desiredTagsByProperty as $propertyName => $desiredTags) {
            if ($this->baseObjectAnalyzer->hasConflictingNativeProperty($classReflection, $propertyName)) {
                continue;
            }

            if ($this->applyPropertyTag($classPhpDocInfo, $node, $propertyName, $desiredTags)) {
                $hasChanged = true;
            }
        }

        if (!$hasChanged) {
            return null;
        }

        $this->docBlockUpdater->updateRefactoredNodeWithPhpDocInfo($node);

        return $node;
    }

    /**
     * Returns the tags each property should have, by tag name, from the getters and setters the class declares and the
     * ones they pair with in its ancestors.
     *
     * @return array<string, array<string, PropertyTypeInfo>>
     */
    private function collectDesiredPropertyTags(Class_ $class, ClassReflection $classReflection): array
    {
        $getters = [];
        $setters = [];

        foreach ($class->getMethods() as $classMethod) {
            if ($classMethod->isStatic() || !$classMethod->isPublic()) {
                continue;
            }

            $methodName = $this->getName($classMethod);
            $getterProperty = $this->resolveGetterPropertyName($methodName);

            if ($getterProperty !== null && $this->paramAnalyzer->isAllParamsOptional($classMethod->getParams())) {
                $getter = $this->resolveGetterType($classMethod, $classReflection, $methodName, $getterProperty);
                if ($getter !== null) {
                    // A getter without a description of its own takes the one of the method it overrides
                    if ($getter['description'] === '') {
                        $getter['description'] = $this->resolveAncestorDescription($classReflection, $methodName, true);
                    }

                    $getters[$getterProperty] = $getter;
                }

                continue;
            }

            $setterProperty = $this->resolveSetterPropertyName($methodName);

            if (
                $setterProperty !== null
                && $classMethod->getParams() !== []
                && $this->paramAnalyzer->isAllParamsOptionalAfterFirst($classMethod->getParams())
            ) {
                $setter = $this->resolveFirstParamType($classMethod, $classReflection, $methodName);
                if ($setter !== null) {
                    if ($setter['description'] === '') {
                        $setter['description'] = $this->resolveAncestorDescription($classReflection, $methodName, false);
                    }

                    $setters[$setterProperty] = $setter;
                }
            }
        }

        // A getter declared here pairs with a setter inherited from an ancestor, and the other way around
        foreach (array_keys($getters) as $propertyName) {
            if (isset($setters[$propertyName])) {
                continue;
            }

            $inheritedSetter = $this->resolveInheritedAccessorType($classReflection, $propertyName, false);
            if ($inheritedSetter !== null) {
                $setters[$propertyName] = $inheritedSetter;
            }
        }

        foreach (array_keys($setters) as $propertyName) {
            if (isset($getters[$propertyName])) {
                continue;
            }

            $inheritedGetter = $this->resolveInheritedAccessorType($classReflection, $propertyName, true);
            if ($inheritedGetter !== null) {
                $getters[$propertyName] = $inheritedGetter;
            }
        }

        $desiredTagsByProperty = [];

        foreach ($getters as $propertyName => $getter) {
            $setter = $setters[$propertyName] ?? null;
            $desiredTagsByProperty[$propertyName] = $this->buildDesiredTagsForGetter($getter, $setter);
        }

        foreach ($setters as $propertyName => $setter) {
            if (isset($desiredTagsByProperty[$propertyName])) {
                continue;
            }

            $desiredTagsByProperty[$propertyName] = [
                '@property-write' => $this->finalizeTag($setter),
            ];
        }

        // The tags an ancestor already has with the same types are inherited and aren't repeated
        foreach (array_keys($desiredTagsByProperty) as $propertyName) {
            if ($this->isRedundantWithAncestor($classReflection, $propertyName, $desiredTagsByProperty[$propertyName])) {
                unset($desiredTagsByProperty[$propertyName]);
            }
        }

        return $desiredTagsByProperty;
    }

    /**
     * Returns the type and the description of the getter or the setter of the property that the class inherits, or
     * `null` when it inherits none.
     *
     * @return PropertyTypeInfo|null
     */
    private function resolveInheritedAccessorType(ClassReflection $classReflection, string $propertyName, bool $isGetter): ?array
    {
        $reflectionMethod = $this->baseObjectAnalyzer->findPropertyUsableMethod($classReflection, $propertyName, $isGetter);
        if ($reflectionMethod === null) {
            return null;
        }

        $methodName = $reflectionMethod->getName();
        $declaringClassReflection = $this->reflectionProvider->getClass($reflectionMethod->getDeclaringClass()->getName());
        $variant = ParametersAcceptorSelector::combineAcceptors(
            $declaringClassReflection->getNativeMethod($methodName)->getVariants()
        );

        $type = $isGetter ? $variant->getReturnType() : $variant->getParameters()[0]->getType();
        $description = $this->resolveAncestorDescription($classReflection, $methodName, $isGetter);

        return [
            'typeNode' => $this->staticTypeMapper->mapPHPStanTypeToPHPStanPhpDocTypeNode($type),
            'type' => $type,
            'description' => $description,
        ];
    }

    /**
     * Returns the description of the `@return` tag of the getter or the `@param` tag of the setter that the method
     * overrides, from the interfaces first and then the ancestors, or an empty string when none of them has one.
     */
    private function resolveAncestorDescription(ClassReflection $classReflection, string $methodName, bool $isGetter): string
    {
        $description = $this->resolveDescriptionFromInterfaces($classReflection, $methodName, $isGetter);
        if ($description !== '') {
            return $description;
        }

        $ancestorClassReflection = $classReflection->getParentClass();

        while (
            $ancestorClassReflection instanceof ClassReflection
            && $ancestorClassReflection->getNativeReflection()->hasMethod($methodName)
        ) {
            $reflectionMethod = $ancestorClassReflection->getNativeReflection()->getMethod($methodName);
            $declaringClassReflection = $this->reflectionProvider->getClass($reflectionMethod->getDeclaringClass()->getName());

            $description = $this->resolveDescriptionFromClassMethod($declaringClassReflection, $methodName, $isGetter);
            if ($description !== '') {
                return $description;
            }

            // Going on from the declaring class skips the ancestors that only inherit the method
            $ancestorClassReflection = $declaringClassReflection->getParentClass();
        }

        return '';
    }

    private function resolveDescriptionFromClassMethod(ClassReflection $declaringClassReflection, string $methodName, bool $isGetter): string
    {
        $classMethod = $this->astResolver->resolveClassMethodFromMethodReflection(
            $declaringClassReflection->getNativeMethod($methodName)
        );

        // A class without a source file, e.g. PHP's `IteratorAggregate`, has no AST to read the PHPDoc from
        if ($classMethod === null) {
            return '';
        }

        return $isGetter
            ? $this->resolveReturnTagDescription($classMethod)
            : $this->resolveFirstParamDescription($classMethod);
    }

    private function resolveDescriptionFromInterfaces(ClassReflection $classReflection, string $methodName, bool $isGetter): string
    {
        foreach ($classReflection->getInterfaces() as $interface) {
            if (!$interface->getNativeReflection()->hasMethod($methodName)) {
                continue;
            }

            $description = $this->resolveDescriptionFromClassMethod($interface, $methodName, $isGetter);
            if ($description !== '') {
                return $description;
            }
        }

        return '';
    }

    private function resolveFirstParamDescription(ClassMethod $classMethod): string
    {
        if ($classMethod->getParams() === []) {
            return '';
        }

        $firstParam = $classMethod->getParams()[0];

        /** @var string $paramName */
        $paramName = $this->getName($firstParam->var);

        $methodPhpDocInfo = $this->phpDocInfoFactory->createFromNodeOrEmpty($classMethod);
        $paramTagValue = $methodPhpDocInfo->getParamTagValueByName($paramName);

        return $paramTagValue !== null ? $this->normalizeDescription($paramTagValue->description) : '';
    }

    /**
     * Checks whether a tag of an ancestor already gives the property the readable and writable types the tags would.
     *
     * @param array<string, PropertyTypeInfo> $desiredTags
     */
    private function isRedundantWithAncestor(ClassReflection $classReflection, string $propertyName, array $desiredTags): bool
    {
        // The rule only gets here for a subclass of `BaseObject`, so there's always a parent
        /** @var ClassReflection $parentClass */
        $parentClass = $classReflection->getParentClass();
        $ancestorTag = $this->propertyTagResolver->resolve($parentClass, $propertyName);

        if ($ancestorTag === null) {
            return false;
        }

        $desiredReadableType = null;
        $desiredWritableType = null;

        foreach ($desiredTags as $tagName => $tag) {
            if ($tagName === '@property' || $tagName === '@property-read') {
                $desiredReadableType = $tag['type'];
            }

            if ($tagName === '@property' || $tagName === '@property-write') {
                $desiredWritableType = $tag['type'];
            }
        }

        return $this->areTypesEqual($desiredReadableType, $ancestorTag->getReadableType())
            && $this->areTypesEqual($desiredWritableType, $ancestorTag->getWritableType());
    }

    /**
     * Checks whether the types are equal, where `null` stands for a property that isn't readable or isn't writable.
     */
    private function areTypesEqual(?Type $desiredType, ?Type $ancestorType): bool
    {
        if ($desiredType === null || $ancestorType === null) {
            return $desiredType === $ancestorType;
        }

        return $desiredType->equals($ancestorType);
    }

    private function resolveGetterPropertyName(string $methodName): ?string
    {
        if (\preg_match(self::GETTER_METHOD_NAME_PATTERN, $methodName, $matches) !== 1) {
            return null;
        }

        return \lcfirst($matches['property']);
    }

    private function resolveSetterPropertyName(string $methodName): ?string
    {
        if (\preg_match(self::SETTER_METHOD_NAME_PATTERN, $methodName, $matches) !== 1) {
            return null;
        }

        return \lcfirst($matches['property']);
    }

    /**
     * @return PropertyTypeInfo|null
     */
    private function resolveGetterType(
        ClassMethod $classMethod,
        ClassReflection $classReflection,
        string $methodName,
        string $propertyName
    ): ?array {
        $relationType = $this->resolveRelationPropertyType($classMethod, $classReflection, $propertyName);
        if ($relationType !== null) {
            return [
                'typeNode' => $relationType['typeNode'],
                'type' => $relationType['type'],
                'description' => $this->resolveReturnTagDescription($classMethod),
            ];
        }

        // A getter of a query in an ActiveRecord is a relation, whose property holds the related records, not the
        // query, so one that isn't resolved above gets no tag
        $returnType = $this->resolveReturnType($classMethod, $classReflection, $methodName);
        if ($returnType !== null && $this->isActiveRecordActiveQueryGetter($returnType['type'], $classReflection)) {
            return null;
        }

        return $returnType;
    }

    private function isActiveRecordActiveQueryGetter(Type $returnType, ClassReflection $classReflection): bool
    {
        return $classReflection->is(BaseActiveRecord::class)
            && (new ObjectType(ActiveQueryInterface::class))->isSuperTypeOf($returnType)->yes();
    }

    private function resolveReturnTagDescription(ClassMethod $classMethod): string
    {
        $methodPhpDocInfo = $this->phpDocInfoFactory->createFromNodeOrEmpty($classMethod);
        $returnTagValue = $methodPhpDocInfo->getReturnTagValue();

        return $this->normalizeDescription($returnTagValue !== null ? $returnTagValue->description : '');
    }

    /**
     * Strips the `*` that starts each continuation line of a multi-line PHPDoc description.
     */
    private function normalizeDescription(string $description): string
    {
        $lines = explode("\n", $description);
        $firstLine = array_shift($lines);

        $strippedLines = array_map(
            static fn(string $line): string => (string) preg_replace('/^\s*\*\s?/', '', $line),
            $lines
        );

        return trim(implode("\n", [$firstLine, ...$strippedLines]));
    }

    /**
     * Capitalizes the description and ends it with a period, unless it already ends with punctuation or a closing code
     * fence, keeping its trailing newlines.
     */
    private function finalizeDescriptionPunctuation(string $description): string
    {
        $body = ucfirst(rtrim($description, "\n"));
        $trailingNewlines = substr($description, strlen($body));

        if (substr($body, -3) !== '```' && !in_array(substr($body, -1), ['.', '!', '?', ':'], true)) {
            $body .= '.';
        }

        return $body . $trailingNewlines;
    }

    private function finalizeDescriptionForTag(string $description): string
    {
        if ($description === '') {
            return $description;
        }

        return $this->finalizeDescriptionPunctuation($description);
    }

    /**
     * Returns the type of the property of a getter that returns a `hasOne()` or `hasMany()` relation: the related
     * class, which may be `null` for `hasOne()`, or an array of it for `hasMany()`. Returns `null` for other getters.
     *
     * @return array{typeNode: TypeNode, type: Type}|null
     */
    private function resolveRelationPropertyType(
        ClassMethod $classMethod,
        ClassReflection $classReflection,
        string $propertyName
    ): ?array {
        if ($classMethod->stmts === null) {
            return null;
        }

        $relation = $this->findRelationCall($classMethod->stmts);
        if ($relation === null) {
            return null;
        }

        $relatedClass = $this->resolveRelatedClassNameFromCall($relation['call'], $classReflection);
        if ($relatedClass === null) {
            return null;
        }

        $identifierTypeNode = new IdentifierTypeNode($relatedClass['displayName']);
        $objectType = new ObjectType($relatedClass['fqcn']);

        if (!$relation['isMultiple']) {
            if ($this->shouldHasOneRelationBeNullable($relation['call'], $classReflection, $propertyName)) {
                return [
                    'typeNode' => new UnionTypeNode([$identifierTypeNode, new IdentifierTypeNode('null')]),
                    'type' => TypeCombinator::addNull($objectType),
                ];
            }

            return ['typeNode' => $identifierTypeNode, 'type' => $objectType];
        }

        return [
            'typeNode' => new ArrayTypeNode($identifierTypeNode),
            'type' => new ArrayType(new MixedType(), $objectType),
        ];
    }

    private function shouldHasOneRelationBeNullable(
        MethodCall $methodCall,
        ClassReflection $classReflection,
        string $propertyName
    ): bool {
        if ($this->isRelationNullable($methodCall, $classReflection)) {
            return true;
        }

        // Without a nullable link attribute, the record may still be missing, unless an existing tag says otherwise
        $existingPropertyTag = $this->propertyTagResolver->resolve($classReflection, $propertyName);
        if ($existingPropertyTag === null) {
            return true;
        }

        $existingReadableType = $existingPropertyTag->getReadableType();

        return $existingReadableType !== null && TypeCombinator::containsNull($existingReadableType);
    }

    /**
     * Checks whether the `@property` tag of an attribute that links the model to the related one allows `null`.
     */
    private function isRelationNullable(MethodCall $methodCall, ClassReflection $classReflection): bool
    {
        foreach ($this->resolveLinkAttributeNames($methodCall) as $attributeName) {
            $propertyTag = $this->propertyTagResolver->resolve($classReflection, $attributeName);
            $readableType = $propertyTag !== null ? $propertyTag->getReadableType() : null;

            if ($readableType !== null && TypeCombinator::containsNull($readableType)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function resolveLinkAttributeNames(MethodCall $methodCall): array
    {
        $args = $methodCall->getArgs();
        if (!isset($args[1]) || $args[1]->unpack) {
            return [];
        }

        $linkArgument = $args[1]->value;
        if (!$linkArgument instanceof Array_) {
            return [];
        }

        $attributeNames = [];

        // In a link like `['id' => 'customer_id']`, the values are the attributes of this model
        foreach ($linkArgument->items as $item) {
            if (!$item->value instanceof String_) {
                return [];
            }

            $attributeNames[] = $item->value->value;
        }

        return $attributeNames;
    }

    /**
     * Returns the first `hasOne()` or `hasMany()` call that a `return` of the method starts with, and whether it's
     * `hasMany()`.
     *
     * @param array<Node\Stmt> $stmts
     *
     * @return array{call: MethodCall, isMultiple: bool}|null
     */
    private function findRelationCall(array $stmts): ?array
    {
        foreach ($stmts as $stmt) {
            if (!$stmt instanceof Return_ || $stmt->expr === null) {
                continue;
            }

            $relation = $this->findRelationCallInExpr($stmt->expr);
            if ($relation !== null) {
                return $relation;
            }
        }

        return null;
    }

    /**
     * @return array{call: MethodCall, isMultiple: bool}|null
     */
    private function findRelationCallInExpr(Expr $expr): ?array
    {
        if (!$expr instanceof MethodCall) {
            return null;
        }

        if (
            $this->isNames($expr->name, self::RELATION_METHOD_NAMES)
            && $this->isObjectType($expr->var, new ObjectType(BaseActiveRecord::class))
        ) {
            return ['call' => $expr, 'isMultiple' => $this->isName($expr->name, 'hasMany')];
        }

        // The relation call starts a chain like `$this->hasMany(...)->viaTable(...)`
        return $this->findRelationCallInExpr($expr->var);
    }

    /**
     * Returns the related class of a relation call, as the class to compare types with and the name to write in the
     * tag, or `null` when it isn't given as `::class`.
     *
     * @return array{fqcn: string, displayName: string}|null
     */
    private function resolveRelatedClassNameFromCall(MethodCall $methodCall, ClassReflection $classReflection): ?array
    {
        $args = $methodCall->getArgs();
        if (!isset($args[0]) || $args[0]->unpack) {
            return null;
        }

        $classArgument = $args[0]->value;
        if (!$classArgument instanceof ClassConstFetch || !$this->isName($classArgument->name, 'class')) {
            return null;
        }

        if (!$classArgument->class instanceof Name) {
            return null;
        }

        // A tag can name `self` and `static` too, so they're written as they are, but `ObjectType` needs the class
        // they stand for
        if ($this->isNames($classArgument->class, ['self', 'static'])) {
            return [
                'fqcn' => $classReflection->getName(),
                'displayName' => $classArgument->class->toString(),
            ];
        }

        // Resolving `parent` would need the reflection of the parent class, which isn't worth it for a relation that
        // is hardly ever declared this way
        if ($this->isName($classArgument->class, 'parent')) {
            return null;
        }

        $fqcn = $this->getName($classArgument->class);

        return ['fqcn' => $fqcn, 'displayName' => $this->resolveClassDisplayName($classArgument->class)];
    }

    /**
     * Returns the class name as the code spells it, e.g. imported, rather than resolved.
     */
    private function resolveClassDisplayName(Node $classNameNode): string
    {
        /** @var Name $originalName */
        $originalName = $classNameNode->getAttribute(AttributeKey::ORIGINAL_NAME);

        return $originalName->toString();
    }

    /**
     * Returns the type and the description of the getter from its `@return` tag, or else from its native return type,
     * or `null` when the tag has a conditional type.
     *
     * @return PropertyTypeInfo|null
     */
    private function resolveReturnType(ClassMethod $classMethod, ClassReflection $classReflection, string $methodName): ?array
    {
        $methodPhpDocInfo = $this->phpDocInfoFactory->createFromNodeOrEmpty($classMethod);
        $returnTagValue = $methodPhpDocInfo->getReturnTagValue();

        if ($returnTagValue !== null) {
            // A conditional type depends on the arguments, which reading a property doesn't pass
            if ($this->typeAnalyzer->isConditionalType($returnTagValue->type)) {
                return null;
            }

            $type = $this->staticTypeMapper->mapPHPStanPhpDocTypeNodeToPHPStanType($returnTagValue->type, $classMethod);

            return [
                'typeNode' => $returnTagValue->type,
                'type' => $type,
                'description' => $this->normalizeDescription($returnTagValue->description),
            ];
        }

        $type = ParametersAcceptorSelector::combineAcceptors(
            $classReflection->getNativeMethod($methodName)->getVariants()
        )->getReturnType();

        $typeNode = $this->resolveNativeTypeNode($classMethod->returnType)
            ?? $this->staticTypeMapper->mapPHPStanTypeToPHPStanPhpDocTypeNode($type);

        return ['typeNode' => $typeNode, 'type' => $type, 'description' => ''];
    }

    /**
     * Returns the same as `resolveReturnType()` for the first parameter of the setter.
     *
     * @return PropertyTypeInfo|null
     */
    private function resolveFirstParamType(ClassMethod $classMethod, ClassReflection $classReflection, string $methodName): ?array
    {
        $firstParam = $classMethod->getParams()[0];

        /** @var string $paramName */
        $paramName = $this->getName($firstParam->var);

        $methodPhpDocInfo = $this->phpDocInfoFactory->createFromNodeOrEmpty($classMethod);
        $paramTagValue = $methodPhpDocInfo->getParamTagValueByName($paramName);

        if ($paramTagValue !== null) {
            if ($this->typeAnalyzer->isConditionalType($paramTagValue->type)) {
                return null;
            }

            $type = $this->staticTypeMapper->mapPHPStanPhpDocTypeNodeToPHPStanType($paramTagValue->type, $classMethod);

            return [
                'typeNode' => $paramTagValue->type,
                'type' => $type,
                'description' => $this->normalizeDescription($paramTagValue->description),
            ];
        }

        $parameters = ParametersAcceptorSelector::combineAcceptors(
            $classReflection->getNativeMethod($methodName)->getVariants()
        )->getParameters();

        $type = $parameters[0]->getType();

        $typeNode = $this->resolveNativeTypeNode($firstParam->type)
            ?? $this->staticTypeMapper->mapPHPStanTypeToPHPStanPhpDocTypeNode($type);

        return ['typeNode' => $typeNode, 'type' => $type, 'description' => ''];
    }

    /**
     * Returns the PHPDoc type node of a native type as declared, or `null` for a type it doesn't cover, e.g. a union.
     */
    private function resolveNativeTypeNode(?Node $typeNode): ?TypeNode
    {
        if ($typeNode instanceof NullableType) {
            $innerTypeNode = $this->resolveNativeTypeNode($typeNode->type);

            return $innerTypeNode === null ? null : new NullableTypeNode($innerTypeNode);
        }

        if ($typeNode instanceof Identifier) {
            return new IdentifierTypeNode($typeNode->toString());
        }

        if ($typeNode instanceof Name) {
            return new IdentifierTypeNode($this->resolveClassDisplayName($typeNode));
        }

        return null;
    }

    /**
     * Updates the class PHPDoc so that the property has the tags: the existing tags of the property are updated in
     * place or removed, and the missing ones are added. Returns whether anything changed.
     *
     * @param array<string, PropertyTypeInfo> $desiredTags
     */
    private function applyPropertyTag(
        PhpDocInfo $classPhpDocInfo,
        Node $contextNode,
        string $propertyName,
        array $desiredTags
    ): bool {
        $existingTags = $this->getExistingPropertyTagNodes($classPhpDocInfo, $propertyName);
        $desiredTags = $this->preserveExistingTypesOverUnresolvedMixed($existingTags, $desiredTags, $contextNode);

        if ($this->isMatchingDesired($existingTags, $desiredTags, $contextNode)) {
            return false;
        }

        $existingTagNodes = array_column($existingTags, 'tagNode');
        $remainingTags = $desiredTags;

        $phpDocNode = $classPhpDocInfo->getPhpDocNode();
        $children = [];
        $insertAt = null;
        $lastPropertyTagIndex = null;

        foreach ($phpDocNode->children as $child) {
            if ($child instanceof PhpDocTagNode && in_array($child, $existingTagNodes, true)) {
                // A tag the property no longer needs, e.g. `@property` split into `-read` and `-write`, is dropped
                if (isset($remainingTags[$child->name])) {
                    $remainingTag = $remainingTags[$child->name];
                    $child->value = new PropertyTagValueNode(
                        $remainingTag['typeNode'],
                        '$' . $propertyName,
                        $remainingTag['description']
                    );

                    $children[] = $child;
                    unset($remainingTags[$child->name]);
                }

                $insertAt = count($children);

                continue;
            }

            $children[] = $child;

            if ($child instanceof PhpDocTagNode && in_array($child->name, self::PROPERTY_TAG_NAMES, true)) {
                $lastPropertyTagIndex = count($children);
            }
        }

        $newTagNodes = [];
        foreach ($remainingTags as $tagName => $tag) {
            $newTagNodes[] = new PhpDocTagNode(
                $tagName,
                new PropertyTagValueNode($tag['typeNode'], '$' . $propertyName, $tag['description'])
            );
        }

        // New tags go after the existing ones of the property, else after the last `@property` tag, else before the
        // first configured tag, else at the end
        array_splice(
            $children,
            $insertAt ?? $lastPropertyTagIndex ?? $this->resolveInsertBeforeConfiguredTagIndex($children) ?? count($children),
            0,
            $newTagNodes
        );

        $phpDocNode->children = $children;

        return true;
    }

    /**
     * Keeps the type and the description of an existing tag where the accessor's type is an implicit `mixed`, e.g. of
     * a parameter without a type.
     *
     * @param list<array{tagNode: PhpDocTagNode, value: PropertyTagValueNode}> $existingTags
     * @param array<string, PropertyTypeInfo> $desiredTags
     *
     * @return array<string, PropertyTypeInfo>
     */
    private function preserveExistingTypesOverUnresolvedMixed(array $existingTags, array $desiredTags, Node $contextNode): array
    {
        $existingValueByTagName = [];
        foreach ($existingTags as $existingTag) {
            $existingValueByTagName[$existingTag['tagNode']->name] = $existingTag['value'];
        }

        // When the kind of the only existing tag changes too, e.g. from `@property` to `@property-read`, no desired tag
        // has its name, but its type is still the one to keep
        $soleExistingValue = count($existingTags) === 1 ? $existingTags[0]['value'] : null;

        foreach ($desiredTags as $tagName => $tag) {
            // An explicit `mixed` is what the accessor declares, so it replaces the existing type
            if (!$tag['type'] instanceof MixedType || $tag['type']->isExplicitMixed()) {
                continue;
            }

            $existingValue = $existingValueByTagName[$tagName] ?? $soleExistingValue;
            if ($existingValue === null) {
                continue;
            }

            $existingType = $this->staticTypeMapper->mapPHPStanPhpDocTypeNodeToPHPStanType($existingValue->type, $contextNode);
            if ($existingType instanceof MixedType) {
                continue;
            }

            $desiredTags[$tagName] = [
                'typeNode' => $existingValue->type,
                'type' => $existingType,
                'description' => $existingValue->description,
            ];
        }

        return $desiredTags;
    }

    /**
     * @param list<PhpDocChildNode> $children
     */
    private function resolveInsertBeforeConfiguredTagIndex(array $children): ?int
    {
        foreach ($children as $index => $child) {
            if ($child instanceof PhpDocTagNode && $this->insertBeforeTagsConfiguration->hasTagName($child->name)) {
                return $index;
            }
        }

        return null;
    }

    /**
     * @param PropertyTypeInfo $getter
     * @param PropertyTypeInfo|null $setter
     *
     * @return array<string, PropertyTypeInfo>
     */
    private function buildDesiredTagsForGetter(array $getter, ?array $setter): array
    {
        if ($setter === null) {
            return ['@property-read' => $this->finalizeTag($getter)];
        }

        if ($getter['type']->equals($setter['type'])) {
            $description = $getter['description'] !== '' ? $getter['description'] : $setter['description'];
            $tag = ['typeNode' => $getter['typeNode'], 'type' => $getter['type'], 'description' => $description];

            return ['@property' => $this->finalizeTag($tag)];
        }

        return [
            '@property-read' => $this->finalizeTag($getter),
            '@property-write' => $this->finalizeTag($setter),
        ];
    }

    /**
     * @param PropertyTypeInfo $tag
     *
     * @return PropertyTypeInfo
     */
    private function finalizeTag(array $tag): array
    {
        return [
            'typeNode' => $tag['typeNode'],
            'type' => $tag['type'],
            'description' => $this->finalizeDescriptionForTag($tag['description']),
        ];
    }

    /**
     * @return list<array{tagNode: PhpDocTagNode, value: PropertyTagValueNode}>
     */
    private function getExistingPropertyTagNodes(PhpDocInfo $classPhpDocInfo, string $propertyName): array
    {
        $matching = [];

        foreach (self::PROPERTY_TAG_NAMES as $tagName) {
            foreach ($classPhpDocInfo->getTagsByName($tagName) as $phpDocTagNode) {
                if (!$phpDocTagNode->value instanceof PropertyTagValueNode) {
                    continue;
                }

                if (ltrim($phpDocTagNode->value->propertyName, '$') === $propertyName) {
                    $matching[] = ['tagNode' => $phpDocTagNode, 'value' => $phpDocTagNode->value];
                }
            }
        }

        return $matching;
    }

    /**
     * @param list<array{tagNode: PhpDocTagNode, value: PropertyTagValueNode}> $existingTags
     * @param array<string, PropertyTypeInfo> $desiredTags
     */
    private function isMatchingDesired(array $existingTags, array $desiredTags, Node $contextNode): bool
    {
        if (count($existingTags) !== count($desiredTags)) {
            return false;
        }

        $existingByTagName = [];

        foreach ($existingTags as $existingTag) {
            $existingByTagName[$existingTag['tagNode']->name][] = $existingTag['value'];
        }

        foreach ($desiredTags as $tagName => $tag) {
            if (!isset($existingByTagName[$tagName]) || count($existingByTagName[$tagName]) !== 1) {
                return false;
            }

            $existingValue = $existingByTagName[$tagName][0];
            if (!$this->isDescriptionsEquivalent($existingValue->description, $tag['description'])) {
                return false;
            }

            $existingType = $this->staticTypeMapper->mapPHPStanPhpDocTypeNodeToPHPStanType(
                $existingValue->type,
                $contextNode
            );

            if (!$existingType->equals($tag['type'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks whether the descriptions differ only in whitespace, e.g. in where their lines wrap.
     */
    private function isDescriptionsEquivalent(string $existingDescription, string $desiredDescription): bool
    {
        return StringHelper::collapseWhitespace($existingDescription) === StringHelper::collapseWhitespace($desiredDescription);
    }
}
