<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class DynamicQueryCustomer extends ActiveRecord
{
    /**
     * @var class-string<ActiveQuery>
     */
    protected static $queryClass = CustomerQuery::class;

    /**
     * @return ActiveQuery
     */
    public static function find()
    {
        return new static::$queryClass(get_called_class());
    }
}
