<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\Query;

class SomeService
{
    public function hasPage(int $page): bool
    {
        return (new Query())->from('item')->limit(10)->offset($page * 10)->count() > 0;
    }
}
