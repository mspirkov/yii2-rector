<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\PlainQueryCustomer;

class SomeService
{
    public function run(): ?PlainQueryCustomer
    {
        // find() creates a query of a class that isn't an ActiveQuery
        return PlainQueryCustomer::find()->where(['status' => 1])->one();
    }
}
