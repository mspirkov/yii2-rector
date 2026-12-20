<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\Customer;

class SomeService
{
    public function run(): ?Customer
    {
        // ActiveRecord::filterCondition() throws unless the prefix is the table name or an alias of it
        return Customer::find()->where(['customer.status' => 1])->one();
    }
}
