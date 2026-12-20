<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\ComponentPropertyTagExample;

class SomeService
{
    public function run(ComponentPropertyTagExample $example): string
    {
        return $example->getProp();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\ComponentPropertyTagExample;

class SomeService
{
    public function run(ComponentPropertyTagExample $example): string
    {
        return $example->prop;
    }
}
