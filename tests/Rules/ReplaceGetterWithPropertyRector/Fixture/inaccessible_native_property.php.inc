<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\ProtectedNativePropertyExample;

class SomeService
{
    public function run(ProtectedNativePropertyExample $example): string
    {
        return $example->getName();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\ProtectedNativePropertyExample;

class SomeService
{
    public function run(ProtectedNativePropertyExample $example): string
    {
        return $example->name;
    }
}
