<?php

use App\Providers\AppServiceProvider;
use App\Providers\AuthorizationServiceProvider;
use App\Providers\RecordsServiceProvider;
use App\Providers\SearchServiceProvider;
use App\Providers\SeoServiceProvider;

return [
    AppServiceProvider::class,
    AuthorizationServiceProvider::class,
    SeoServiceProvider::class,
    RecordsServiceProvider::class,
    SearchServiceProvider::class,
];
