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
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\StaticPropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Unset_;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use Rector\PhpParser\AstResolver;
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

    /**
     * The methods that run before `Controller::init()` resolves the `request`/`response` properties from component IDs
     * into objects: the constructor, which runs `init()` at its end (see `BaseObject::__construct()`), and `init()`
     * itself, whose override can run code before it calls `parent::init()`.
     *
     * @var list<string>
     */
    private const PRE_INIT_METHOD_NAMES = [MethodName::CONSTRUCT, 'init'];

    private BetterNodeFinder $betterNodeFinder;

    private AstResolver $astResolver;

    public function __construct(BetterNodeFinder $betterNodeFinder, AstResolver $astResolver)
    {
        $this->betterNodeFinder = $betterNodeFinder;
        $this->astResolver = $astResolver;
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
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        $classMethods = $node->getMethods();
        if ($classMethods === []) {
            return null;
        }

        // The scope inside a method knows its class, an anonymous one included
        $classReflection = ScopeFetcher::fetch($classMethods[0])->getClassReflection();

        if (!$classReflection instanceof ClassReflection || !$classReflection->is(Controller::class)) {
            return null;
        }

        $preInitMethodNames = $this->resolvePreInitMethodNames($node, $classReflection);
        $hasChanged = false;

        foreach ($classMethods as $classMethod) {
            if (in_array($classMethod->name->toLowerString(), $preInitMethodNames, true)) {
                continue;
            }

            if ($this->replaceAppFetches($classMethod, $classReflection->getName())) {
                $hasChanged = true;
            }
        }

        return $hasChanged ? $node : null;
    }

    /**
     * Returns the lowercased names of the methods that can run before `Controller::init()` resolves the
     * `request`/`response` properties: the constructor, `init()` and every method of the controller they call, directly
     * or through each other, in the class itself or in any of its ancestors.
     *
     * @return list<string>
     */
    private function resolvePreInitMethodNames(Class_ $class, ClassReflection $classReflection): array
    {
        $methodNames = [];
        $pendingMethodNames = self::PRE_INIT_METHOD_NAMES;

        while ($pendingMethodNames !== []) {
            $methodName = array_shift($pendingMethodNames);
            if (in_array($methodName, $methodNames, true)) {
                continue;
            }

            $methodNames[] = $methodName;

            foreach ($this->resolveClassMethods($class, $classReflection, $methodName) as $classMethod) {
                $pendingMethodNames = array_merge($pendingMethodNames, $this->findOwnCalledMethodNames($classMethod));
            }
        }

        return $methodNames;
    }

    /**
     * Returns every declaration of the method in the class and its ancestors: an ancestor's declaration runs when the
     * class inherits it or calls it through `parent::`, and what it calls on `$this` reaches the class's own overrides.
     *
     * @return list<ClassMethod>
     */
    private function resolveClassMethods(Class_ $class, ClassReflection $classReflection, string $methodName): array
    {
        $classMethods = [];

        $ownClassMethod = $class->getMethod($methodName);
        if ($ownClassMethod instanceof ClassMethod) {
            $classMethods[] = $ownClassMethod;
        }

        foreach ($classReflection->getParents() as $parentClassReflection) {
            if (!$parentClassReflection->hasNativeMethod($methodName)) {
                continue;
            }

            $methodReflection = $parentClassReflection->getNativeMethod($methodName);

            // An inherited declaration is collected once, from the ancestor that declares it
            if ($methodReflection->getDeclaringClass()->getName() !== $parentClassReflection->getName()) {
                continue;
            }

            $classMethod = $this->astResolver->resolveClassMethodFromMethodReflection($methodReflection);
            if ($classMethod instanceof ClassMethod) {
                $classMethods[] = $classMethod;
            }
        }

        return $classMethods;
    }

    /**
     * Returns the lowercased names of the methods the method calls on the controller itself, through `$this->`,
     * `self::`, `static::` or `parent::`.
     *
     * @return list<string>
     */
    private function findOwnCalledMethodNames(ClassMethod $classMethod): array
    {
        $methodNames = [];
        $calls = $this->betterNodeFinder->findInstancesOf(
            $classMethod->stmts ?? [],
            [MethodCall::class, StaticCall::class]
        );

        foreach ($calls as $call) {
            $isOwnCall = $call instanceof MethodCall
                ? $this->isName($call->var, 'this')
                : $this->isNames($call->class, ['self', 'static', 'parent']);

            if (!$isOwnCall) {
                continue;
            }

            // A call with a dynamic name has no name to collect
            $methodName = $this->getName($call->name);
            if ($methodName !== null) {
                $methodNames[] = strtolower($methodName);
            }
        }

        return $methodNames;
    }

    /**
     * Replaces the `Yii::$app->request`/`response` fetches in the method with `$this->request`/`response`, and returns
     * whether it replaced any.
     */
    private function replaceAppFetches(ClassMethod $classMethod, string $className): bool
    {
        $stmts = $classMethod->stmts ?? [];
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

            if (!$this->isThisOfClass($propertyFetch, $className)) {
                continue;
            }

            $propertyFetch->var = new Variable('this');
            $hasChanged = true;
        }

        return $hasChanged;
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
            foreach ($unset->vars as $unsetVar) {
                $writtenExprs[] = $unsetVar;
            }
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
