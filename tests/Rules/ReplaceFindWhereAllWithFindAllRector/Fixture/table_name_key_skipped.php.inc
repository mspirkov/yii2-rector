<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\Order;

class SomeService
{
    /**
     * @return Order[]
     */
    public function run(): array
    {
        // ActiveRecord::filterCondition() throws unless the prefix is the table name or an alias of it
        return Order::find()->where(['order.status' => 1])->all();
    }
}
