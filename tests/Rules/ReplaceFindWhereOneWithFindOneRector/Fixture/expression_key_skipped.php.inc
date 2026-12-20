<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\Customer;

class SomeService
{
    public function run(): ?Customer
    {
        // ActiveRecord::filterCondition() throws for a key that isn't a column name of the table
        return Customer::find()->where(['LOWER(email)' => 'john@example.com'])->one();
    }
}
