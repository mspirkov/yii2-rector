<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\ProtectedNativeSetterPropertyExample;

class SomeService
{
    public function run(ProtectedNativeSetterPropertyExample $example): void
    {
        $example->setName('value');
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\ProtectedNativeSetterPropertyExample;

class SomeService
{
    public function run(ProtectedNativeSetterPropertyExample $example): void
    {
        $example->name = 'value';
    }
}
