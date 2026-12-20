<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class DynamicQueryOrder extends ActiveRecord
{
    /**
     * @var class-string<ActiveQuery>
     */
    protected static $queryClass = OrderQuery::class;

    /**
     * @return ActiveQuery
     */
    public static function find()
    {
        return new static::$queryClass(get_called_class());
    }
}
