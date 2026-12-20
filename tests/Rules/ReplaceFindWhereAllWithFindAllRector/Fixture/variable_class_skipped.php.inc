<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\Order;

class SomeService
{
    /**
     * @return Order[]
     */
    public function run(Order $model): array
    {
        // $model can be a subclass, whose find() can add a condition that where() replaces but findAll() keeps
        return $model::find()->where(['status' => 1])->all();
    }
}
