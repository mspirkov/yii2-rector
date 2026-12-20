<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source;

use yii\base\BaseObject;

/**
 * @property-read string $prop
 */
class StaticGetterExample extends BaseObject
{
    public static function getProp(): string
    {
        return 'value';
    }
}
