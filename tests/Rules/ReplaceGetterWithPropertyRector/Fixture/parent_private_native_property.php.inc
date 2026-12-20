<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\PrivateNativePropertyParentExample;

class PrivateNativePropertyChildExample extends PrivateNativePropertyParentExample
{
    public function run(): string
    {
        return $this->getName();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source\PrivateNativePropertyParentExample;

class PrivateNativePropertyChildExample extends PrivateNativePropertyParentExample
{
    public function run(): string
    {
        return $this->name;
    }
}
