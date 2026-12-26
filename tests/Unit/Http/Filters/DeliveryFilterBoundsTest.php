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
        $query = (new RedirectFilter(['source' => 'like:100%_off', 'q' => 'a%b!c']))->apply($this->contents());

        $this->assertSame(['%100!%!_off%', '%a!%b!!c%', '%a!%b!!c%'], $query->getBindings());
        $this->assertStringContainsString("ESCAPE '!'", $query->toSql());
    }

    #[Test]
    public function escaped_like_matches_literal_underscores_on_sqlite(): void
    {
        $pdo = new \PDO('sqlite::memory:');
        $pdo->exec('CREATE TABLE items (slug TEXT)');
        $pdo->exec("INSERT INTO items (slug) VALUES ('hero_banner'), ('heroXbanner'), ('100%_off'), ('100Xoff')");

        $query = (new BlockFilter(['slug' => 'hero_banner']))->apply($this->contents());
        $sql = str_replace('"contents"', '"items"', $query->toSql());
        $stmt = $pdo->prepare($sql);
        $stmt->execute($query->getBindings());
        $this->assertSame(['hero_banner'], $stmt->fetchAll(\PDO::FETCH_COLUMN));

        $query2 = (new BlockFilter(['slug' => '100%_off']))->apply($this->contents());
        $sql2 = str_replace('"contents"', '"items"', $query2->toSql());
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute($query2->getBindings());
        $this->assertSame(['100%_off'], $stmt2->fetchAll(\PDO::FETCH_COLUMN));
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
