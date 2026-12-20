<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Source\NonQueryObject;

class SomeService
{
    public function hasRows(NonQueryObject $object): bool
    {
        return $object->one() !== null;
    }
}
