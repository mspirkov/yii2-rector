<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Fixture;

use yii\db\ActiveRecord;

class Customer extends ActiveRecord
{
    public static function findActive(): ?self
    {
        // A subclass can override find() to add a condition, which where() replaces but self::findOne() keeps
        return self::find()->where(['status' => 1])->one();
    }
}
