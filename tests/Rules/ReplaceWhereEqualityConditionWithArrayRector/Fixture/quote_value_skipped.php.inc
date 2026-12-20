<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceWhereEqualityConditionWithArrayRector\Fixture;

use Yii;
use yii\db\Query;

function run(Query $query, string $email)
{
    return $query->where('email = ' . Yii::$app->db->quoteValue($email));
}
