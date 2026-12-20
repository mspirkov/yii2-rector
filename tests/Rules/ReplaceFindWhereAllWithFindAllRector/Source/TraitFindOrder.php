<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereAllWithFindAllRector\Source;

use yii\db\ActiveRecord;

class TraitFindOrder extends ActiveRecord
{
    use FindWithQueryTrait;
}
