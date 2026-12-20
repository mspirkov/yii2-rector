<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\Customer;

class SomeService
{
    public function run(Customer $model): ?Customer
    {
        // $model can be a subclass, whose find() can add a condition that where() replaces but findOne() keeps
        return $model::find()->where(['status' => 1])->one();
    }
}
