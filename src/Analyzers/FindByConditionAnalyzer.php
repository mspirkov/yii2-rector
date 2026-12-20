<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Analyzers;

use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Return_;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use Rector\NodeNameResolver\NodeNameResolver;
use Rector\NodeTypeResolver\NodeTypeResolver;
use Rector\PhpParser\AstResolver;
use yii\db\ActiveQuery;
use yii\db\ActiveRecord;
use yii\db\Query;

/**
 * Checks whether `findOne()` and `findAll()` of an ActiveRecord class find the same records as `find()->where()` with
 * the same array condition. Both pass the condition to `findByCondition()`, which adds it to the query of `find()`
 * instead of replacing the condition the query already has, and which in `yii\db\ActiveRecord` rejects the keys that
 * aren't column names of the table.
 *
 * @internal
 */
final class FindByConditionAnalyzer
{
    /**
     * The classes whose `find()` returns a new query without a condition. The MongoDB and Redis classes are given by
     * name, since those extensions aren't dependencies of this package.
     *
     * @var list<string>
     */
    private const FRAMEWORK_FIND_DECLARING_CLASSES = [
        ActiveRecord::class,
        'yii\mongodb\ActiveRecord',
        'yii\mongodb\file\ActiveRecord',
        'yii\redis\ActiveRecord',
    ];

    /**
     * The classes that declare the constructor, `init()` or `$where` of the framework's ActiveQuery classes, none of
     * which gives a new query a condition. `BaseObject` isn't one of them: its constructor takes the configuration as
     * the first argument.
     *
     * @var list<string>
     */
    private const FRAMEWORK_QUERY_CLASSES = [
        Query::class,
        ActiveQuery::class,
        'yii\mongodb\Query',
        'yii\mongodb\ActiveQuery',
        'yii\mongodb\file\ActiveQuery',
        'yii\redis\ActiveQuery',
    ];

    /**
     * A column name without a table name or quotes, which `yii\db\ActiveRecord::filterCondition()` accepts whenever the
     * table has the column.
     */
    private const PLAIN_COLUMN_NAME_PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*$/D';

    private NodeTypeResolver $nodeTypeResolver;

    private NodeNameResolver $nodeNameResolver;

    private ReflectionProvider $reflectionProvider;

    private AstResolver $astResolver;

    public function __construct(
        NodeTypeResolver $nodeTypeResolver,
        NodeNameResolver $nodeNameResolver,
        ReflectionProvider $reflectionProvider,
        AstResolver $astResolver
    ) {
        $this->nodeTypeResolver = $nodeTypeResolver;
        $this->nodeNameResolver = $nodeNameResolver;
        $this->reflectionProvider = $reflectionProvider;
        $this->astResolver = $astResolver;
    }

    /**
     * Checks whether `find()->where($condition)` can be replaced with `findOne($condition)` or `findAll($condition)`
     * called on the same class as `find()`.
     */
    public function isFindWhereReplaceable(StaticCall $findCall, Array_ $condition): bool
    {
        $classReflections = $this->nodeTypeResolver->getType($findCall->class)->getObjectClassReflections();

        if (\count($classReflections) !== 1) {
            return false;
        }

        $classReflection = $classReflections[0];

        // `self::`, `static::` and `$model::` can call `findOne()` on a subclass, which uses the subclass's `find()`
        if (!$this->isExactClassName($findCall) && !$classReflection->isFinalByKeyword()) {
            return false;
        }

        // `yii\db\ActiveRecord::filterCondition()` throws for a key that isn't a column name of the table
        if ($classReflection->is(ActiveRecord::class) && !$this->hasPlainColumnNameKeys($condition)) {
            return false;
        }

        return $this->isConditionFreeFind($classReflection);
    }

    /**
     * Checks whether `find()` is called on the class written in the call, which is then the class that `findOne()`
     * and `findAll()` are called on too.
     */
    private function isExactClassName(StaticCall $findCall): bool
    {
        return $findCall->class instanceof Name && !$findCall->class->isSpecialClassName();
    }

    private function hasPlainColumnNameKeys(Array_ $condition): bool
    {
        foreach ($condition->items as $item) {
            if (!$item->key instanceof String_ || preg_match(self::PLAIN_COLUMN_NAME_PATTERN, $item->key->value) !== 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * Checks whether `find()` of the class returns a query without a condition: it's the framework's `find()`, or it
     * only creates a query, with the model class as the only argument, of a class that gives it no condition either.
     */
    private function isConditionFreeFind(ClassReflection $classReflection): bool
    {
        $findReflection = $classReflection->getNativeMethod('find');

        if (\in_array($findReflection->getDeclaringClass()->getName(), self::FRAMEWORK_FIND_DECLARING_CLASSES, true)) {
            return true;
        }

        $classMethod = $this->astResolver->resolveClassMethodFromMethodReflection($findReflection);

        // E.g. `find()` from a trait, which the AST of the class doesn't contain
        if ($classMethod === null) {
            return false;
        }

        $stmts = $classMethod->stmts ?? [];
        $return = $stmts[0] ?? null;

        if (\count($stmts) !== 1 || !$return instanceof Return_ || !$return->expr instanceof New_) {
            return false;
        }

        $new = $return->expr;
        $queryClassName = $new->class instanceof Name ? $this->nodeNameResolver->getName($new->class) : null;

        // E.g. `new static::$queryClass()`, which can create a query of any class
        if ($queryClassName === null || !$this->reflectionProvider->hasClass($queryClassName)) {
            return false;
        }

        $args = $new->getArgs();

        // The second argument of the `ActiveQuery` constructor is the configuration, which can set `where`
        if (\count($args) !== 1 || $args[0]->unpack) {
            return false;
        }

        return $this->isConditionFreeQueryClass($this->reflectionProvider->getClass($queryClassName));
    }

    /**
     * Checks whether the constructor, `init()` and the default value of `$where` of the query class are the
     * framework's, so that a new query of the class has no condition.
     */
    private function isConditionFreeQueryClass(ClassReflection $queryClassReflection): bool
    {
        $nativeReflection = $queryClassReflection->getNativeReflection();
        $constructor = $nativeReflection->getConstructor();

        if ($constructor === null || !$nativeReflection->hasMethod('init') || !$nativeReflection->hasProperty('where')) {
            return false;
        }

        $declaringClassNames = [
            $constructor->getDeclaringClass()->getName(),
            $nativeReflection->getMethod('init')->getDeclaringClass()->getName(),
            $nativeReflection->getProperty('where')->getDeclaringClass()->getName(),
        ];

        return array_diff($declaringClassNames, self::FRAMEWORK_QUERY_CLASSES) === [];
    }
}
