<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\ActiveQuery;

class SomeService
{
    public function hasRows(ActiveQuery $query): bool
    {
        return null !== $query->one();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\ActiveQuery;

class SomeService
{
    public function hasRows(ActiveQuery $query): bool
    {
        return $query->exists();
    }
}
