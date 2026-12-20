<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\TraitFindCustomer;

class SomeService
{
    public function run(): ?TraitFindCustomer
    {
        // find() comes from a trait, whose body isn't checked
        return TraitFindCustomer::find()->where(['status' => 1])->one();
    }
}
