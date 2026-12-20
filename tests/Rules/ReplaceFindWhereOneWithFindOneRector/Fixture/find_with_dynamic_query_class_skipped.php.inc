<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\DynamicQueryCustomer;

class SomeService
{
    public function run(): ?DynamicQueryCustomer
    {
        // find() creates a query of a class known only at runtime
        return DynamicQueryCustomer::find()->where(['status' => 1])->one();
    }
}
