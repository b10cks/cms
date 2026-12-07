<?php

namespace App\Http\Filters\Api\Concerns;

/**
 * Limits for the public delivery filters, where anyone with a read token picks
 * the query: sorting stays on the model's own columns, lists are capped, and
 * `like` operators match their value as text.
 */
trait BoundsDeliveryFilters
{
    /** How many values one `in:` list or `?field[]=` array may hold. */
    public const int MAX_LIST_VALUES = 200;

    /**
     * A dotted sort like `comments.created_at` makes the package join that
     * relation, so only a column of the model itself is accepted.
     */
    protected function translateSortString(string $sortString): string
    {
        return str_contains($sortString, '.') ? '' : $sortString;
    }

    protected function parseArrayValue(string $value): array
    {
        $values = parent::parseArrayValue($value);
        $this->abortOnLongList($values);

        return $values;
    }

    public function applyDynamicFilter(string $column, $value, ?callable $valueTransformer = null): void
    {
        if (\is_array($value)) {
            $this->abortOnLongList($value);
        }

        parent::applyDynamicFilter($column, $value, $valueTransformer);
    }

    protected function applyOperator(string $column, string $operator, $value, ?callable $valueTransformer = null, $query = null): void
    {
        if (\in_array($operator, ['like', '!like', '^like', 'like$'], true) && \is_string($value)) {
            $value = $this->escapeLike($value);
        }

        parent::applyOperator($column, $operator, $value, $valueTransformer, $query);
    }

    /** `%`, `_` and `\` match themselves instead of acting as wildcards. */
    protected function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }

    /** @param  array<mixed>  $values */
    private function abortOnLongList(array $values): void
    {
        abort_if(\count($values) > self::MAX_LIST_VALUES, 400, 'A filter list takes at most '.self::MAX_LIST_VALUES.' values.');
    }
}
