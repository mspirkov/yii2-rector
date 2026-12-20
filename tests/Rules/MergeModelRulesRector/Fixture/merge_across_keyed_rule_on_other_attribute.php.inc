<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\MergeModelRulesRector\Fixture;

use yii\base\Model;

class ArticleForm extends Model
{
    public function rules(): array
    {
        return [
            [['title'], 'required'],
            'statusDefault' => [['status'], 'default', 'value' => 1],
            [['name'], 'required'],
        ];
    }
}
-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\MergeModelRulesRector\Fixture;

use yii\base\Model;

class ArticleForm extends Model
{
    public function rules(): array
    {
        return [
            [['title', 'name'], 'required'],
            'statusDefault' => [['status'], 'default', 'value' => 1],
        ];
    }
}
