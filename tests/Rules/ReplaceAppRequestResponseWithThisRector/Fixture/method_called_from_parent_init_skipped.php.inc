<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Source\BaseController;

class SiteController extends BaseController
{
    protected function setUpCsrfValidation(): void
    {
        $this->enableCsrfValidation = !Yii::$app->request->isAjax;
    }
}
