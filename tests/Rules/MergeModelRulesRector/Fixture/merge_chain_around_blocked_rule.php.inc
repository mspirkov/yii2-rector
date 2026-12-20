<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\MergeModelRulesRector\Fixture;

use yii\base\Model;

class ArticleForm extends Model
{
    public function rules(): array
    {
        return [
            [['title'], 'required'],
            [['code'], 'trim'],
            [['status'], 'default', 'value' => 1],
            [['status'], 'required'],
            [['code'], 'required'],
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
            [['code'], 'trim'],
            [['status'], 'default', 'value' => 1],
            [['status', 'code'], 'required'],
        ];
    }
}
