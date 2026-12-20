<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\ConstructorConditionOrder;

class SomeService
{
    /**
     * @return ConstructorConditionOrder[]
     */
    public function run(): array
    {
        // The query sets a condition in its constructor, which where() replaces but findAll() keeps
        return ConstructorConditionOrder::find()->where(['status' => 1])->all();
    }
}
