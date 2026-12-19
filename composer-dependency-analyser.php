<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;
use ShipMonk\ComposerDependencyAnalyser\Config\ErrorType;

// Rector runs the rules on the `nikic/php-parser` and `phpstan/phpdoc-parser` bundled in `rector/rector`,
// declared before the project's autoloader, so they are declared the same way here and attributed to `rector/rector`.
require_once __DIR__ . '/vendor/rector/rector/preload.php';

return (new Configuration())
    // Not autoloaded, so not detected from composer.json.
    ->addPathToScan(__DIR__ . '/config', false)

    // Except for `nikic/php-parser`: the analyser finds the top-level copy first, which `phpunit/php-code-coverage` installs.
    ->ignoreErrorsOnPackage('nikic/php-parser', [ErrorType::SHADOW_DEPENDENCY]);
