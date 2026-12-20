<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\Contract\DocumentedRuleInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use yii\base\Model;

final class MergeModelRulesRector extends AbstractRector implements DocumentedRuleInterface
{
    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Merge `yii\base\Model::rules()` entries that configure the same validator with the same '
            . 'options but a different attribute into one entry, combining their attributes into a '
            . 'single array (an attribute already present in another merged entry is not duplicated). '
            . 'Two entries only merge when everything after the attribute(s) — the validator and any '
            . 'options — is identical and no rule between them validates an attribute of the later entry, '
            . 'so every attribute is still validated in the same order; a `rules()` body that isn\'t a '
            . 'single `return [...]` of literal rule arrays is left untouched',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        class LoginForm extends Model
                        {
                            public function rules(): array
                            {
                                return [
                                    ['login', 'required'],
                                    ['password', 'required'],
                                ];
                            }
                        }
                        CODE_SAMPLE
                    ,
                    <<<'CODE_SAMPLE'
                        class LoginForm extends Model
                        {
                            public function rules(): array
                            {
                                return [
                                    [['login', 'password'], 'required'],
                                ];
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

        if (!$this->isObjectType($node, new ObjectType(Model::class))) {
            return null;
        }

        $rulesMethod = $node->getMethod('rules');

        if ($rulesMethod === null) {
            return null;
        }

        $topArray = $this->matchTopLevelArray($rulesMethod);

        if ($topArray === null) {
            return null;
        }

        $tuples = $this->resolveTuples($topArray);
        $groups = $this->groupMergeableIndices($tuples, $this->resolveAttributeNamesByIndex($topArray));

        if ($groups === []) {
            return null;
        }

        $this->mergeGroups($topArray, $tuples, $groups);

        return $node;
    }

    /**
     * Returns the array that `rules()` returns when that `return` is its only statement, or `null` otherwise.
     */
    private function matchTopLevelArray(ClassMethod $classMethod): ?Array_
    {
        $stmts = $classMethod->stmts;

        if ($stmts === null || \count($stmts) !== 1) {
            return null;
        }

        $onlyStmt = $stmts[0];

        if (!$onlyStmt instanceof Return_ || $onlyStmt->expr === null) {
            return null;
        }

        if (!$onlyStmt->expr instanceof Array_) {
            return null;
        }

        return $onlyStmt->expr;
    }

    /**
     * Returns the rules that can be merged, each with its position in the array, its attributes and its other items.
     *
     * @return list<array{index: int, attrExprs: list<Expr>, restItems: list<ArrayItem>, tupleArray: Array_}>
     */
    private function resolveTuples(Array_ $topArray): array
    {
        $tuples = [];

        foreach ($topArray->items as $index => $topItem) {
            // A key lets other code refer to the rule, e.g. to unset it from `parent::rules()` in a subclass
            if ($topItem->key !== null) {
                continue;
            }

            $tuple = $this->parseTuple($topItem);

            if ($tuple !== null) {
                $tuples[] = [
                    'index' => (int) $index,
                    'attrExprs' => $tuple['attrExprs'],
                    'restItems' => $tuple['restItems'],
                    'tupleArray' => $tuple['tupleArray'],
                ];
            }
        }

        return $tuples;
    }

    /**
     * Splits a rule into its attributes and the items after them, or returns `null` when it isn't a list of the
     * attributes, the validator and its options.
     *
     * @return array{attrExprs: list<Expr>, restItems: list<ArrayItem>, tupleArray: Array_}|null
     */
    private function parseTuple(ArrayItem $topItem): ?array
    {
        if ($topItem->byRef || $topItem->unpack) {
            return null;
        }

        if (!$topItem->value instanceof Array_) {
            return null;
        }

        $tupleArray = $topItem->value;

        if (\count($tupleArray->items) < 2) {
            return null;
        }

        $attributeItem = $tupleArray->items[0];

        if ($attributeItem->byRef || $attributeItem->unpack || $attributeItem->key !== null) {
            return null;
        }

        $attrExprs = $this->resolveAttributeExprs($attributeItem->value);

        if ($attrExprs === []) {
            return null;
        }

        $restItems = [];

        foreach ($tupleArray->items as $itemIndex => $tupleItem) {
            if ($itemIndex !== 0) {
                $restItems[] = $tupleItem;
            }
        }

        return [
            'attrExprs' => $attrExprs,
            'restItems' => $restItems,
            'tupleArray' => $tupleArray,
        ];
    }

