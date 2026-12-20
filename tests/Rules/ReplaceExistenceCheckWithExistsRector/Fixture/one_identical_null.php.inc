<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\ActiveQuery;

class SomeService
{
    public function hasNoRows(ActiveQuery $query): bool
    {
        return $query->one() === null;
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\ActiveQuery;

class SomeService
{
    public function hasNoRows(ActiveQuery $query): bool
    {
        return !$query->exists();
    }
}
