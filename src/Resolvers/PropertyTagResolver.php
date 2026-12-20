<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Resolvers;

use PHPStan\PhpDoc\Tag\PropertyTag;
use PHPStan\Reflection\ClassReflection;

/**
 * Finds the `@property`, `@property-read` or `@property-write` tag of a property, also an inherited one.
 *
 * @internal
 */
final class PropertyTagResolver
{
    /**
     * Returns the tag of the property from the PHPDoc of the class, of its traits, of its ancestors or of its
     * interfaces, in that order, or `null` when none of them has one.
     */
    public function resolve(ClassReflection $classReflection, string $propertyName): ?PropertyTag
    {
        $propertyTags = $classReflection->getPropertyTags();

        if (isset($propertyTags[$propertyName])) {
            return $propertyTags[$propertyName];
        }

        foreach ($classReflection->getTraits() as $trait) {
            $propertyTag = $this->resolve($trait, $propertyName);

            if ($propertyTag !== null) {
                return $propertyTag;
            }
        }

        $parentClass = $classReflection->getParentClass();

        if ($parentClass !== null) {
            $propertyTag = $this->resolve($parentClass, $propertyName);

            if ($propertyTag !== null) {
                return $propertyTag;
            }
        }

        foreach ($classReflection->getInterfaces() as $interface) {
            $propertyTag = $this->resolve($interface, $propertyName);

            if ($propertyTag !== null) {
                return $propertyTag;
            }
        }

        return null;
    }
}
