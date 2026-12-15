<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuthModuleServiceProvider;
use App\Providers\RecordsServiceProvider;
use App\Providers\SeoServiceProvider;

return [
    AppServiceProvider::class,
    AuthModuleServiceProvider::class,
    SeoServiceProvider::class,
    RecordsServiceProvider::class,
    App\Providers\SearchServiceProvider::class,
];
