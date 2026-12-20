<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use yii\base\BaseObject;

/**
 * @property-read string $prop
 */
class ProtectedGetterExample extends BaseObject
{
    public function run(): string
    {
        return $this->getProp();
    }

    protected function getProp(): string
    {
        return 'value';
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Fixture;

use yii\base\BaseObject;

/**
 * @property-read string $prop
 */
class ProtectedGetterExample extends BaseObject
{
    public function run(): string
    {
        return $this->prop;
    }

    protected function getProp(): string
    {
        return 'value';
    }
}
