<?php

use Illuminate\Support\Facades\Route;

Route::name('public.')->group(__DIR__.'/public.php');
Route::prefix('admin')->name('admin.')->group(__DIR__.'/admin.php');
