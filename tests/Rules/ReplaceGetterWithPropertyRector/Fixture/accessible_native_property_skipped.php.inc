<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use yii\base\BaseObject;

/**
 * @property-read string $name
 */
class AccessibleNativePropertyExample extends BaseObject
{
    protected string $name = '';

    public function getName(): string
    {
        return 'decorated-' . $this->name;
    }

    public function run(): string
    {
        return $this->getName();
    }
}
