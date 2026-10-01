<?php

use App\Http\Controllers\MarketDataController;
use App\Http\Controllers\SwapOrderController;
use App\Http\Controllers\WalletAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/market-data/bitcoin', [MarketDataController::class, 'bitcoin'])->name('market.bitcoin');
Route::get('/market-data/chart/{asset}', [MarketDataController::class, 'chart'])->name('market.chart');
Route::get('/market-data/featured', [MarketDataController::class, 'markets'])->name('market.featured');
Route::get('/market-data/mini', [MarketDataController::class, 'miniMarkets'])->name('market.mini');
Route::view('/markets', 'markets')->name('markets');
Route::post('/swap-orders', [SwapOrderController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('swap-orders.store');
Route::post('/swap-orders/{publicId}/transaction', [SwapOrderController::class, 'submitDepositTransaction'])->middleware(['auth', 'throttle:10,1'])->name('swap-orders.transaction');

Route::prefix('auth/wallet')->name('wallet.')->group(function () {
    Route::post('/challenge', [WalletAuthController::class, 'challenge'])->middleware('throttle:10,1')->name('challenge');
    Route::post('/verify', [WalletAuthController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
    Route::post('/logout', [WalletAuthController::class, 'logout'])->middleware('auth')->name('logout');
});
