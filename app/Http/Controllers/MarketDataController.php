<?php

namespace App\Http\Controllers;

use App\Services\BinanceMarketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class MarketDataController extends Controller
{
    private const ALLOWED_INTERVALS = ['1m', '5m', '15m', '1h', '4h', '1d', '1w'];

    public function __construct(private readonly BinanceMarketService $markets) {}

    public function bitcoin(Request $request): JsonResponse
    {
        return $this->chart($request, 'BTC');
    }

    public function chart(Request $request, string $asset): JsonResponse
    {
        $asset = strtoupper($asset);
        $interval = $request->string('interval', '1h')->toString();
        $interval = in_array($interval, self::ALLOWED_INTERVALS, true) ? $interval : '1h';

        abort_unless(in_array($asset, BinanceMarketService::SUPPORTED_ASSETS, true), 404);

        try {
            return response()->json($this->markets->chart($asset, $interval));
        } catch (Throwable) {
            return response()->json(['message' => 'Market data is temporarily unavailable.'], 503);
        }
    }

    public function markets(): JsonResponse
    {
        try {
            return response()->json($this->markets->featuredMarkets());
        } catch (Throwable) {
            return response()->json(['message' => 'Markets are temporarily unavailable.'], 503);
        }
    }

    public function miniMarkets(): JsonResponse
    {
        try {
            return response()->json($this->markets->miniMarkets());
        } catch (Throwable) {
            return response()->json(['message' => 'Mini chart data is temporarily unavailable.'], 503);
        }
    }
}
