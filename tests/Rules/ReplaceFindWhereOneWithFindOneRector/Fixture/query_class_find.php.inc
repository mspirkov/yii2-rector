<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\QueryClassCustomer;

class SomeService
{
    public function run(): ?QueryClassCustomer
    {
        return QueryClassCustomer::find()->where(['status' => 1])->one();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\QueryClassCustomer;

class SomeService
{
    public function run(): ?QueryClassCustomer
    {
        return QueryClassCustomer::findOne(['status' => 1]);
    }
}
