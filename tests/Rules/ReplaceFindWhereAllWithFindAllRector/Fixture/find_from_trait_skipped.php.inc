<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\TraitFindOrder;

class SomeService
{
    /**
     * @return TraitFindOrder[]
     */
    public function run(): array
    {
        // find() comes from a trait, whose body isn't checked
        return TraitFindOrder::find()->where(['status' => 1])->all();
    }
}
