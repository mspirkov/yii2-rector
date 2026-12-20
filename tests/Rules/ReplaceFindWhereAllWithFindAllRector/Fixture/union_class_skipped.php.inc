<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\MongodbOrder;
use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\Order;

class SomeService
{
    /**
     * @param Order|MongodbOrder $model
     * @return Order[]|MongodbOrder[]
     */
    public function run($model): array
    {
        // Either class's find() can run here, so there isn't a single one to check
        return $model::find()->where(['status' => 1])->all();
    }
}
