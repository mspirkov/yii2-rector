<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\DefaultWhereCustomer;

class SomeService
{
    public function run(): ?DefaultWhereCustomer
    {
        // The query has a condition as the default value of $where, which where() replaces but findOne() keeps
        return DefaultWhereCustomer::find()->where(['status' => 1])->one();
    }
}
