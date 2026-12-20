<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\ConfiguredQueryCustomer;

class SomeService
{
    public function run(): ?ConfiguredQueryCustomer
    {
        // find() passes a configuration to the query, which can set a condition
        return ConfiguredQueryCustomer::find()->where(['status' => 1])->one();
    }
}
