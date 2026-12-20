<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\SoftDeleteOrder;

class SomeService
{
    /**
     * @return SoftDeleteOrder[]
     */
    public function run(): array
    {
        // find() adds a condition, which where() replaces but findAll() keeps
        return SoftDeleteOrder::find()->where(['status' => 1])->all();
    }
}
