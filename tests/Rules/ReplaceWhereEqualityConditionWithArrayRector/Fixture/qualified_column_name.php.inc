<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceWhereEqualityConditionWithArrayRector\Fixture;

use yii\db\Query;

function run(Query $query, int $value)
{
    return $query->where("table.column = $value");
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceWhereEqualityConditionWithArrayRector\Fixture;

use yii\db\Query;

function run(Query $query, int $value)
{
    return $query->where(['table.column' => $value]);
}
