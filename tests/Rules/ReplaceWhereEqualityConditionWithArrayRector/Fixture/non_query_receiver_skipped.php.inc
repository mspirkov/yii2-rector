<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceWhereEqualityConditionWithArrayRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceWhereEqualityConditionWithArrayRector\Source\UserRepository;

function run(UserRepository $repository, int $value)
{
    return $repository->where("column = $value");
}
