<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\PlainQueryOrder;

class SomeService
{
    /**
     * @return PlainQueryOrder[]
     */
    public function run(): array
    {
        // find() creates a query of a class that isn't an ActiveQuery
        return PlainQueryOrder::find()->where(['status' => 1])->all();
    }
}
