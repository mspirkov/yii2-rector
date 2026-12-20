<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveRecord;

class ConfiguredQueryOrder extends ActiveRecord
{
    /**
     * @return OrderQuery
     */
    public static function find()
    {
        return new OrderQuery(get_called_class(), ['where' => ['deleted' => false]]);
    }
}
