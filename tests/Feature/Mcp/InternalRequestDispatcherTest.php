<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Support\InternalRequestDispatcher;
use App\Models\Management\Space;
use App\Support\SpaceContext;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class InternalRequestDispatcherTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[Test]
    public function a_sub_request_keeps_the_callers_address_and_leaves_the_space_context_alone(): void
    {
        [$outer, $inner] = Space::factory()->count(2)->create();
        Route::post('/mcp-probe', function (Request $request) use ($inner) {
            app()->offsetSet('currentSpace', $inner);

            return ['ip' => $request->ip()];
        });

        $this->app->instance('request', Request::create('/mcp/v1', 'POST', server: ['REMOTE_ADDR' => '203.0.113.9']));
        SpaceContext::enter($outer);

        $result = app(InternalRequestDispatcher::class)->dispatch('POST', '/mcp-probe', payload: []);

        $this->assertSame(['ip' => '203.0.113.9'], json_decode($result['body'], true));
        $this->assertTrue(SpaceContext::current()?->is($outer));
    }
}
