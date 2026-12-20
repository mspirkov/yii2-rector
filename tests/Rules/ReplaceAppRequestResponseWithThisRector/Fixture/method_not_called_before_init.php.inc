<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use yii\web\Controller;
use yii\web\Response;

class SiteController extends Controller
{
    public function init()
    {
        $this->disableCsrfValidationForAjax();
        Yii::$app->getUrlManager()->addRules(['site' => 'site/index']);

        parent::init();
    }

    public function actionIndex()
    {
        $this->formatAsJson();

        return ['ok' => true];
    }

    private function disableCsrfValidationForAjax(): void
    {
        $this->enableCsrfValidation = !Yii::$app->request->isAjax;
    }

    private function formatAsJson(): void
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
    }
}

-----
<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use yii\web\Controller;
use yii\web\Response;

class SiteController extends Controller
{
    public function init()
    {
        $this->disableCsrfValidationForAjax();
        Yii::$app->getUrlManager()->addRules(['site' => 'site/index']);

        parent::init();
    }

    public function actionIndex()
    {
        $this->formatAsJson();

        return ['ok' => true];
    }

    private function disableCsrfValidationForAjax(): void
    {
        $this->enableCsrfValidation = !Yii::$app->request->isAjax;
    }

    private function formatAsJson(): void
    {
        $this->response->format = Response::FORMAT_JSON;
    }
}
