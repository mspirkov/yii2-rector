<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests;

use FilesystemIterator;
use MSpirkov\Yii2\Rector\Yii2SetList;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use RuntimeException;
use SplFileInfo;

/**
 * Checks that every class in `src/` outside the public API described in BC_PROMISE.md is marked `@internal`, and that
 * no class of the public API is.
 */
final class InternalClassesTest extends TestCase
{
    private const SOURCE_DIRECTORY = __DIR__ . '/../src';

    private const ROOT_NAMESPACE = 'MSpirkov\\Yii2\\Rector\\';

    /** @var list<string> */
    private const PUBLIC_API_NAMESPACES = [
        'MSpirkov\\Yii2\\Rector\\Rules\\',
    ];

    /** @var list<class-string> */
    private const PUBLIC_API_CLASSES = [Yii2SetList::class];

    /**
     * @dataProvider provideClasses
     *
     * @param class-string $className
     */
    public function testClassIsMarkedInternalUnlessPublicApi(string $className): void
    {
        $isPublicApi = self::isPublicApi($className);
        $docComment = (string) (new ReflectionClass($className))->getDocComment();
        $isInternal = preg_match('/^\s*\*\s*@internal\b/m', $docComment) === 1;

        self::assertSame(
            !$isPublicApi,
            $isInternal,
            $isPublicApi
                ? $className . ' is part of the public API described in BC_PROMISE.md, so it must not be marked @internal.'
                : $className . ' is not part of the public API described in BC_PROMISE.md, so it must be marked @internal.'
        );
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function provideClasses(): array
    {
        $sourceDirectory = realpath(self::SOURCE_DIRECTORY);
        if ($sourceDirectory === false) {
            throw new RuntimeException('Failed to resolve "' . self::SOURCE_DIRECTORY . '".');
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourceDirectory, FilesystemIterator::SKIP_DOTS)
        );

        $classes = [];
        foreach ($files as $file) {
            if (!$file instanceof SplFileInfo || $file->getExtension() !== 'php') {
                continue;
            }

            // PSR-4: the path under `src/` is the class name under the root namespace
            $subDirectory = ltrim(str_replace($sourceDirectory, '', $file->getPath()), \DIRECTORY_SEPARATOR);
            $relativePath = ($subDirectory === '' ? '' : $subDirectory . \DIRECTORY_SEPARATOR) . $file->getBasename('.php');
            $className = self::ROOT_NAMESPACE . str_replace(\DIRECTORY_SEPARATOR, '\\', $relativePath);

            if (!class_exists($className)) {
                throw new RuntimeException('Failed to load the class "' . $className . '" declared in "' . $file->getPathname() . '".');
            }

            $classes[$relativePath] = [$className];
        }

        ksort($classes);

        return $classes;
    }

    private static function isPublicApi(string $className): bool
    {
        foreach (self::PUBLIC_API_NAMESPACES as $namespace) {
            if (strncmp($className, $namespace, \strlen($namespace)) === 0) {
                return true;
            }
        }

        return \in_array($className, self::PUBLIC_API_CLASSES, true);
    }
}