    /**
     * Returns the attributes of a rule, given as one or as an array, or none when the array isn't a plain list.
     *
     * @return list<Expr>
     */
    private function resolveAttributeExprs(Expr $expr): array
    {
        if (!$expr instanceof Array_) {
            return [$expr];
        }

        $exprs = [];

        foreach ($expr->items as $item) {
            if ($item->byRef || $item->unpack || $item->key !== null) {
                return [];
            }

            $exprs[] = $item->value;
        }

        return $exprs;
    }

    /**
     * Returns the names of the attributes each rule in the array validates, by the rule's position, with `null` for a
     * rule whose attributes the code doesn't tell, e.g. a spread or a rule naming an attribute by a constant.
     *
     * @return list<list<string>|null>
     */
    private function resolveAttributeNamesByIndex(Array_ $topArray): array
    {
        $attributeNamesByIndex = [];

        foreach ($topArray->items as $topItem) {
            $tuple = $this->parseTuple($topItem);
            $attributeNamesByIndex[] = $tuple === null ? null : $this->resolveAttributeNames($tuple['attrExprs']);
        }

        return $attributeNamesByIndex;
    }

    /**
     * Returns the names of the given attributes, or `null` when any of them isn't a string literal.
     *
     * @param list<Expr> $attrExprs
     *
     * @return list<string>|null
     */
    private function resolveAttributeNames(array $attrExprs): ?array
    {
        $names = [];

        foreach ($attrExprs as $attrExpr) {
            if (!$attrExpr instanceof String_) {
                return null;
            }

            // Yii strips the `!` that marks an attribute as unsafe before validating it
            $names[] = \ltrim($attrExpr->value, '!');
        }

        return $names;
    }

    /**
     * Returns the groups of rules to merge, each a rule that stays in place followed by the later rules merged into
     * it. Each rule merges into the first earlier rule with the same validator and options that stays in place and
     * leaves no rule validating one of its attributes between the two, or stays in place itself when there's none.
     *
     * @param list<array{index: int, attrExprs: list<Expr>, restItems: list<ArrayItem>, tupleArray: Array_}> $tuples
     * @param list<list<string>|null> $attributeNamesByIndex
     *
     * @return list<list<int>>
     */
    private function groupMergeableIndices(array $tuples, array $attributeNamesByIndex): array
    {
        $keysByIndex = [];

        foreach ($tuples as $tuple) {
            // The validator and the options print the same, whatever their formatting and comments
            $keysByIndex[$tuple['index']] = $this->nodeComparator->printWithoutComments($tuple['restItems']);
        }

        // The index each rule's attributes are validated at once merged: its own, or that of the rule it merges into
        $finalIndices = [];
        $keptIndicesByKey = [];
        $mergedIndicesByTargetIndex = [];

        foreach ($attributeNamesByIndex as $index => $attributeNames) {
            $key = $keysByIndex[$index] ?? null;
            $targetIndex = $key === null ? null : $this->findTargetIndex(
                $keptIndicesByKey[$key] ?? [],
                $this->resolveEarliestTargetIndex($attributeNames, $attributeNamesByIndex, $finalIndices),
            );

            if ($targetIndex === null) {
                $finalIndices[$index] = $index;

                if ($key !== null) {
                    $keptIndicesByKey[$key][] = $index;
                }

                continue;
            }

            $finalIndices[$index] = $targetIndex;
            $mergedIndicesByTargetIndex[$targetIndex][] = $index;
        }

        $groups = [];

        foreach ($mergedIndicesByTargetIndex as $targetIndex => $mergedIndices) {
            $groups[] = \array_merge([$targetIndex], $mergedIndices);
        }

        return $groups;
    }

