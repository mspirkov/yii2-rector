<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use yii\web\Controller;

class SiteController extends Controller
{
    public function init()
    {
        $this->disableCsrfValidationForAjax();

        parent::init();
    }

    private function disableCsrfValidationForAjax(): void
    {
        $this->enableCsrfValidation = !Yii::$app->request->isAjax;
    }
}
