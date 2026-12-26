<?php

namespace App\Http\Resources\Api;

use App\Models\Space\DataEntry;
use App\Services\Space\ShapeValue;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin DataEntry
 *
 * @resourceProperty id format=uuid Unique identifier of the data entry.
 * @resourceProperty key Stable key of the data entry within the data source.
 * @resourceProperty value Resolved value of the entry. When the optional `dimension` query parameter is used, this returns the dimension-specific value if available, otherwise the base value. For data sources with a shape, the value is a structured object of the shape's fields.
 * @resourceProperty updated_at format=date-time Last update timestamp in ISO 8601 format.
 */
class DataEntryResource extends JsonResource
{
    public function toArray($request): array
    {
        // A plain key: data_get would read `a.b` as a path and `*` as every dimension.
        $dimension = $request->get('dimension');
        $dimension = is_string($dimension) && $dimension !== '' ? $dimension : null;

        return [
            'id' => $this->getRouteKey(),
            'key' => $this->key,
            'value' => $dimension
                ? ShapeValue::resolveDimension(
                    $this->value,
                    is_array($this->dimensions) ? ($this->dimensions[$dimension] ?? null) : null,
                    $this->dataSource?->shape
                )
                : ShapeValue::decode($this->value, $this->dataSource?->shape),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
