<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveRecord;

class DefaultWhereCustomer extends ActiveRecord
{
    /**
     * @return DefaultWhereQuery
     */
    public static function find()
    {
        return new DefaultWhereQuery(get_called_class());
    }
}
