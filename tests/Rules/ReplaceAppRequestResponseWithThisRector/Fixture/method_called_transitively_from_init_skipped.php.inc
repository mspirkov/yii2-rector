<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use yii\web\Controller;

class SiteController extends Controller
{
    public function init()
    {
        self::setUp();

        parent::init();
    }

    protected function setUp(): void
    {
        static::disableCsrfValidationForAjax();
    }

    protected function disableCsrfValidationForAjax(): void
    {
        $this->enableCsrfValidation = !Yii::$app->request->isAjax;
    }
}
