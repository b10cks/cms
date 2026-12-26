<?php

namespace App\Http\Filters\Api;

use App\Http\Filters\Api\Concerns\BoundsDeliveryFilters;
use CodersCantina\Filter\AdvancedFilter;

class RedirectFilter extends AdvancedFilter
{
    use BoundsDeliveryFilters;

    protected array $sortableColumns = ['source', 'target', 'status_code'];

    public function source($value): void
    {
        $this->applyDynamicFilter('source', $value);
    }

    public function target($value): void
    {
        $this->applyDynamicFilter('target', $value);
    }

    public function status_code($value): void
    {
        $this->applyDynamicFilter('status_code', $value);
    }

    public function q($value): void
    {
        if (! is_string($value)) {
            $this->builder->whereRaw('1 = 0');

            return;
        }

        $like = '%'.$this->escapeLike($value).'%';
        $this->builder->where(function ($query) use ($like) {
            $this->whereLike($query, 'source', $like);
            $this->whereLike($query, 'target', $like, 'LIKE', 'or');
        });
    }
}
