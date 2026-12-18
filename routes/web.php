<?php

use App\Http\Controllers\PageController;
use App\Http\Controllers\SponsorEnquiryController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home');
Route::view('/about', 'about');
Route::view('/attend', 'attend');
Route::view('/conference', 'conference');
Route::view('/volunteer', 'volunteer');
Route::view('/sponsor', 'sponsor');
Route::post('/sponsor', SponsorEnquiryController::class);

Route::get('/schedule', [PageController::class, 'schedule']);
Route::get('/speak', [PageController::class, 'speak']);
