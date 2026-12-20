<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use yii\web\Controller;

class SiteController extends Controller
{
    public function __construct($id, $module, $config = [])
    {
        $this->disableCsrfValidationForAjax();

        parent::__construct($id, $module, $config);
    }

    private function disableCsrfValidationForAjax(): void
    {
        $this->enableCsrfValidation = !Yii::$app->request->isAjax;
    }
}
