<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Pool;

class BinanceMarketService
{
    public const SUPPORTED_ASSETS = ['BTC', 'ETH', 'SOL', 'TRX', 'AVAX', 'XRP'];

    private const FEATURED_SYMBOLS = ['BTCUSDT', 'ETHUSDT', 'SOLUSDT', 'TRXUSDT', 'AVAXUSDT', 'XRPUSDT'];

    public function chart(string $asset, string $interval): array
    {
        $pair = $asset.'USDT';

        return Cache::remember("market:{$pair}:{$interval}", now()->addSeconds(20), function () use ($asset, $pair, $interval) {
            $ticker = $this->get('/ticker/24hr', ['symbol' => $pair]);
            $candles = $this->get('/klines', ['symbol' => $pair, 'interval' => $interval, 'limit' => 48]);

            return [
                ...$this->formatTicker($ticker),
                'symbol' => $asset,
                'pair' => $asset.' / USDT',
                'updated_at' => now()->toIso8601String(),
                'candles' => $this->formatCandles($candles),
            ];
        });
    }

    public function featuredMarkets(): Collection
    {
        return Cache::remember('market:featured', now()->addSeconds(20), function () {
            $tickers = $this->get('/ticker/24hr', ['symbols' => json_encode(self::FEATURED_SYMBOLS)]);

            return collect($tickers)->map(fn (array $ticker) => [
                ...$this->formatTicker($ticker),
                'symbol' => str_replace('USDT', '', $ticker['symbol']),
            ])->values();
        });
    }

    public function miniMarkets(): Collection
    {
        return Cache::remember('market:mini', now()->addSeconds(60), function () {
            $responses = Http::pool(function (Pool $pool) {
                return collect(self::SUPPORTED_ASSETS)->mapWithKeys(fn (string $asset) => [
                    $asset => $pool->as($asset)
                        ->baseUrl(config('services.binance.market_url'))
                        ->acceptJson()
                        ->timeout(5)
                        ->retry(1, 100)
                        ->get('/klines', ['symbol' => $asset.'USDT', 'interval' => '1h', 'limit' => 48]),
                ])->all();
            });

            return collect(self::SUPPORTED_ASSETS)->map(fn (string $asset) => [
                'symbol' => $asset,
                'candles' => $this->formatCandles($responses[$asset]->throw()->json())
                    ->map(fn (array $candle) => ['close' => $candle['close']])
                    ->values(),
            ])->values();
        });
    }

    private function get(string $endpoint, array $query): array
    {
        return Http::baseUrl(config('services.binance.market_url'))
            ->acceptJson()
            ->timeout(5)
            ->retry(2, 150)
            ->get($endpoint, $query)
            ->throw()
            ->json();
    }

    private function formatTicker(array $ticker): array
    {
        return [
            'price' => (float) $ticker['lastPrice'],
            'change' => (float) $ticker['priceChangePercent'],
            'volume' => (float) $ticker['quoteVolume'],
            'high' => (float) $ticker['highPrice'],
            'low' => (float) $ticker['lowPrice'],
        ];
    }

    private function formatCandles(array $candles): Collection
    {
        return collect($candles)->map(fn (array $candle) => [
            'time' => $candle[0],
            'open' => (float) $candle[1],
            'high' => (float) $candle[2],
            'low' => (float) $candle[3],
            'close' => (float) $candle[4],
            'volume' => (float) $candle[7],
        ])->values();
    }
}
