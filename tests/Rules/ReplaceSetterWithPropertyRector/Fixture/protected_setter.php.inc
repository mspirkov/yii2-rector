<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use yii\base\BaseObject;

/**
 * @property-write string $prop
 */
class ProtectedSetterExample extends BaseObject
{
    private $_prop = '';

    public function run(): void
    {
        $this->setProp('value');
    }

    protected function setProp(string $value): void
    {
        $this->_prop = $value;
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Fixture;

use yii\base\BaseObject;

/**
 * @property-write string $prop
 */
class ProtectedSetterExample extends BaseObject
{
    private $_prop = '';

    public function run(): void
    {
        $this->prop = 'value';
    }

    protected function setProp(string $value): void
    {
        $this->_prop = $value;
    }
}
