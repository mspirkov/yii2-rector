<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\ProtectedNativePropertyExample;

trait SomeTrait
{
    public function run(ProtectedNativePropertyExample $example): string
    {
        return $example->getName();
    }
}
