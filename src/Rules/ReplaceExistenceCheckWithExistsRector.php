<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Equal;
use PhpParser\Node\Expr\BinaryOp\Greater;
use PhpParser\Node\Expr\BinaryOp\GreaterOrEqual;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotEqual;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\BinaryOp\Smaller;
use PhpParser\Node\Expr\BinaryOp\SmallerOrEqual;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PhpParser\Node\Stmt\Namespace_;
use PHPStan\Type\ObjectType;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\PhpParser\Node\FileNode;
use Rector\PhpParser\Node\Value\ValueResolver;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\Contract\DocumentedRuleInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use yii\db\QueryInterface;

final class ReplaceExistenceCheckWithExistsRector extends AbstractRector implements DocumentedRuleInterface
{
    /**
     * For an operator with `count()` on its left, the literal on its right at which the comparison checks that a row
     * exists (`true`) or that none does (`false`).
     *
     * @var array<class-string<BinaryOp>, array<int, bool>>
     */
    private const COUNT_POLARITY_BY_OPERATOR = [
        Greater::class => [0 => true],
        GreaterOrEqual::class => [1 => true],
        NotIdentical::class => [0 => true],
        NotEqual::class => [0 => true],
        Smaller::class => [1 => false],
        SmallerOrEqual::class => [0 => false],
        Identical::class => [0 => false],
        Equal::class => [0 => false],
    ];

    /**
     * The operators that change when the operands swap, to read `0 < count()` as `count() > 0`.
     *
     * @var array<class-string<BinaryOp>, class-string<BinaryOp>>
     */
    private const FLIPPED_OPERATOR = [
        Greater::class => Smaller::class,
        Smaller::class => Greater::class,
        GreaterOrEqual::class => SmallerOrEqual::class,
        SmallerOrEqual::class => GreaterOrEqual::class,
    ];

    /**
     * Whether `one()` compared with `null` by the operator checks that a row exists.
     *
     * @var array<class-string<BinaryOp>, bool>
     */
    private const ONE_POLARITY_BY_OPERATOR = [
        NotIdentical::class => true,
        Identical::class => false,
    ];

    /**
     * The query methods that set the limit and offset, which `exists()` applies and `count()` may ignore.
     *
     * @var list<string>
     */
    private const LIMITING_METHOD_NAMES = ['limit', 'offset'];

    private ValueResolver $valueResolver;

    private BetterNodeFinder $betterNodeFinder;

