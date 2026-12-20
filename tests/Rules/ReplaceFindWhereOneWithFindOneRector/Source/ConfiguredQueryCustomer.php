<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveRecord;

class ConfiguredQueryCustomer extends ActiveRecord
{
    /**
     * @return CustomerQuery
     */
    public static function find()
    {
        return new CustomerQuery(get_called_class(), ['where' => ['deleted' => false]]);
    }
}
