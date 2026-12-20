<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\Query;

class SomeService
{
    public function hasActive(Query $query): bool
    {
        $query->andWhere(['active' => 1]);
        $preview = (new Query())->from('item')->limit(10)->all();

        return $query->count() > 0;
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use yii\db\Query;

class SomeService
{
    public function hasActive(Query $query): bool
    {
        $query->andWhere(['active' => 1]);
        $preview = (new Query())->from('item')->limit(10)->all();

        return $query->exists();
    }
}
