<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use yii\db\ActiveRecord;

final class Customer extends ActiveRecord
{
    public static function findActive(): ?self
    {
        return static::find()->where(['status' => 1])->one();
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use yii\db\ActiveRecord;

final class Customer extends ActiveRecord
{
    public static function findActive(): ?self
    {
        return static::findOne(['status' => 1]);
    }
}

