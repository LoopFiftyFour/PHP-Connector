<?php

declare(strict_types=1);

namespace Loop54\API;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Loop54\API\RemoteClientInfo\CustomClient;
use Loop54\API\RemoteClientInfo\SimpleClient;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

class UserDeviceTest extends TestCase
{
    private const HOST = 'https://not-a-real-engine.54proxy.com/';

    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    /**
     * The expected values are spelled out on purpose: they are KPI
     * vocabulary, so changing an enum value must make this test fail
     * instead of silently changing the header value.
     *
     * @return array<string, array{UserDevice, string}>
     */
    public static function userDevices(): array
    {
        return [
            'desktop' => [UserDevice::Desktop, 'desktop'],
            'mobile' => [UserDevice::Mobile, 'mobile'],
            'unknown' => [UserDevice::Unknown, 'unknown'],
        ];
    }

    #[DataProvider('userDevices')]
    public function testWithUserDeviceSendsHeader(
        UserDevice $userDevice,
        string $expectedHeaderValue
    ): void {
        $connector = $this->connector(new SimpleClient('127.0.0.54', 'agent', 'referer'))
            ->withUserDevice($userDevice);

        $connector->query($connector->search('meat'));

        $this->assertSame(
            [$expectedHeaderValue],
            $this->sentRequest()->getHeader('User-Device')
        );
    }

    public function testHeaderIsOmittedWhenUserDeviceIsNotSet(): void
    {
        $connector = $this->connector(new SimpleClient('127.0.0.54', 'agent', 'referer'));

        $connector->query($connector->search('meat'));

        $this->assertFalse($this->sentRequest()->hasHeader('User-Device'));
    }

    public function testSimpleClientUserDeviceIsSent(): void
    {
        $connector = $this->connector(
            new SimpleClient('127.0.0.54', 'agent', 'referer', UserDevice::Mobile)
        );

        $connector->query($connector->search('meat'));

        $this->assertSame(['mobile'], $this->sentRequest()->getHeader('User-Device'));
    }

    public function testWithUserIdKeepsUserDevice(): void
    {
        $connector = $this->connector(new SimpleClient('127.0.0.54', 'agent', 'referer'))
            ->withUserDevice(UserDevice::Desktop)
            ->withUserId(fn () => 'custom-user-id');

        $connector->query($connector->search('meat'));

        $request = $this->sentRequest();
        $this->assertSame(['desktop'], $request->getHeader('User-Device'));
        $this->assertSame(['custom-user-id'], $request->getHeader('User-Id'));
    }

    public function testWithUserDeviceDoesNotChangeOriginalConnector(): void
    {
        $connector = $this->connector(new SimpleClient('127.0.0.54', 'agent', 'referer'));
        $connector->withUserDevice(UserDevice::Mobile);

        $connector->query($connector->search('meat'));

        $this->assertFalse($this->sentRequest()->hasHeader('User-Device'));
    }

    public function testCustomClientWithoutDeviceProvidingBaseHasNoDevice(): void
    {
        $base = $this->createStub(RemoteClientInfo\Client::class);

        $this->assertNull((new CustomClient($base))->userDevice());
    }

    private function connector(RemoteClientInfo\Client $remoteClientInfo): Client
    {
        $body = file_get_contents(__DIR__ . '/resources/search_response_plain.json');
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], $body)]));
        $stack->push(Middleware::history($this->history));

        return new Client(
            self::HOST,
            'api-key',
            $remoteClientInfo,
            new \GuzzleHttp\Client(['handler' => $stack])
        );
    }

    private function sentRequest(): RequestInterface
    {
        $this->assertCount(1, $this->history, 'Exactly one request should be sent');
        return $this->history[0]['request'];
    }
}
