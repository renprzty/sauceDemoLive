<?php

use App\Http\Controllers\ContactController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (! $request->session()->has('contact_started')) {
        $request->session()->put('contact_started', now()->timestamp);
    }

    return view('home', ['p' => config('portfolio')]);
})->name('home');
Route::view('/report', 'report')->name('report');
Route::view('/privacy', 'privacy')->name('privacy');
Route::get('/sitemap.xml', fn () => response()->view('sitemap')->header('Content-Type', 'application/xml'));
Route::get('/robots.txt', fn () => response("User-agent: *\nAllow: /\nSitemap: ".rtrim(config('app.url'), '/')."/sitemap.xml\n")->header('Content-Type', 'text/plain'));
Route::post('/contact', ContactController::class)->middleware('throttle:contact')->name('contact');
