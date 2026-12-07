<?php

namespace Tests\Unit\Http\Filters;

use App\Http\Filters\Api\BlockFilter;
use App\Http\Filters\Api\ContentFilter;
use App\Http\Filters\Api\RedirectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DeliveryFilterBoundsTest extends TestCase
{
    #[Test]
    public function a_dotted_sort_never_joins_a_relation(): void
    {
        foreach ([BlockFilter::class, ContentFilter::class, RedirectFilter::class] as $filter) {
            $query = (new $filter(['sort' => 'comments.created_at,-versions.created_at']))->apply($this->contents());

            $this->assertStringNotContainsStringIgnoringCase('join', $query->toSql(), $filter);
            $this->assertSame([], $query->getQuery()->orders ?? [], $filter);
        }

        $query = (new ContentFilter(['sort' => '-published_at,content.title']))->apply($this->contents());
        $this->assertCount(2, $query->getQuery()->orders);
    }

    #[Test]
    public function like_operators_match_wildcards_as_text(): void
    {
        $query = (new RedirectFilter(['source' => 'like:100%_off', 'q' => 'a%b']))->apply($this->contents());

        $this->assertSame(['%100\%\_off%', '%a\%b%', '%a\%b%'], $query->getBindings());
    }

    #[Test]
    public function lists_are_capped(): void
    {
        $ids = implode(',', array_map(fn (int $i) => "id{$i}", range(1, 201)));

        $this->expectException(HttpException::class);

        (new ContentFilter(['id' => 'in:'.$ids]))->apply($this->contents());
    }

    #[Test]
    public function array_values_for_single_value_filters_match_nothing(): void
    {
        $query = (new ContentFilter(['language' => ['en'], 'canonical_id' => ['x']]))->apply($this->contents());
        $this->assertStringContainsString('1 = 0', $query->toSql());

        $query = (new BlockFilter(['name' => ['x']]))->apply($this->contents());
        $this->assertStringContainsString('1 = 0', $query->toSql());
    }

    private function contents(): Builder
    {
        return (new class extends Model
        {
            protected $table = 'contents';
        })->newQuery();
    }
}
