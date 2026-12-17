<?php

return [
    // Official Cloudflare proxy networks: https://www.cloudflare.com/ips/
    // Kept in one place because bootstrap/app.php trusts them before config is loaded.
    'proxy_ranges' => App\Support\CloudflareProxies::RANGES,
];
