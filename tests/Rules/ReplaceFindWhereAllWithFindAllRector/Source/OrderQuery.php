<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveQuery;

class OrderQuery extends ActiveQuery
{
    public function active(): self
    {
        return $this->andWhere(['status' => 1]);
    }
}
