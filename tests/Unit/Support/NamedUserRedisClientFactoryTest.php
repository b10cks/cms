<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\Reverb\NamedUserRedisClientFactory;
use Laravel\Reverb\Servers\Reverb\Publishing\RedisClientFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use React\EventLoop\StreamSelectLoop;
use React\Socket\ConnectionInterface;
use React\Socket\SocketServer;
use Tests\TestCase;

class NamedUserRedisClientFactoryTest extends TestCase
{
    public function test_reverb_resolves_the_factory(): void
    {
        $this->assertInstanceOf(NamedUserRedisClientFactory::class, $this->app->make(RedisClientFactory::class));
    }

    /**
     * @param  list<list<string>>  $expected
     */
    #[DataProvider('urls')]
    public function test_it_signs_in_with_what_the_url_holds(string $query, array $expected): void
    {
        $loop = new StreamSelectLoop;
        $server = new SocketServer('127.0.0.1:0', [], $loop);
        $received = '';

        // A Redis that accepts every command.
        $server->on('connection', function (ConnectionInterface $connection) use (&$received): void {
            $connection->on('data', function (string $data) use ($connection, &$received): void {
                $received .= $data;
                $connection->write(str_repeat("+OK\r\n", preg_match_all('/^\*\d+\r$/m', $data)));
            });
        });

        $url = str_replace('tcp://', 'redis://', (string) $server->getAddress()).$query;
        $connected = false;

        (new NamedUserRedisClientFactory)->make($loop, $url)->then(function ($client) use ($loop, &$connected): void {
            $connected = true;
            $client->close();
            $loop->stop();
        });

        $timeout = $loop->addTimer(2, fn () => $loop->stop());
        $loop->run();
        $loop->cancelTimer($timeout);
        $server->close();

        $this->assertTrue($connected);
        $this->assertSame(implode('', array_map($this->command(...), $expected)), $received);
    }

    /**
     * @return array<string, array{string, list<list<string>>}>
     */
    public static function urls(): array
    {
        return [
            'a named user' => ['?username=roadie&password=s%26cret&db=2', [['auth', 'roadie', 's&cret'], ['select', '2']]],
            'a password alone, as Reverb does it' => ['?password=secret&db=2', [['auth', 'secret'], ['select', '2']]],
        ];
    }

    /**
     * @param  list<string>  $parts
     */
    private function command(array $parts): string
    {
        return '*'.count($parts)."\r\n".implode('', array_map(
            fn (string $part): string => '$'.strlen($part)."\r\n{$part}\r\n",
            $parts,
        ));
    }
}
