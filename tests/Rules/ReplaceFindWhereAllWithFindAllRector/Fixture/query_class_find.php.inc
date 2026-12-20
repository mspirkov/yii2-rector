<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\QueryClassOrder;

class SomeService
{
    /**
     * @return QueryClassOrder[]
     */
    public function run(): array
    {
        return QueryClassOrder::find()->where(['status' => 1])->all();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\QueryClassOrder;

class SomeService
{
    /**
     * @return QueryClassOrder[]
     */
    public function run(): array
    {
        return QueryClassOrder::findAll(['status' => 1]);
    }
}
