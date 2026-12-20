<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\InitConditionOrder;

class SomeService
{
    /**
     * @return InitConditionOrder[]
     */
    public function run(): array
    {
        // The query adds a condition in init(), which where() replaces but findAll() keeps
        return InitConditionOrder::find()->where(['status' => 1])->all();
    }
}
