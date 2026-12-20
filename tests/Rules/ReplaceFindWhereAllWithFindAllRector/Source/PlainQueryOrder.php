<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveRecord;

class PlainQueryOrder extends ActiveRecord
{
    /**
     * @return PlainQuery
     */
    public static function find()
    {
        return new PlainQuery(get_called_class());
    }
}
