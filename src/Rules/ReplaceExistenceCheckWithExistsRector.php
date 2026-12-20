<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\BinaryOp\Identical;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use PhpParser\Node\Expr\BooleanNot;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Type\ObjectType;
use Rector\PhpParser\Node\Value\ValueResolver;
use Rector\Rector\AbstractRector;
use Symplify\RuleDocGenerator\Contract\DocumentedRuleInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use yii\db\ActiveQueryInterface;

final class ReplaceExistenceCheckWithExistsRector extends AbstractRector implements DocumentedRuleInterface
{
    /**
     * Whether `one()` compared with `null` by the operator checks that a row exists.
     *
     * @var array<class-string<BinaryOp>, bool>
     */
    private const ONE_POLARITY_BY_OPERATOR = [
        NotIdentical::class => true,
        Identical::class => false,
    ];

    private ValueResolver $valueResolver;

    public function __construct(ValueResolver $valueResolver)
    {
        $this->valueResolver = $valueResolver;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace an existence check on a `yii\db\ActiveQueryInterface` result with the cheaper `->exists()` '
            . 'call. Recognises a strict `->one() !== null` / `->one() === null` check, in either operand '
            . 'order. A check that means "no rows" (`one() === null`) is rewritten to the negated `!exists()`',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        public function isEmailTaken(string $email): bool
                        {
                            return User::find()->where(['email' => $email])->one() !== null;
                        }

                        public function isEmailAvailable(string $email): bool
                        {
                            return User::find()->where(['email' => $email])->one() === null;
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
        return [BinaryOp::class];
    }

    /**
     * @param BinaryOp $node
     */
    public function refactor(Node $node): ?Node
    {
        // `count()` comparisons stay as they are: in some queries `count()` ignores the limit and offset, which
        // `exists()` always applies
        $match = $this->matchOneNullComparison($node);

        if ($match === null) {
            return null;
        }

        [$queryExpr, $exists] = $match;

        // `one()` of a query that isn't an active one returns `false`, not `null`, when there's no row
        if (!$this->isObjectType($queryExpr, new ObjectType(ActiveQueryInterface::class))) {
            return null;
        }

        $existsCall = new MethodCall($queryExpr, 'exists');

        return $exists ? $existsCall : new BooleanNot($existsCall);
    }

    /**
     * Returns the query whose `one()` is compared with `null` and whether the comparison checks that a row exists, or
     * `null` when it isn't such a comparison.
     *
     * @return array{0: Expr, 1: bool}|null
     */
    private function matchOneNullComparison(BinaryOp $node): ?array
    {
        $polarity = self::ONE_POLARITY_BY_OPERATOR[get_class($node)] ?? null;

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
}
