<?php

use App\Providers\AppServiceProvider;
use App\Providers\RecordsServiceProvider;
use App\Providers\SearchServiceProvider;
use App\Providers\SeoServiceProvider;

return [
    AppServiceProvider::class,
    SeoServiceProvider::class,
    RecordsServiceProvider::class,
    SearchServiceProvider::class,
];