    /**
     * Returns the lowest index a rule's attributes can be validated at, given where the attributes of each earlier
     * rule end up validated.
     *
     * @param list<string>|null $attributeNames
     * @param list<list<string>|null> $attributeNamesByIndex
     * @param array<int, int> $finalIndices
     */
    private function resolveEarliestTargetIndex(
        ?array $attributeNames,
        array $attributeNamesByIndex,
        array $finalIndices
    ): int {
        $earliestIndex = 0;

        foreach ($finalIndices as $earlierIndex => $finalIndex) {
            // Validators run in the order of `rules()` and can change a value or skip an attribute that already has
            // an error, so an attribute must not move before a rule that validated it earlier, e.g. a `default` that
            // fills the value a `required` checks.
            if ($this->canShareAttribute($attributeNamesByIndex[$earlierIndex], $attributeNames)) {
                $earliestIndex = \max($earliestIndex, $finalIndex);
            }
        }

        return $earliestIndex;
    }

    /**
     * Returns the first of the given ascending indices that is at least the earliest one, or `null` when there's none.
     *
     * @param list<int> $keptIndices
     */
    private function findTargetIndex(array $keptIndices, int $earliestIndex): ?int
    {
        foreach ($keptIndices as $keptIndex) {
            if ($keptIndex >= $earliestIndex) {
                return $keptIndex;
            }
        }

        return null;
    }

    /**
     * Returns whether two rules may validate a common attribute, which is always the case when the attributes of
     * either of them are unknown (`null`).
     *
     * @param list<string>|null $firstNames
     * @param list<string>|null $secondNames
     */
    private function canShareAttribute(?array $firstNames, ?array $secondNames): bool
    {
        if ($firstNames === null || $secondNames === null) {
            return true;
        }

        return \array_intersect($firstNames, $secondNames) !== [];
    }

    /**
     * Moves the attributes of the rules in each group into the first of them and removes the others.
     *
     * @param list<array{index: int, attrExprs: list<Expr>, restItems: list<ArrayItem>, tupleArray: Array_}> $tuples
     * @param list<list<int>> $groups
     */
    private function mergeGroups(Array_ $topArray, array $tuples, array $groups): void
    {
        $tuplesByIndex = [];

        foreach ($tuples as $tuple) {
            $tuplesByIndex[$tuple['index']] = $tuple;
        }

        $indicesToRemove = [];

        foreach ($groups as $indices) {
            $firstIndex = $indices[0];
            $mergedAttrExprs = [];

            foreach ($indices as $index) {
                foreach ($tuplesByIndex[$index]['attrExprs'] as $attrExpr) {
                    if (!$this->hasEqualExpr($mergedAttrExprs, $attrExpr)) {
                        $mergedAttrExprs[] = $attrExpr;
                    }
                }
            }

            // Duplicate rules of a single attribute merge into a rule of that attribute alone
            $newAttributeExpr = \count($mergedAttrExprs) === 1
                ? $mergedAttrExprs[0]
                : new Array_($this->createArrayItems($mergedAttrExprs));

            $tuplesByIndex[$firstIndex]['tupleArray']->items[0] = new ArrayItem($newAttributeExpr);

            foreach (\array_slice($indices, 1) as $index) {
                $indicesToRemove[$index] = true;
            }
        }

        $newTopItems = [];

        foreach ($topArray->items as $index => $topItem) {
            if (!isset($indicesToRemove[$index])) {
                $newTopItems[] = $topItem;
            }
        }

        $topArray->items = $newTopItems;
    }

    /**
     * @param list<Expr> $exprs
     */
    private function hasEqualExpr(array $exprs, Expr $expr): bool
    {
        foreach ($exprs as $existingExpr) {
            if ($this->nodeComparator->areNodesEqual($existingExpr, $expr)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<Expr> $exprs
     *
     * @return list<ArrayItem>
     */
    private function createArrayItems(array $exprs): array
    {
        $items = [];

        foreach ($exprs as $expr) {
            $items[] = new ArrayItem($expr);
        }

        return $items;
    }
}
