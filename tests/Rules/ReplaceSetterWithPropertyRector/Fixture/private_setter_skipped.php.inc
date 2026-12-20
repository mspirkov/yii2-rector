<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use yii\base\BaseObject;

/**
 * @property-write string $prop
 */
class PrivateSetterExample extends BaseObject
{
    private $_prop = '';

    public function run(): void
    {
        $this->setProp('value');
    }

    private function setProp(string $value): void
    {
        $this->_prop = $value;
    }
}
