<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\Query;

class SomeService
{
    public function hasFirstPage(Query $query): bool
    {
        $query->limit(10);

        return $query->count() > 0;
    }
}
