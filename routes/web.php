<?php

use App\Http\Controllers\WinnersReportController;
use App\Livewire\RaffleDraw;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    // return view('welcome');

    return redirect('/admin');
});


// Only signed-in admins can open the draw screen.
Route::get('/raffles/{event_id}', RaffleDraw::class)->middleware('auth')->name('raffle.draw');
Route::get('/reports/winners/{event}', WinnersReportController::class)->middleware('auth')->name('reports.winners');
Route::get('/reports/winners/{event}/excel', [WinnersReportController::class, 'excel'])->middleware('auth')->name('reports.winners.excel');
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
