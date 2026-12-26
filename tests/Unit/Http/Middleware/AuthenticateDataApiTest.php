<?php

namespace Tests\Unit\Http\Middleware;

use App\Http\Middleware\AuthenticateDataApi;
use App\Models\Management\Space;
use App\Models\Management\Token;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException;
use Tests\TestCase;

#[CoversClass(AuthenticateDataApi::class)]
class AuthenticateDataApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    private AuthenticateDataApi $middleware;

    private Request $request;

    private Space $space;

    protected function setUp(): void
    {
        parent::setUp();

        $this->middleware = new AuthenticateDataApi;
        $this->request = new Request;

        $router = app('router');
        $router->get('/{space}/', function () {
            return 'ok';
        })->middleware(AuthenticateDataApi::class);

        $router->model('space', Space::class, function ($value) {
            return Space::where('slug', $value)->firstOrFail();
        });

        $this->space = Space::factory()->create(['slug' => 'test-space', 'state' => 'live']);
        $this->token = Token::factory()->create([
            'space_id' => $this->space->id,
            'token' => 'valid-token',
        ]);
    }

    protected function mockRoute(array $params, string $spaceSlug = 'test-space'): void
    {
        $headers = $this->request->headers->all();

        $this->request = Request::create(
            "/{$spaceSlug}",
            'GET',
            $params
        );

        foreach ($headers as $key => $values) {
            $this->request->headers->set($key, $values);
        }

        $this->app->instance('request', $this->request);

        $router = app('router');
        $route = $router->getRoutes()->match($this->request);

        $this->request->setRouteResolver(function () use ($route) {
            return $route;
        });
    }

    #[Test]
    public function it_authenticates_valid_requests(): void
    {
        $this->mockRoute(['token' => 'valid-token']);

        $response = $this->middleware->handle($this->request, function () {
            return 'next';
        });

        $this->assertEquals('next', $response);
    }

    #[Test]
    public function it_fails_without_token(): void
    {
        $this->mockRoute([]);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('No API token provided');

        $this->middleware->handle($this->request, fn () => null);
    }

    #[Test]
    public function it_fails_with_invalid_token(): void
    {
        $this->mockRoute(['token' => 'invalid-token']);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('Invalid or expired api token');

        $this->middleware->handle($this->request, fn () => null);
    }

    #[Test]
    public function malformed_tokens_are_rejected_and_counted_like_unknown_ones(): void
    {
        foreach ([['valid-token'], str_repeat('a', 151), "valid-tok\u{00e9}n", 'VALID-TOKEN'] as $token) {
            $this->mockRoute(['token' => $token]);

            try {
                $this->middleware->handle($this->request, fn () => 'next');
                $this->fail('A malformed token was accepted: '.json_encode($token));
            } catch (UnauthorizedHttpException $e) {
                $this->assertSame('Invalid or expired api token', $e->getMessage());
            }
        }

        $this->assertSame(4, \Illuminate\Support\Facades\RateLimiter::attempts('api|unknown-token|'.$this->request->ip()));
    }

    #[Test]
    public function it_fails_with_expired_token(): void
    {
        Token::factory()->create([
            'space_id' => $this->space->id,
            'token' => 'expired-token',
            'expires_at' => now()->subDay(),
        ]);

        $this->mockRoute(['token' => 'expired-token']);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('Invalid or expired api token');

        $this->middleware->handle($this->request, fn () => null);
    }

    #[Test]
    public function it_accepts_tokens_with_null_expiration(): void
    {
        Token::factory()->create([
            'space_id' => $this->space->id,
            'token' => 'perpetual-token',
            'expires_at' => null,
        ]);

        $this->mockRoute(['token' => 'perpetual-token']);

        $response = $this->middleware->handle($this->request, function () {
            return 'next';
        });

        $this->assertEquals('next', $response);
    }

    #[Test]
    public function it_validates_token_belongs_to_correct_space(): void
    {
        $otherSpace = Space::factory()->create();
        $otherToken = Token::factory()->create([
            'space_id' => $otherSpace->id,
            'token' => 'other-base-token',
        ]);

        $this->mockRoute(['token' => 'other-space-token']);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('Invalid or expired api token');

        $this->middleware->handle($this->request, fn () => null);
    }

    #[Test]
    public function it_enforces_the_execution_limit_without_usage_tracking(): void
    {
        config(['app.track_usage' => false]);
        $limited = Token::factory()->create([
            'space_id' => $this->space->id,
            'token' => 'limited-token',
            'execution_limit' => 2,
        ]);

        $this->mockRoute(['token' => 'valid-token']);
        $this->middleware->handle($this->request, fn () => 'next');
        $this->assertSame(0, $this->token->fresh()->execution_count, 'A token without a limit must not cost a write.');

        $this->mockRoute(['token' => 'limited-token']);
        $this->middleware->handle($this->request, fn () => 'next');
        $this->middleware->handle($this->request, fn () => 'next');
        $this->assertSame(2, $limited->fresh()->execution_count);

        $this->expectException(UnauthorizedHttpException::class);
        $this->expectExceptionMessage('Token usage limit exceeded');

        $this->middleware->handle($this->request, fn () => 'next');
    }
}
