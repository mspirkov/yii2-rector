<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\ActiveRecordSetterExample;

class SomeService
{
    public function run(ActiveRecordSetterExample $example): void
    {
        $example->setTitle('value');
    }
}
