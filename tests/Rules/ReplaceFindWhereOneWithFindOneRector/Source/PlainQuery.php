<?php

declare(strict_types=1);

namespace MSpirkov\Yii2\Rector\Tests\Rules\ReplaceFindWhereOneWithFindOneRector\Source;

class PlainQuery
{
    /**
     * @var array<string, mixed>
     */
    private array $condition = [];

    public function __construct(string $modelClass) {}

    /**
     * @param array<string, mixed> $condition
     */
    public function where(array $condition): self
    {
        $this->condition = $condition;

        return $this;
    }
}
