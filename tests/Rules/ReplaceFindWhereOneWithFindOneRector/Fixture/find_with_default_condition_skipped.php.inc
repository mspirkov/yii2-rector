<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\SoftDeleteCustomer;

class SomeService
{
    public function run(): ?SoftDeleteCustomer
    {
        // find() adds a condition, which where() replaces but findOne() keeps
        return SoftDeleteCustomer::find()->where(['status' => 1])->one();
    }
}
