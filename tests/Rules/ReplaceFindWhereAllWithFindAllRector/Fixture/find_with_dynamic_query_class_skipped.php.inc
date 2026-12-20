<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\DynamicQueryOrder;

class SomeService
{
    /**
     * @return DynamicQueryOrder[]
     */
    public function run(): array
    {
        // find() creates a query of a class known only at runtime
        return DynamicQueryOrder::find()->where(['status' => 1])->all();
    }
}
