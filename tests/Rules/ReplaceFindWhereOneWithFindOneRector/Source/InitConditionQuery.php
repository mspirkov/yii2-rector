<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveQuery;

class InitConditionQuery extends ActiveQuery
{
    public function init(): void
    {
        parent::init();

        $this->andWhere(['deleted' => false]);
    }
}
