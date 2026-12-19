<?php

declare(strict_types=1);

use ShipMonk\ComposerDependencyAnalyser\Config\Configuration;

return (new Configuration())
    // Not autoloaded, so not detected from composer.json.
    ->addPathToScan(__DIR__ . '/config', false);
