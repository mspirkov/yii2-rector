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
        // ActiveRecord::filterCondition() throws for a key that isn't a column name of the table
        return Order::find()->where(['LOWER(email)' => 'john@example.com'])->all();
    }
}
