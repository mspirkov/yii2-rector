<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\MongodbCustomer;

class SomeService
{
    public function run(): ?MongodbCustomer
    {
        // The MongoDB ActiveRecord doesn't check the keys against a schema, so a nested field can be a key
        return MongodbCustomer::find()->where(['address.city' => 'Paris'])->one();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source\MongodbCustomer;

class SomeService
{
    public function run(): ?MongodbCustomer
    {
        // The MongoDB ActiveRecord doesn't check the keys against a schema, so a nested field can be a key
        return MongodbCustomer::findOne(['address.city' => 'Paris']);
    }
}
