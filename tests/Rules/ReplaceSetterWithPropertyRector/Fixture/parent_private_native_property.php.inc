<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\PrivateNativeSetterPropertyParentExample;

class PrivateNativePropertyChildExample extends PrivateNativeSetterPropertyParentExample
{
    public function run(): void
    {
        $this->setName('value');
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source\PrivateNativeSetterPropertyParentExample;

class PrivateNativePropertyChildExample extends PrivateNativeSetterPropertyParentExample
{
    public function run(): void
    {
        $this->name = 'value';
    }
}
