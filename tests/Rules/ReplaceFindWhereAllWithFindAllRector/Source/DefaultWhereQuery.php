<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveQuery;

class DefaultWhereQuery extends ActiveQuery
{
    public $where = ['deleted' => false];
}
