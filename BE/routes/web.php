<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['ten' => config('app.name'), 'api' => url('/api')]));
