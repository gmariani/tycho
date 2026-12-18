<?php

declare(strict_types=1);

/*
 * Page shell. Renders instantly; the React app then loads each results
 * section from api.php in parallel. Server code lives in app/, front-end source in frontend/.
 */

// PHP's built-in dev server (`npm run serve`) uses this file as its router:
// let it serve real files (api.php, build/…) itself.
if (PHP_SAPI === 'cli-server') {
    $file = $_SERVER['DOCUMENT_ROOT'] . rawurldecode((string) strtok((string) $_SERVER['REQUEST_URI'], '?'));
    if (is_file($file) && realpath($file) !== __FILE__) {
        return false;
    }
}

$config = require __DIR__ . '/app/bootstrap.php';

use Tycho\Http\ApiGuard;
use Tycho\Http\LookupUrl;
use Tycho\Http\Vite;
use Tycho\Support\DomainName;

$base = LookupUrl::base();
$request = LookupUrl::requested($base);
if ($request['ignored']) {
    http_response_code(404);
    exit;
}

$query = $request['query'];
$domain = null;
$token = null;
$error = null;

if ($query !== '') {
    try {
        $domain = DomainName::normalize($query);
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }

    // Send old ?q= links and non-canonical paths (https://…, missing slash, upper case)
    // to the clean URL, e.g. /tycho/google.com/
    $canonical = $domain === null ? null : LookupUrl::to($base, $domain);
    if ($canonical !== null && ($request['legacy'] || strtok((string) $_SERVER['REQUEST_URI'], '?') !== $canonical)) {
        header('Location: ' . $canonical, true, 301);
        exit;
    }

    if ($domain !== null) {
        ['token' => $token, 'error' => $error] = (new ApiGuard($config))->issueToken($domain);
    }
}

$boot = [
    'query' => $query,
    'domain' => $domain,
    'token' => $token,
    'error' => $error,
    'base' => $base,
    'api' => $base . 'api.php',
    'mapsKey' => $config->googleMapsKey,
];

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

$e = static fn(?string $value): string => htmlspecialchars((string) $value, ENT_QUOTES);
$usesDbIp = is_file($config->geoCityDb) && str_contains(basename($config->geoCityDb), 'dbip');
// The ad unit is mariani.life's own: copies of the site elsewhere (and local development) show none.
$showAd = $domain !== null
    && in_array(strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]), ['mariani.life', 'www.mariani.life'], true);
// Written by `npm run build` (vite.config.ts); absent until the front-end has been built.
$builtFile = __DIR__ . '/build/built.txt';
$builtOn = is_file($builtFile) ? trim((string) file_get_contents($builtFile)) : null;
?>
<!doctype html>
<html lang="en" data-bs-theme="dark">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $domain ? $e($domain) . ' — ' : '' ?>.tycho</title>
    <meta name="description" content="Look up a domain's registration (RDAP/WHOIS), DNS records, email authentication, TLS certificate and hosting.">
    <meta name="author" content="Gabriel Mariani - mariani.life">
    <link rel="icon" type="image/svg+xml" href="<?= $e($base) ?>images/tycho.svg">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= $e($base) ?>images/tycho_16.png">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= $e($base) ?>images/tycho_32.png">
    <link rel="icon" type="image/png" sizes="48x48" href="<?= $e($base) ?>images/tycho_48.png">
    <link rel="apple-touch-icon" href="<?= $e($base) ?>images/tycho_128.png">
    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-0XDKVS3VTR"></script>
    <script>
        window.dataLayer = window.dataLayer || [];

        function gtag() {
            dataLayer.push(arguments);
        }
        gtag('js', new Date());
        gtag('config', 'G-0XDKVS3VTR');
    </script>
    <script>
        window.__TYCHO__ = <?= json_encode($boot, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <?= (new Vite($config, $base))->tags() ?>

</head>

<body class="page">
    <div id="root"></div>

    <?php if ($showAd) { ?>
        <!--
            The ad's place, drawn as a dashed outline until an ad fills it (blocked or
            unfilled ads leave the outline). The outline is its own element, sharing a grid
            cell with the ad, because AdSense writes min-height: 0 !important onto the ad's
            containers. The class names avoid the word "ad" so blockers' element-hiding
            rules don't remove the outline too.
        -->
        <div class="frame frame-slot frame-slot--empty" id="frame-slot">
            <div class="frame-slot-outline" aria-hidden="true">Ad space</div>
            <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-4393629565174725" crossorigin="anonymous"></script>
            <!-- DNS Lookup Footer -->
            <ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-4393629565174725" data-ad-slot="4188568892" data-ad-format="auto" data-full-width-responsive="true"></ins>
            <script>
                (adsbygoogle = window.adsbygoogle || []).push({});
                (function() {
                    var slot = document.getElementById('frame-slot');
                    var ins = slot.querySelector('ins');
                    var check = function() {
                        if (ins.getAttribute('data-ad-status') === 'filled' && ins.offsetHeight > 0) {
                            slot.classList.remove('frame-slot--empty');
                            observer.disconnect();
                        }
                    };
                    var observer = new MutationObserver(check);
                    observer.observe(ins, {
                        attributes: true,
                        attributeFilter: ['data-ad-status']
                    });
                    check();
                })();
            </script>
        </div>
    <?php } ?>

    <!-- The frame's last rows, as on the other utilities: where the data comes from, then who made it. -->
    <div class="frame footer-notes">
        <p>
            Registration data from the registry's and registrar's own <abbr title="Registration Data Access Protocol">RDAP</abbr> servers (located via <a href="https://www.iana.org/domains/root/db" target="_blank" rel="noopener">IANA</a>), with WHOIS as a fallback.
            IP network data from the Regional Internet Registries. DNS answers come from each zone's authoritative name servers.
        </p>
        <p>
            DNS doesn't list a domain's records: each has to be asked for by name. This site tries many known names, but can't promise to find them all.
        </p>
        <?php if ($config->ipinfoToken || $usesDbIp) { ?>
            <p>
                <?php if ($config->ipinfoToken) { ?>IP data powered by <a href="https://ipinfo.io" target="_blank" rel="noopener">IPinfo</a><?= $usesDbIp ? ' and ' : '.' ?><?php } ?>
                <?php if ($usesDbIp) { ?><a href="https://db-ip.com" target="_blank" rel="noopener">IP Geolocation by DB-IP</a>.<?php } ?>
            </p>
        <?php } ?>
    </div>
    <footer class="frame frame-footer">
        <span>© <?= date('Y') ?> Gabriel Mariani</span>
        <?php if ($builtOn) { ?>
            <span>Last built on: <?= $e($builtOn) ?></span>
        <?php } ?>
    </footer>
</body>

</html>
