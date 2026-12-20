<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source;

use yii\base\Component;

/**
 * @property-read string $prop
 */
class ComponentPropertyTagExample extends Component
{
    private $_prop = '';

    public function getProp(): string
    {
        return $this->_prop;
    }
}
