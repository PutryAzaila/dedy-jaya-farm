<?php

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Web routes only render Blade shells, SEO files, the QR resolver and print
| pages. Each module owns one file in routes/web. seo.php is loaded first so
| fixed paths (robots.txt, sitemap.xml) win over public catch-all patterns.
|
*/

foreach (['seo', 'qr', 'setup', 'auth', 'dashboard-home', 'dashboard-animals', 'dashboard-records', 'dashboard-sales', 'dashboard-qr', 'dashboard-settings', 'dashboard-rbac', 'search', 'public'] as $module) {
    require __DIR__."/web/{$module}.php";
}
