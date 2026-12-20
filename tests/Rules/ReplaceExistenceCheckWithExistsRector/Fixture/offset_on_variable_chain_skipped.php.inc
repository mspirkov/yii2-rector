<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\Query;

class SomeService
{
    public function hasActiveAfterFirstPage(Query $query): bool
    {
        $query->andWhere(['deleted' => 0])->offset(10);

        return $query->andWhere(['active' => 1])->count() > 0;
    }
}
