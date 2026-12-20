<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Analyzers;

use PhpParser\Node\Param;
use ReflectionParameter;

/**
 * Checks whether a method can be called without arguments or with only the first one, by its parameters in the AST or
 * in the native reflection.
 *
 * @internal
 */
final class ParamAnalyzer
{
    /**
     * @param array<Param> $params
     */
    public function isAllParamsOptional(array $params): bool
    {
        foreach ($params as $param) {
            if ($param->default === null && !$param->variadic) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<Param> $params
     */
    public function isAllParamsOptionalAfterFirst(array $params): bool
    {
        return $this->isAllParamsOptional(array_slice($params, 1));
    }

    /**
     * @param array<ReflectionParameter> $parameters
     */
    public function isAllNativeParamsOptional(array $parameters): bool
    {
        foreach ($parameters as $parameter) {
            if (!$parameter->isDefaultValueAvailable() && !$parameter->isVariadic()) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<ReflectionParameter> $parameters
     */
    public function isAllNativeParamsOptionalAfterFirst(array $parameters): bool
    {
        return $this->isAllNativeParamsOptional(array_slice($parameters, 1));
    }
}
