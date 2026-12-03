<?php

declare(strict_types=1);

namespace App\Support\Reverb;

use Clue\React\Redis\Client;
use Laravel\Reverb\Servers\Reverb\Publishing\RedisClientFactory;
use React\EventLoop\LoopInterface;
use React\Promise\PromiseInterface;
use RuntimeException;
use Throwable;

/**
 * Connects Reverb's pub/sub clients to a Redis that has named users.
 *
 * Reverb puts the username in the Redis URL, but clue/redis-react sends AUTH
 * with the password alone, which signs in as the default user. A URL with a
 * username is signed in here. Any other URL goes to Reverb's factory as it is.
 */
class NamedUserRedisClientFactory extends RedisClientFactory
{
    /**
     * @return PromiseInterface<mixed>
     */
    public function make(LoopInterface $loop, string $redisUrl): PromiseInterface
    {
        [$server, $query] = array_pad(explode('?', $redisUrl, 2), 2, '');

        parse_str($query, $parameters);

        if (! isset($parameters['username'])) {
            return parent::make($loop, $redisUrl);
        }

        // Without the query, clue/redis-react sends neither AUTH nor SELECT.
        return parent::make($loop, $server)->then(
            fn (Client $client): PromiseInterface => $this->signIn($client, $parameters),
        );
    }

    /**
     * @param  array<array-key, mixed>  $parameters
     * @return PromiseInterface<Client>
     */
    private function signIn(Client $client, array $parameters): PromiseInterface
    {
        // Client forwards every Redis command through __call.
        $signedIn = $client->__call('auth', [$parameters['username'], $parameters['password'] ?? '']);

        if (isset($parameters['db'])) {
            $signedIn = $signedIn->then(fn () => $client->__call('select', [$parameters['db']]));
        }

        return $signedIn->then(
            fn (): Client => $client,
            function (Throwable $e) use ($client): never {
                $client->close();

                throw new RuntimeException('Signing in to Redis failed: '.$e->getMessage(), previous: $e);
            },
        );
    }
}
