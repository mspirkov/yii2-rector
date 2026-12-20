<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveRecord;

class ConstructorConditionCustomer extends ActiveRecord
{
    /**
     * @return ConstructorConditionQuery
     */
    public static function find()
    {
        return new ConstructorConditionQuery(get_called_class());
    }
}
