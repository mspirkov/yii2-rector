<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Source\Category;

class SomeService
{
    public function describeChildren(Category $category): array
    {
        return [
            'preview' => $category->getChildren()->limit(5)->all(),
            'hasChildren' => $category->getChildren()->count() > 0,
        ];
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Fixture;

use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceExistenceCheckWithExistsRector\Source\Category;

class SomeService
{
    public function describeChildren(Category $category): array
    {
        return [
            'preview' => $category->getChildren()->limit(5)->all(),
            'hasChildren' => $category->getChildren()->exists(),
        ];
    }
}
