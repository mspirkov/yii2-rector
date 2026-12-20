<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveRecord;

class TraitFindCustomer extends ActiveRecord
{
    use FindWithQueryTrait;
}