    public function __construct(ValueResolver $valueResolver, BetterNodeFinder $betterNodeFinder)
    {
        $this->valueResolver = $valueResolver;
        $this->betterNodeFinder = $betterNodeFinder;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace an existence check on a `yii\db\QueryInterface` result with the cheaper `->exists()` '
            . 'call. Recognises a `->count()` comparison against the boundary literals `0`/`1` (in either '
            . 'operand order) and a strict `->one() !== null` / `->one() === null` check. A check that '
            . 'means "no rows" (e.g. `count() < 1`, `one() === null`) is rewritten to the negated '
            . '`!exists()`, not `exists()`. Only the boundary comparisons that map unambiguously onto a '
            . 'presence/absence question are recognised — `count() > 1`, for instance, is left untouched',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        public function isEmailTaken(string $email): bool
                        {
                            return User::find()->where(['email' => $email])->one() !== null;
                        }

                        public function isEmailAvailable(string $email): bool
                        {
                            return User::find()->where(['email' => $email])->count() < 1;
                        }
                        CODE_SAMPLE
                    ,
                    <<<'CODE_SAMPLE'
                        public function isEmailTaken(string $email): bool
                        {
                            return User::find()->where(['email' => $email])->exists();
                        }

                        public function isEmailAvailable(string $email): bool
                        {
                            return !User::find()->where(['email' => $email])->exists();
                        }
                        CODE_SAMPLE
                ),
            ]
        );
    }

    public function getNodeTypes(): array
    {
        // Visited per scope, so that a `count()` check can look through the rest of the scope for a limit on its query
        return [FileNode::class, Namespace_::class, ClassMethod::class, Function_::class];
    }

    /**
     * @param FileNode|Namespace_|ClassMethod|Function_ $node
     */
    public function refactor(Node $node): ?Node
    {
        $scopeStmts = $this->resolveScopeStmts($node);

        // `traverseNodesWithCallable()` doesn't report what it replaced, so a read-only pass decides that beforehand
        $hasExistenceCheck = $this->betterNodeFinder->findFirst(
            $scopeStmts,
            fn(Node $subNode): bool => $subNode instanceof BinaryOp
                && $this->createExistsCheck($subNode, $scopeStmts) instanceof Expr,
        ) instanceof Node;

        if (!$hasExistenceCheck) {
            return null;
        }

        $this->traverseNodesWithCallable(
            $scopeStmts,
            fn(Node $subNode): ?Expr => $subNode instanceof BinaryOp
                ? $this->createExistsCheck($subNode, $scopeStmts)
                : null,
        );

        return $node;
    }

    /**
     * Returns the statements of the scope the node opens: a function's body, or the top-level code of a file or
     * namespace. Closures and arrow functions belong to the scope they're written in, since they can share its
     * variables. A class or function declared inside a function body counts as part of it too, which only makes the
     * search for a limit on a variable's query broader.
     *
     * @param FileNode|Namespace_|ClassMethod|Function_ $node
     *
     * @return Stmt[]
     */
    private function resolveScopeStmts(Stmt $node): array
    {
        if ($node instanceof ClassMethod || $node instanceof Function_) {
            return $node->stmts ?? [];
        }

        // A namespaced file's top-level code is visited through its `Namespace_` nodes
        if ($node instanceof FileNode && $node->isNamespaced()) {
            return [];
        }

        // A class or function declared at the top level is visited as a scope of its own
        return \array_values(\array_filter(
            $node->stmts,
            static fn(Stmt $stmt): bool => !$stmt instanceof ClassLike && !$stmt instanceof Function_,
        ));
    }

    /**
     * Returns the `exists()` check that replaces the binary operation, or `null` when it isn't an existence check
     * that `exists()` answers the same way.
     *
     * @param Stmt[] $scopeStmts the statements of the scope the binary operation is in
     */
    private function createExistsCheck(BinaryOp $binaryOp, array $scopeStmts): ?Expr
    {
        $countMatch = $this->matchCountComparison($binaryOp);
        $match = $countMatch ?? $this->matchOneNullComparison($binaryOp);

        if ($match === null) {
            return null;
        }

        [$queryExpr, $exists] = $match;

        if (!$this->isObjectType($queryExpr, new ObjectType(QueryInterface::class))) {
            return null;
        }

        // `exists()` applies the limit and offset. `count()` ignores them in `yii\db\Query` unless `distinct`,
        // `groupBy`, `having` or `union` makes it count over a subquery, always in mongodb's query, and in redis's
        // query without a condition or with one on the primary key.
        if ($countMatch !== null && $this->canHaveLimitOrOffset($queryExpr, $scopeStmts)) {
            return null;
        }

        $existsCall = new MethodCall($queryExpr, 'exists');

        return $exists ? $existsCall : new BooleanNot($existsCall);
    }

    /**
     * Returns the query whose `count()` is compared and whether the comparison checks that a row exists, or `null`
     * when it isn't a comparison that `exists()` can replace.
     *
     * @return array{0: Expr, 1: bool}|null
     */
    private function matchCountComparison(BinaryOp $node): ?array
    {
        if ($node->left instanceof MethodCall && $this->isName($node->left->name, 'count')) {
            $countCall = $node->left;
            $literal = $node->right;
            $operatorClass = \get_class($node);
        } elseif ($node->right instanceof MethodCall && $this->isName($node->right->name, 'count')) {
            $countCall = $node->right;
            $literal = $node->left;
            $operatorClass = self::FLIPPED_OPERATOR[\get_class($node)] ?? \get_class($node);
        } else {
            return null;
        }

        if (!$literal instanceof Int_) {
            return null;
        }

        $polarity = self::COUNT_POLARITY_BY_OPERATOR[$operatorClass][$literal->value] ?? null;

        if ($polarity === null) {
            return null;
        }

        // `count('column')` counts only the rows where the column isn't `null`
        if ($countCall->getArgs() !== []) {
            return null;
        }

        return [$countCall->var, $polarity];
    }

    /**
     * Returns the same as `matchCountComparison()` for `one()` compared with `null`.
     *
     * @return array{0: Expr, 1: bool}|null
     */
    private function matchOneNullComparison(BinaryOp $node): ?array
    {
        $polarity = self::ONE_POLARITY_BY_OPERATOR[\get_class($node)] ?? null;

        if ($polarity === null) {
            return null;
        }

        if ($node->left instanceof MethodCall && $this->isName($node->left->name, 'one')) {
            $oneCall = $node->left;
            $otherSide = $node->right;
        } elseif ($node->right instanceof MethodCall && $this->isName($node->right->name, 'one')) {
            $oneCall = $node->right;
            $otherSide = $node->left;
        } else {
            return null;
        }

        if (!$this->valueResolver->isNull($otherSide)) {
            return null;
        }

        if ($oneCall->getArgs() !== []) {
            return null;
        }

        return [$oneCall->var, $polarity];
    }

    /**
     * Whether a limit or offset can be set on the query: by a `limit()`/`offset()` call in the method chain that
     * builds it, or, for a chain that starts from a variable holding a query, anywhere in the scope through that
     * variable. A limit the query already comes with, as a parameter, a property or another method's result, isn't
     * seen.
     *
     * @param Stmt[] $scopeStmts
     */
    private function canHaveLimitOrOffset(Expr $queryExpr, array $scopeStmts): bool
    {
        if ($this->hasLimitingCall($queryExpr)) {
            return true;
        }

        $chainRoot = $this->resolveChainRoot($queryExpr);

        // A chain that starts from a variable holding something else, like `$customer->getOrders()`, builds a new query
        if (
            !$chainRoot instanceof Variable
            || !\is_string($chainRoot->name)
            || !$this->isObjectType($chainRoot, new ObjectType(QueryInterface::class))
        ) {
            return false;
        }

        $variableName = $chainRoot->name;

        return $this->betterNodeFinder->findFirst(
            $scopeStmts,
            fn(Node $node): bool => $this->isLimitingVariable($node, $variableName),
        ) instanceof Node;
    }

    /**
     * Whether the node sets a limit or offset on the query in the variable: a `limit()`/`offset()` call in a method
     * chain that starts from the variable, like `$query->where(...)->limit(10)`, or an assignment like
     * `$query = Item::find()->limit(10)`.
     */
    private function isLimitingVariable(Node $node, string $variableName): bool
    {
        if ($node instanceof Assign) {
            return $node->var instanceof Variable
                && $this->isName($node->var, $variableName)
                && $this->hasLimitingCall($node->expr);
        }

        if (!$node instanceof MethodCall || !$this->isNames($node->name, self::LIMITING_METHOD_NAMES)) {
            return false;
        }

        $chainRoot = $this->resolveChainRoot($node->var);

        return $chainRoot instanceof Variable && $this->isName($chainRoot, $variableName);
    }

    /**
     * Whether the method chain that builds the expression, like `$query->where(...)->limit(10)`, calls `limit()` or
     * `offset()`.
     */
    private function hasLimitingCall(Expr $expr): bool
    {
        while ($expr instanceof MethodCall) {
            if ($this->isNames($expr->name, self::LIMITING_METHOD_NAMES)) {
                return true;
            }

            $expr = $expr->var;
        }

        return false;
    }

    /**
     * Returns the expression a method chain starts from, like `$query` in `$query->where(...)->limit(10)`.
     */
    private function resolveChainRoot(Expr $expr): Expr
    {
        while ($expr instanceof MethodCall) {
            $expr = $expr->var;
        }

        return $expr;
    }
}
