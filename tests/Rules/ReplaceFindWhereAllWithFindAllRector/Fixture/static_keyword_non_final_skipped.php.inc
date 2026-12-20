<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Fixture;

use yii\db\ActiveRecord;

class Order extends ActiveRecord
{
    /**
     * @return static[]
     */
    public static function findActive(): array
    {
        // A subclass can override find() to add a condition, which where() replaces but static::findAll() keeps
        return static::find()->where(['status' => 1])->all();
    }
}
