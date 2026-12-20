<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class SoftDeleteOrder extends ActiveRecord
{
    /**
     * @return ActiveQuery
     */
    public static function find()
    {
        return parent::find()->andWhere(['deleted' => false]);
    }
}
