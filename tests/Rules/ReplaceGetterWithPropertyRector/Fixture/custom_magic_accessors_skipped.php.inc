<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\ActiveRecordGetterExample;

class SomeService
{
    public function run(ActiveRecordGetterExample $example): string
    {
        return $example->getStatus();
    }
}
