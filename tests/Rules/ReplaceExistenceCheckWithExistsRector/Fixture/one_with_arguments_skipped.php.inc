<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\Connection;
use yii\db\ActiveQuery;

class SomeService
{
    public function hasRows(ActiveQuery $query, Connection $db): bool
    {
        return $query->one($db) !== null;
    }
}
