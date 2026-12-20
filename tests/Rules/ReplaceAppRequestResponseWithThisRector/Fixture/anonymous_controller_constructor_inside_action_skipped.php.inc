<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use yii\web\Controller;

class SiteController extends Controller
{
    public function actionIndex()
    {
        return new class ('nested', $this->module) extends Controller {
            public function __construct($id, $module)
            {
                $this->enableCsrfValidation = !Yii::$app->request->isAjax;

                parent::__construct($id, $module);
            }
        };
    }
}
