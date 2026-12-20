<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\ActiveQuery;

class SomeService
{
    public function isDefault(ActiveQuery $query, array $default): bool
    {
        return $query->one() !== $default;
    }
}
