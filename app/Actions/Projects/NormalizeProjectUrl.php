<?php

namespace App\Actions\Projects;

use InvalidArgumentException;

class NormalizeProjectUrl
{
    public function handle(string $url): string
    {
        $url = trim($url);
        $parts = parse_url($url);

        if (! is_array($parts)
            || ! isset($parts['scheme'], $parts['host'])
            || ! in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])) {
            throw new InvalidArgumentException('Enter an HTTP or HTTPS URL without credentials.');
        }

        $host = strtolower(rtrim($parts['host'], '.'));

        if ($host === ''
            || ! str_contains($host, '.')
            || $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Enter a public website URL.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)
            && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new InvalidArgumentException('Private and reserved IP addresses cannot be registered.');
        }

        if (! filter_var($host, FILTER_VALIDATE_IP)
            && ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new InvalidArgumentException('Enter a valid public hostname.');
        }

        $scheme = strtolower($parts['scheme']);
        $port = $parts['port'] ?? null;

        if ($port !== null) {
            $validatedPort = filter_var(
                (string) $port,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 65535]],
            );

            if ($validatedPort === false) {
                throw new InvalidArgumentException('Enter a valid port.');
            }

            $port = $validatedPort;
        }

        $authority = str_contains($host, ':') ? '['.$host.']' : $host;
        if ($port !== null && ! (($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443))) {
            $authority .= ':'.$port;
        }

        $path = $parts['path'] ?? '/';
        $path = $path === '' ? '/' : $path;
        $query = isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '';

        return $scheme.'://'.$authority.$path.$query;
    }
}
