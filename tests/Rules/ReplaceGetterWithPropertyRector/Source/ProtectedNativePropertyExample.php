<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source;

use yii\base\BaseObject;

/**
 * @property-read string $name
 */
class ProtectedNativePropertyExample extends BaseObject
{
    protected string $name = '';

    public function getName(): string
    {
        return 'decorated-' . $this->name;
    }
}
