<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceSetterWithPropertyRector\Source;

use yii\db\ActiveRecord;

/**
 * @property string $title
 */
class ActiveRecordSetterExample extends ActiveRecord
{
    public function setTitle(string $value): void
    {
        $this->setAttribute('title', trim($value));
    }
}
