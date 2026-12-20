<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\ConfiguredQueryOrder;

class SomeService
{
    /**
     * @return ConfiguredQueryOrder[]
     */
    public function run(): array
    {
        // find() passes a configuration to the query, which can set a condition
        return ConfiguredQueryOrder::find()->where(['status' => 1])->all();
    }
}
