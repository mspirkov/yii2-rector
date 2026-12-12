<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\FluentSetterExample;

class SomeService
{
    public function run(FluentSetterExample $example): FluentSetterExample
    {
        $result = $example->setProp('value');

        return $result;
    }
}
