<?php

declare(strict_types=1);

namespace Elegantly\Pappers\Integrations\Concerns;

use BackedEnum;
use DateTimeInterface;

trait FormatsParameters
{
    /**
     * The API expects lists as comma-separated values.
     *
     * @param  string|array<array-key, string|BackedEnum>  $values
     */
    protected function list(string|array $values): string
    {
        if (is_string($values)) {
            return $values;
        }

        return implode(',', array_map(
            fn (string|BackedEnum $value) => $value instanceof BackedEnum ? (string) $value->value : $value,
            $values
        ));
    }

    protected function date(string|DateTimeInterface|null $date): ?string
    {
        return $date instanceof DateTimeInterface ? $date->format('Y-m-d') : $date;
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function withoutBlankValues(array $query): array
    {
        return array_filter($query, fn ($value) => filled($value));
    }
}
