<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceAppRequestResponseWithThisRector\Source;

use yii\web\Controller;

class BaseController extends Controller
{
    protected function setUp(): void
    {
        $this->setUpCsrfValidation();
    }

    public function init()
    {
        $this->setUp();

        parent::init();
    }

    protected function setUpCsrfValidation(): void {}
}
