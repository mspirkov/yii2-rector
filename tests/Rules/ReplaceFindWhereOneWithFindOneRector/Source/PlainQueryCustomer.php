<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveRecord;

class PlainQueryCustomer extends ActiveRecord
{
    /**
     * @return PlainQuery
     */
    public static function find()
    {
        return new PlainQuery(get_called_class());
    }
}
