<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Source;

use yii\db\ActiveQuery;
use yii\db\ActiveRecord;

final class Category extends ActiveRecord
{
    public function getChildren(): ActiveQuery
    {
        return $this->hasMany(self::class, ['parent_id' => 'id']);
    }
}
