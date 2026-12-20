<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Rules;

use MSpirkov\Yii2\Rector\Analyzers\FindByConditionAnalyzer;
use PhpParser\Node;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Scalar\String_;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\Contract\DocumentedRuleInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use yii\db\ActiveRecordInterface;

final class ReplaceFindWhereAllWithFindAllRector extends AbstractRector implements DocumentedRuleInterface
{
    private FindByConditionAnalyzer $findByConditionAnalyzer;

    public function __construct(FindByConditionAnalyzer $findByConditionAnalyzer)
    {
        $this->findByConditionAnalyzer = $findByConditionAnalyzer;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace `find()->where([...])->all()` on an ActiveRecord class with the equivalent '
            . '`findAll([...])`. Only fires when the `where()` condition is a literal array keyed '
            . 'entirely by string literals: `findAll()` treats any other condition shape (scalar, '
            . 'list, `Expression`) as a primary key lookup instead of forwarding it to `where()` '
            . 'unchanged, so those shapes are intentionally left untouched.',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        $customers = Customer::find()->where(['status' => 1])->all();
                        CODE_SAMPLE
                    ,
                    <<<'CODE_SAMPLE'
                        $customers = Customer::findAll(['status' => 1]);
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
        if (!$this->isName($node->name, 'all')) {
            return null;
        }

        // `findAll()` has no parameter for the connection that `all()` takes
        if ($node->getArgs() !== []) {
            return null;
        }

        $whereCall = $node->var;

        if (!$whereCall instanceof MethodCall) {
            return null;
        }

        if (!$this->isName($whereCall->name, 'where')) {
            return null;
        }

        // `findAll()` has no parameter for the `$params` of `where()`
        if (\count($whereCall->getArgs()) !== 1) {
            return null;
        }

        $condition = $whereCall->getArgs()[0]->value;

        // `findAll()` takes a condition that isn't an associative array, e.g. a list, for primary key values
        if (!$condition instanceof Array_ || !$this->isAssociativeArrayLiteral($condition)) {
            return null;
        }

        $findCall = $whereCall->var;

        if (!$findCall instanceof StaticCall) {
            return null;
        }

        if (!$this->isName($findCall->name, 'find')) {
            return null;
        }

        if ($findCall->getArgs() !== []) {
            return null;
        }

        if (!$this->isObjectType($findCall->class, new ObjectType(ActiveRecordInterface::class))) {
            return null;
        }

        // `findAll()` adds the condition to the query of `find()` instead of replacing the query's condition, and in
        // `yii\db\ActiveRecord` it rejects keys that aren't column names
        if (!$this->findByConditionAnalyzer->isFindWhereReplaceable($findCall, $condition)) {
            return null;
        }

        return new StaticCall($findCall->class, 'findAll', $whereCall->getArgs());
    }

    /**
     * Checks whether the array has items and string literal keys only, so that `ArrayHelper::isAssociative()` is `true`
     * for it.
     */
    private function isAssociativeArrayLiteral(Array_ $array): bool
    {
        if ($array->items === []) {
            return false;
        }

        foreach ($array->items as $item) {
            if (!$item->key instanceof String_) {
                return false;
            }
        }

        return true;
    }
}
