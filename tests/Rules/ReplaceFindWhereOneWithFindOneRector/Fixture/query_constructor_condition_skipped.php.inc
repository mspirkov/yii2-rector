<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\ConstructorConditionCustomer;

class SomeService
{
    public function run(): ?ConstructorConditionCustomer
    {
        // The query sets a condition in its constructor, which where() replaces but findOne() keeps
        return ConstructorConditionCustomer::find()->where(['status' => 1])->one();
    }
}
