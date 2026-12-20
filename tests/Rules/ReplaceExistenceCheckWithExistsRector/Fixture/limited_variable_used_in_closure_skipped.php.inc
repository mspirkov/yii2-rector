<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\Query;

class SomeService
{
    public function createFirstPageCheck(Query $query): callable
    {
        $query->limit(10);

        return function () use ($query): bool {
            return $query->count() > 0;
        };
    }
}
