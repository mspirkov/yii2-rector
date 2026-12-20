<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\DefaultWhereOrder;

class SomeService
{
    /**
     * @return DefaultWhereOrder[]
     */
    public function run(): array
    {
        // The query has a condition as the default value of $where, which where() replaces but findAll() keeps
        return DefaultWhereOrder::find()->where(['status' => 1])->all();
    }
}
