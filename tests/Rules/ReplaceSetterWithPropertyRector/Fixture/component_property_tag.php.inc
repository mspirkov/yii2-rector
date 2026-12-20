<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\ComponentSetterPropertyTagExample;

class SomeService
{
    public function run(ComponentSetterPropertyTagExample $example): void
    {
        $example->setProp('value');
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\ComponentSetterPropertyTagExample;

class SomeService
{
    public function run(ComponentSetterPropertyTagExample $example): void
    {
        $example->prop = 'value';
    }
}
