<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use yii\base\BaseObject;

/**
 * @property-write string $name
 */
class AccessibleNativePropertyExample extends BaseObject
{
    protected string $name = '';

    public function setName(string $value): void
    {
        $this->name = trim($value);
    }

    public function run(): void
    {
        $this->setName('value');
    }
}
