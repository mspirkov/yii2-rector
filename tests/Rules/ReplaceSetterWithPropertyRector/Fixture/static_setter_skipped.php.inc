<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\StaticSetterExample;

class SomeService
{
    public function run(StaticSetterExample $example): void
    {
        $example->setProp('value');
    }
}
