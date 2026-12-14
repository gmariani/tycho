<?php

declare(strict_types=1);

namespace Tycho;

/**
 * Application settings, read once from the environment (.env).
 */
final class Config
{
    public function __construct(
        public readonly string $rootDir,
        public readonly string $storageDir,
        public readonly bool $debug,
        public readonly ?string $viteDevServer,
        public readonly string $googleMapsKey,
        public readonly string $userAgent,
        public readonly string $geoCityDb,
        public readonly string $geoAsnDb,
        public readonly bool $geoFallbackIpApi,
        public readonly ?string $ipinfoToken,
        public readonly int $lookupsPerWindow,
        public readonly int $requestsPerWindow,
        public readonly int $requestsPerToken,
        public readonly int $rateWindow,
        public readonly int $tokenTtl,
        public readonly ?string $clientIpHeader,
    ) {
    }

    public static function fromEnv(string $rootDir): self
    {
        $env = static fn (string $key, string $default = ''): string =>
            isset($_ENV[$key]) && $_ENV[$key] !== '' ? (string) $_ENV[$key] : $default;

        $storage = $env('STORAGE_DIR', $rootDir . '/storage');
        $debug = $env('APP_ENV', 'production') === 'development';
        $appUrl = $env('APP_URL') !== '' ? $env('APP_URL') : self::requestUrl();

        return new self(
            rootDir: $rootDir,
            storageDir: $storage,
            debug: $debug,
            viteDevServer: $debug && $env('VITE_DEV_SERVER') !== '' ? rtrim($env('VITE_DEV_SERVER'), '/') : null,
            googleMapsKey: $env('GOOGLE_MAPS'),
            userAgent: 'Tycho/2.0' . ($appUrl !== null ? " (+{$appUrl})" : ''),
            geoCityDb: $env('GEOIP_CITY_DB', $storage . '/geoip/dbip-city-lite.mmdb'),
            geoAsnDb: $env('GEOIP_ASN_DB', $storage . '/geoip/dbip-asn-lite.mmdb'),
            geoFallbackIpApi: $env('GEO_FALLBACK', 'ip-api') === 'ip-api',
            ipinfoToken: $env('IP_INFO') !== '' ? $env('IP_INFO') : null,
            lookupsPerWindow: (int) $env('RATE_LIMIT_LOOKUPS', '30'),
            requestsPerWindow: (int) $env('RATE_LIMIT_REQUESTS', '400'),
            requestsPerToken: (int) $env('RATE_LIMIT_PER_TOKEN', '40'),
            rateWindow: (int) $env('RATE_LIMIT_WINDOW', '600'),
            tokenTtl: (int) $env('TOKEN_TTL', '1800'),
            clientIpHeader: $env('CLIENT_IP_HEADER') !== '' ? $env('CLIENT_IP_HEADER') : null,
        );
    }

    /**
     * The site's own URL, worked out from the request when APP_URL isn't set, so the
     * folder can be moved (e.g. /projects/dns/ to /tycho/) without editing anything.
     * Null on the command line, or when the Host header isn't a plain host name.
     */
    private static function requestUrl(): ?string
    {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if (PHP_SAPI === 'cli' || filter_var(preg_replace('/:\d+$/', '', $host), FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            return null;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        return ($https ? 'https' : 'http') . '://' . strtolower($host) . Http\LookupUrl::base();
    }
}
