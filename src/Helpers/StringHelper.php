<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Helpers;

/**
 * @internal
 */
final class StringHelper
{
    /**
     * Joins the lines of a PHPDoc description, dropping the `*` that starts each continuation line, and collapses the
     * runs of whitespace into single spaces.
     */
    public static function collapseWhitespace(string $value): string
    {
        $normalized = preg_replace('/\s*\n\s*\*?\s?/', ' ', $value);

        return trim((string) preg_replace('/\s+/', ' ', (string) $normalized));
    }
}
