<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveRecord;

class ConstructorConditionOrder extends ActiveRecord
{
    /**
     * @return ConstructorConditionQuery
     */
    public static function find()
    {
        return new ConstructorConditionQuery(get_called_class());
    }
}
