<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceGetterWithPropertyRector\Source;

use yii\db\ActiveRecord;

/**
 * @property string $status
 */
class ActiveRecordGetterExample extends ActiveRecord
{
    public function getStatus(): string
    {
        return ucfirst((string) $this->getAttribute('status'));
    }
}
