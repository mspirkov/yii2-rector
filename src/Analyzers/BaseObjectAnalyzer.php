<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Analyzers;

use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use ReflectionMethod;

/**
 * Checks how `BaseObject::__get()` and `BaseObject::__set()` reach the properties of a class through its getters and
 * setters.
 *
 * @internal
 */
final class BaseObjectAnalyzer
{
    private ParamAnalyzer $paramAnalyzer;

    public function __construct(ParamAnalyzer $paramAnalyzer)
    {
        $this->paramAnalyzer = $paramAnalyzer;
    }

    /**
     * Returns the getter or the setter of the property that `BaseObject::__get()` or `BaseObject::__set()` can call, or
     * `null` when the class has none.
     */
    public function findPropertyUsableMethod(
        ClassReflection $classReflection,
        string $propertyName,
        bool $isGetter
    ): ?ReflectionMethod {
        $methodName = ($isGetter ? 'get' : 'set') . ucfirst($propertyName);

        $nativeReflection = $classReflection->getNativeReflection();
        if (!$nativeReflection->hasMethod($methodName)) {
            return null;
        }

        $reflectionMethod = $nativeReflection->getMethod($methodName);
        if (!$reflectionMethod->isPublic() || $reflectionMethod->isStatic()) {
            return null;
        }

        $parameters = $reflectionMethod->getParameters();

        // `__get()` calls the getter without arguments
        if ($isGetter) {
            return $this->paramAnalyzer->isAllNativeParamsOptional($parameters) ? $reflectionMethod : null;
        }

        // `__set()` calls the setter with the value as its only argument
        if ($parameters === [] || !$this->paramAnalyzer->isAllNativeParamsOptionalAfterFirst($parameters)) {
            return null;
        }

        return $reflectionMethod;
    }

    public function hasPropertyUsableMethod(ClassReflection $classReflection, string $propertyName, bool $isGetter): bool
    {
        return $this->findPropertyUsableMethod($classReflection, $propertyName, $isGetter) !== null;
    }

    /**
     * Checks whether the class has a public property of the name, which PHP accesses directly, without calling the
     * getter or the setter.
     */
    public function hasConflictingNativeProperty(ClassReflection $classReflection, string $propertyName): bool
    {
        return $classReflection->hasNativeProperty($propertyName)
            && $classReflection->getNativeProperty($propertyName)->isPublic();
    }

    /**
     * Checks whether the scope can access a native property of the name. PHP then reads or writes the property
     * directly, or fails to write it when its set visibility is narrower, and calls neither `__get()` nor `__set()`.
     */
    public function isNativePropertyAccessible(ClassReflection $classReflection, string $propertyName, Scope $scope): bool
    {
        if (!$classReflection->hasNativeProperty($propertyName)) {
            return false;
        }

        // Rector analyses a trait as a class of its own, while its code runs in the scope of the class that uses it
        if ($scope->isInClass() && $scope->getClassReflection()->isTrait()) {
            return true;
        }

        // The set visibility can only be narrower than the read one, so a property the scope can't read, it can't write
        return $scope->canReadProperty($classReflection->getNativeProperty($propertyName));
    }

    /**
     * Checks whether the `__get()` or the `__set()` of the class is declared by a class other than the known ones, so
     * that its magic properties may have no getters or setters behind them.
     *
     * @param list<class-string> $knownDeclaringClasses
     */
    public function hasCustomMagicAccessors(ClassReflection $classReflection, array $knownDeclaringClasses): bool
    {
        return $this->isCustomMagicAccessor($classReflection, '__get', $knownDeclaringClasses)
            || $this->isCustomMagicAccessor($classReflection, '__set', $knownDeclaringClasses);
    }

    /**
     * @param list<class-string> $knownDeclaringClasses
     */
    private function isCustomMagicAccessor(ClassReflection $classReflection, string $methodName, array $knownDeclaringClasses): bool
    {
        $declaringClassName = $classReflection->getNativeReflection()->getMethod($methodName)->getDeclaringClass()->getName();

        return !in_array($declaringClassName, $knownDeclaringClasses, true);
    }
}
