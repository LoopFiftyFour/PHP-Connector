<?php

declare(strict_types=1);

namespace Loop54\API;

use Closure;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Wraps an HTTP client and adds the User-Device header to every request.
 *
 * The generated low-level binding in lib/OpenAPI predates the User-Device
 * header and has no parameter for it, so the header is added here instead.
 * If the binding gets regenerated with the header, requests that already
 * carry it are left untouched.
 *
 * @internal Created by {@see Client}.
 */
final class UserDeviceHeaderClient implements ClientInterface
{
    public const HEADER = 'User-Device';

    /**
     * @param Closure(): ?UserDevice $userDevice
     *    Asked for the device on every request, so that it is always read
     *    from the current remote client info.
     */
    public function __construct(
        private readonly ClientInterface $client,
        private readonly Closure $userDevice,
    ) {
    }

    public function send(RequestInterface $request, array $options = []): ResponseInterface
    {
        return $this->client->send($this->withHeader($request), $options);
    }

    public function sendAsync(RequestInterface $request, array $options = []): PromiseInterface
    {
        return $this->client->sendAsync($this->withHeader($request), $options);
    }

    public function request(string $method, $uri, array $options = []): ResponseInterface
    {
        return $this->client->request($method, $uri, $this->withHeaderOption($options));
    }

    public function requestAsync(string $method, $uri, array $options = []): PromiseInterface
    {
        return $this->client->requestAsync($method, $uri, $this->withHeaderOption($options));
    }

    /**
     * @deprecated Only here because {@see ClientInterface} requires it.
     */
    public function getConfig(?string $option = null)
    {
        return $this->client->getConfig($option);
    }

    private function withHeader(RequestInterface $request): RequestInterface
    {
        $userDevice = ($this->userDevice)();
        if ($userDevice === null || $request->hasHeader(self::HEADER)) {
            return $request;
        }
        return $request->withHeader(self::HEADER, $userDevice->value);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    private function withHeaderOption(array $options): array
    {
        $userDevice = ($this->userDevice)();
        if ($userDevice === null) {
            return $options;
        }
        $headers = $options['headers'] ?? [];
        foreach (array_keys($headers) as $name) {
            if (strcasecmp((string) $name, self::HEADER) === 0) {
                return $options;
            }
        }
        $headers[self::HEADER] = $userDevice->value;
        $options['headers'] = $headers;
        return $options;
    }
}
