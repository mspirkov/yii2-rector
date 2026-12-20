<?php

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Fixture;

use Yii;
use yii\web\Controller;
use yii\web\Response;

class SiteController extends Controller
{
    public function init()
    {
        $this->enableCsrfValidation = !Yii::$app->request->isAjax;

        parent::init();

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
        $this->enableCsrfValidation = !Yii::$app->request->isAjax;

        parent::init();

        $this->response->format = Response::FORMAT_JSON;
    }
}
