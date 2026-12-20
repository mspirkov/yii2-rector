<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveRecord;

class InitConditionOrder extends ActiveRecord
{
    /**
     * @return InitConditionQuery
     */
    public static function find()
    {
        return new InitConditionQuery(get_called_class());
    }
}
