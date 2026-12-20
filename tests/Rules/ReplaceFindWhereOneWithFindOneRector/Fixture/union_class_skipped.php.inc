<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\Customer;
use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\MongodbCustomer;

class SomeService
{
    /**
     * @param Customer|MongodbCustomer $model
     * @return Customer|MongodbCustomer|null
     */
    public function run($model)
    {
        // Either class's find() can run here, so there isn't a single one to check
        return $model::find()->where(['status' => 1])->one();
    }
}
