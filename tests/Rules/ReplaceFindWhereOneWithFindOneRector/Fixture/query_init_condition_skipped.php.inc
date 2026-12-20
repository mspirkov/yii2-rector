<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\InitConditionCustomer;

class SomeService
{
    public function run(): ?InitConditionCustomer
    {
        // The query adds a condition in init(), which where() replaces but findOne() keeps
        return InitConditionCustomer::find()->where(['status' => 1])->one();
    }
}
