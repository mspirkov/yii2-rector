<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source;

use yii\base\BaseObject;

/**
 * @property-write string $name
 */
class PrivateNativeSetterPropertyParentExample extends BaseObject
{
    private string $name = '';

    public function setName(string $value): void
    {
        $this->name = trim($value);
    }
}
