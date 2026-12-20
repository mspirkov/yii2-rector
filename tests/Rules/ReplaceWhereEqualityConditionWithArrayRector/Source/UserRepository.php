<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceWhereEqualityConditionWithArrayRector\Source;

class UserRepository
{
    public function where(string $condition): self
    {
        return $this;
    }
}
