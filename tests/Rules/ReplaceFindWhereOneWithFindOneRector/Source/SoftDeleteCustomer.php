<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

class SoftDeleteCustomer extends ActiveRecord
{
    /**
     * @return ActiveQuery
     */
    public static function find()
    {
        return parent::find()->andWhere(['deleted' => false]);
    }
}
