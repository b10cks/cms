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

    /** Escape character shared across MySQL, MariaDB, PostgreSQL and SQLite. */
    protected const string LIKE_ESCAPE_CHAR = '!';

    protected function applyOperator(string $column, string $operator, $value, ?callable $valueTransformer = null, $query = null): void
    {
        if (\in_array($operator, ['like', '!like', '^like', 'like$'], true)) {
            $target = $query ?? $this->builder;
            $transformed = $valueTransformer ? $valueTransformer($value) : $value;
            $escaped = \is_string($transformed) ? $this->escapeLike($transformed) : (string) $transformed;
            $pattern = match ($operator) {
                '^like' => $escaped.'%',
                'like$' => '%'.$escaped,
                default => '%'.$escaped.'%',
            };
            $sqlOp = $operator === '!like' ? 'NOT LIKE' : 'LIKE';

            $this->whereLike($target, $column, $pattern, $sqlOp);

            return;
        }

        parent::applyOperator($column, $operator, $value, $valueTransformer, $query);
    }

    /**
     * `%`, `_` and `!` match themselves instead of acting as wildcards. Using
     * `!` with an explicit `ESCAPE '!'` clause works identically on SQLite
     * (which has no default LIKE escape) and MySQL/MariaDB.
     */
    protected function escapeLike(string $value): string
    {
        return str_replace(
            [self::LIKE_ESCAPE_CHAR, '%', '_'],
            [self::LIKE_ESCAPE_CHAR.self::LIKE_ESCAPE_CHAR, self::LIKE_ESCAPE_CHAR.'%', self::LIKE_ESCAPE_CHAR.'_'],
            $value,
        );
    }

    protected function whereLike($query, string $column, string $pattern, string $operator = 'LIKE', string $boolean = 'and'): void
    {
        $wrapped = $query->getGrammar()->wrap($column);
        $query->whereRaw("{$wrapped} {$operator} ? ESCAPE '".self::LIKE_ESCAPE_CHAR."'", [$pattern], $boolean);
    }

    /** @param  array<mixed>  $values */
    private function abortOnLongList(array $values): void
    {
        abort_if(\count($values) > self::MAX_LIST_VALUES, 400, 'A filter list takes at most '.self::MAX_LIST_VALUES.' values.');
    }
}
