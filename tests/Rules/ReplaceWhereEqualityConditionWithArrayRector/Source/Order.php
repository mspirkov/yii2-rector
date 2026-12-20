<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceWhereEqualityConditionWithArrayRector\Source;

use yii\db\ActiveRecord;

/**
 * @property int $customer_id
 */
class Order extends ActiveRecord {}
