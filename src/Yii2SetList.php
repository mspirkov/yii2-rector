<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector;

/**
 * The rule sets of this package, as paths to their config files for `RectorConfig::withSets()`.
 */
final class Yii2SetList
{
    /**
     * Rules that replace deprecated Yii2 APIs with their current equivalents.
     */
    public const DEPRECATION = __DIR__ . '/../config/sets/deprecation.php';

    /**
     * Rules that remove redundant code and simplify framework-specific patterns.
     */
    public const CODE_QUALITY = __DIR__ . '/../config/sets/code-quality.php';

    /**
     * Rules that add, correct and remove `@property` tags.
     */
    public const PHPDOC = __DIR__ . '/../config/sets/phpdoc.php';
}
