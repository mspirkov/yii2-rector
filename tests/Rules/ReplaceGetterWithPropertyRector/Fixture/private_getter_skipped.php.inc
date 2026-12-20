<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use yii\base\BaseObject;

/**
 * @property-read string $prop
 */
class PrivateGetterExample extends BaseObject
{
    public function run(): string
    {
        return $this->getProp();
    }

    private function getProp(): string
    {
        return 'value';
    }
}
