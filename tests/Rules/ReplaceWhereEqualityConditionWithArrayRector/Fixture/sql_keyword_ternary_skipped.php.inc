<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceWhereEqualityConditionWithArrayRector\Fixture;

use yii\db\Query;

function run(Query $query, bool $isActive)
{
    return $query->where('is_active = ' . ($isActive ? 'TRUE' : 'FALSE'));
}
