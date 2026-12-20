<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source;

use yii\base\BaseObject;

/**
 * @property-write string $prop
 */
class StaticSetterExample extends BaseObject
{
    private static $_prop = '';

    public static function setProp(string $value): void
    {
        self::$_prop = $value;
    }
}
