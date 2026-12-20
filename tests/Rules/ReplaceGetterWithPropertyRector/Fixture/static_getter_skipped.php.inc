<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\StaticGetterExample;

class SomeService
{
    public function run(StaticGetterExample $example): string
    {
        return $example->getProp();
    }
}
