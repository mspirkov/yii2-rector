<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\MergeModelRulesRector\Fixture;

use yii\base\Model;

class ArticleForm extends Model
{
    private const STATUS = 'status';

    public function rules(): array
    {
        return [
            [['title'], 'required'],
            [[self::STATUS], 'default', 'value' => 1],
            [['name'], 'required'],
        ];
    }
}
