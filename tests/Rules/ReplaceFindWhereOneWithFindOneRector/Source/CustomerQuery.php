<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveQuery;

class CustomerQuery extends ActiveQuery
{
    public function active(): self
    {
        return $this->andWhere(['status' => 1]);
    }
}
