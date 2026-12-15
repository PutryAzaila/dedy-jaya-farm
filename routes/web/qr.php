<?php

use App\Http\Controllers\Web\Qr\QrResolveController;
use Illuminate\Support\Facades\Route;

/*
| QR resolver /q/{code} (QR module). Codes are case-insensitive (Q001 = q001).
| Rate limited per IP (public-api, 120/min) so scripted code guessing cannot flood qr_scans.
*/

Route::get('/q/{code}', QrResolveController::class)
    ->where('code', '[A-Za-z0-9-]{1,20}')
    ->middleware('throttle:public-api')
    ->name('qr.resolve');
