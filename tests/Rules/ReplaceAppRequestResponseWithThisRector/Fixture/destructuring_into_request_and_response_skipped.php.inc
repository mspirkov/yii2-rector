<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use yii\web\Controller;
use yii\web\Request;
use yii\web\Response;

class SiteController extends Controller
{
    public function actionIndex()
    {
        [Yii::$app->request, Yii::$app->response] = [new Request(), new Response()];
    }
}
