<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\net\Request;

class AuthOriginMiddleware
{
    /** @var Engine */
    private $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function before(array $params): void
    {
        if (!$this->isSameOrigin()) {
            $this->app->halt(403, 'Requête d’origine non autorisée.');
        }
    }

    private function isSameOrigin(): bool
    {
        $request = $this->app->request();
        $source = Request::getHeader('Origin');
        if ($source === '') {
            $source = Request::getHeader('Referer');
        }
        if ($source === '') {
            return false;
        }

        $sourceParts = parse_url($source);
        $requestParts = parse_url($request->scheme . '://' . $request->host);
        if ($sourceParts === false || $requestParts === false) {
            return false;
        }
        if (!isset($sourceParts['scheme'], $sourceParts['host'], $requestParts['scheme'], $requestParts['host'])) {
            return false;
        }

        $sourceScheme = strtolower($sourceParts['scheme']);
        $requestScheme = strtolower($requestParts['scheme']);
        $sourceHost = strtolower($sourceParts['host']);
        $requestHost = strtolower($requestParts['host']);
        $sourcePort = $sourceParts['port'] ?? ($sourceScheme === 'https' ? 443 : 80);
        $requestPort = $requestParts['port'] ?? ($requestScheme === 'https' ? 443 : 80);

        return in_array($sourceScheme, ['http', 'https'], true)
            && $sourceScheme === $requestScheme
            && $sourceHost === $requestHost
            && $sourcePort === $requestPort;
    }
}
