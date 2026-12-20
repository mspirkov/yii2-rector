<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

use yii\db\ActiveQuery;

class ConstructorConditionQuery extends ActiveQuery
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(string $modelClass, array $config = [])
    {
        $config['where'] = ['deleted' => false];

        parent::__construct($modelClass, $config);
    }
}
