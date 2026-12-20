<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Rules;

use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\AssignRef;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Expression;
use PhpParser\Node\Stmt\Unset_;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use Rector\PhpParser\Node\BetterNodeFinder;
use Rector\PHPStan\ScopeFetcher;
use Rector\Rector\AbstractRector;
use Rector\ValueObject\MethodName;
use Symplify\RuleDocGenerator\Contract\DocumentedRuleInterface;
use Symplify\RuleDocGenerator\ValueObject\CodeSample\CodeSample;
use Symplify\RuleDocGenerator\ValueObject\RuleDefinition;
use yii\BaseYii;
use yii\base\Controller;

final class ReplaceAppRequestResponseWithThisRector extends AbstractRector implements DocumentedRuleInterface
{
    /** @var list<string> */
    private const PROPERTY_NAMES = ['request', 'response'];

    private const INIT_METHOD = 'init';

    private BetterNodeFinder $betterNodeFinder;

    public function __construct(BetterNodeFinder $betterNodeFinder)
    {
        $this->betterNodeFinder = $betterNodeFinder;
    }

    public function getRuleDefinition(): RuleDefinition
    {
        return new RuleDefinition(
            'Replace `Yii::$app->request`/`Yii::$app->response` with `$this->request`/`$this->response` '
            . 'inside a `yii\base\Controller` subclass — the controller already exposes the same request/'
            . 'response objects through its own properties',
            [
                new CodeSample(
                    <<<'CODE_SAMPLE'
                        class SiteController extends Controller
                        {
                            public function actionIndex()
                            {
                                Yii::$app->response->format = Response::FORMAT_JSON;

                                $ip = Yii::$app->request->getUserIP();
                            }
                        }
                        CODE_SAMPLE
                    ,
                    <<<'CODE_SAMPLE'
                        class SiteController extends Controller
                        {
                            public function actionIndex()
                            {
                                $this->response->format = Response::FORMAT_JSON;

                                $ip = $this->request->getUserIP();
                            }
                        }
                        CODE_SAMPLE
                ),
            ]
        );
    }

    public function getNodeTypes(): array
    {
        return [ClassMethod::class];
    }

    /**
     * @param ClassMethod $node
     */
    public function refactor(Node $node): ?Node
    {
        $classReflection = ScopeFetcher::fetch($node)->getClassReflection();

        if (!$classReflection instanceof ClassReflection || !$classReflection->is(Controller::class)) {
            return null;
        }

        // The controller's `request`/`response` properties hold the component IDs until `Controller::init()` resolves
        // them into the objects
        if ($this->isName($node, MethodName::CONSTRUCT)) {
            return null;
        }

        $stmts = $this->isName($node, self::INIT_METHOD)
            ? $this->resolveStmtsAfterParentInit($node)
            : $node->stmts ?? [];
        $writtenExprs = $this->findWrittenExprs($stmts);
        $hasChanged = false;

        foreach ($this->betterNodeFinder->findInstanceOf($stmts, PropertyFetch::class) as $propertyFetch) {
            if (!$this->isAppRequestOrResponseFetch($propertyFetch)) {
                continue;
            }

            // Writing `Yii::$app->request`/`response` goes to the application, where both are read-only, while writing
            // `$this->request`/`response` would only replace the controller's own reference
            if (in_array($propertyFetch, $writtenExprs, true)) {
                continue;
            }

            if (!$this->isThisOfClass($propertyFetch, $classReflection->getName())) {
                continue;
            }

            $propertyFetch->var = new Variable('this');
            $hasChanged = true;
        }

        return $hasChanged ? $node : null;
    }

    /**
     * Returns the statements of `init()` that follow its top-level `parent::init();` statement, or none if it has no
     * such statement.
     *
     * @return list<Stmt>
     */
    private function resolveStmtsAfterParentInit(ClassMethod $classMethod): array
    {
        $stmts = array_values($classMethod->stmts ?? []);

        foreach ($stmts as $index => $stmt) {
            if ($this->isParentInitCall($stmt)) {
                return array_slice($stmts, $index + 1);
            }
        }

        return [];
    }

    private function isParentInitCall(Stmt $stmt): bool
    {
        return $stmt instanceof Expression
            && $stmt->expr instanceof StaticCall
            && $this->isName($stmt->expr->class, 'parent')
            && $this->isName($stmt->expr->name, self::INIT_METHOD);
    }

    /**
     * Returns the expressions the statements write to as a whole: the targets of assignments, compound assignments and
     * reference assignments, the source a reference is bound to, `unset()` arguments and the elements of a
     * destructuring target.
     *
     * @param Stmt[] $stmts
     *
     * @return list<Expr>
     */
    private function findWrittenExprs(array $stmts): array
    {
        $writtenExprs = [];
        $assigns = $this->betterNodeFinder->findInstancesOf($stmts, [Assign::class, AssignOp::class, AssignRef::class]);

        foreach ($assigns as $assign) {
            $writtenExprs[] = $assign->var;
        }

        // Writing through the reference writes the property it is bound to
        foreach ($this->betterNodeFinder->findInstanceOf($stmts, AssignRef::class) as $assignRef) {
            $writtenExprs[] = $assignRef->expr;
        }

        foreach ($this->betterNodeFinder->findInstanceOf($stmts, Unset_::class) as $unset) {
            array_push($writtenExprs, ...$unset->vars);
        }

        // `[$a, $b] = ...` and `list($a, $b) = ...` assign each element on its own
        foreach ($this->betterNodeFinder->findInstanceOf($stmts, List_::class) as $list) {
            foreach ($list->items as $item) {
                if ($item instanceof ArrayItem) {
                    $writtenExprs[] = $item->value;
                }
            }
        }

        return $writtenExprs;
    }

    private function isAppRequestOrResponseFetch(PropertyFetch $propertyFetch): bool
    {
        $propertyName = $this->getName($propertyFetch->name);
        if ($propertyName === null || !in_array($propertyName, self::PROPERTY_NAMES, true)) {
            return false;
        }

        $fetchedVar = $propertyFetch->var;
        if (!$fetchedVar instanceof StaticPropertyFetch || !$this->isName($fetchedVar->name, 'app')) {
            return false;
        }

        return $this->isObjectType($fetchedVar->class, new ObjectType(BaseYii::class));
    }

    /**
     * Checks that `$this` where the property fetch runs is the given class: it isn't undefined, as in a static method,
     * closure or arrow function, and isn't an anonymous class declared inside the method, whose methods are visited on
     * their own.
     */
    private function isThisOfClass(PropertyFetch $propertyFetch, string $className): bool
    {
        // With the attributes of the node, `$this` gets its type from the scope the node is in
        $thisVariable = new Variable('this');
        $thisVariable->setAttributes($propertyFetch->getAttributes());

        return $this->getType($thisVariable)->getObjectClassNames() === [$className];
    }
}
