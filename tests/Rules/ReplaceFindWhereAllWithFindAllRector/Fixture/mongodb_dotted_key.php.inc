<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\MongodbOrder;

class SomeService
{
    /**
     * @return MongodbOrder[]
     */
    public function run(): array
    {
        // The MongoDB ActiveRecord doesn't check the keys against a schema, so a nested field can be a key
        return MongodbOrder::find()->where(['address.city' => 'Paris'])->all();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source\MongodbOrder;

class SomeService
{
    /**
     * @return MongodbOrder[]
     */
    public function run(): array
    {
        // The MongoDB ActiveRecord doesn't check the keys against a schema, so a nested field can be a key
        return MongodbOrder::findAll(['address.city' => 'Paris']);
    }
}
