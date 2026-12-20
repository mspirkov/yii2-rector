<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\ProtectedNativeSetterPropertyExample;

trait SomeTrait
{
    public function run(ProtectedNativeSetterPropertyExample $example): void
    {
        $example->setName('value');
    }
}
