<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Markets — FoomEx</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;600;700;800&family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/foomex-home.css') }}">
    <link rel="stylesheet" href="{{ asset('css/foomex-markets.css') }}">
</head>
<body class="markets-page" data-markets-url="{{ route('market.featured') }}" data-converter-url="{{ url('/') }}" data-wallet-challenge-url="{{ route('wallet.challenge') }}" data-wallet-verify-url="{{ route('wallet.verify') }}" data-wallet-logout-url="{{ route('wallet.logout') }}" data-walletconnect-project-id="{{ config('services.walletconnect.project_id') }}">
    <x-foomex.header active="markets" />

    <main class="shell">
        <section class="hero">
            <div><span class="pixel-label">FOOM EXCHANGE / MARKET DIRECTORY</span><h1>Every move<br>in view.</h1></div>
            <p>Current spot-market reference data for the assets people watch most. Prices update automatically from Binance.</p>
        </section>

        <section class="stats">
            <div class="stat"><span class="pixel-label">MARKETS SHOWN</span><b>06</b></div>
            <div class="stat"><span class="pixel-label">DATA SOURCE</span><b>Binance Spot</b></div>
            <div class="stat"><span class="pixel-label">REFRESH RATE</span><b>30 seconds</b></div>
        </section>

        <section class="markets-directory">
            <div class="toolbar">
                <div><span class="pixel-label">LIVE QUOTES</span><h2>Featured markets.</h2></div>
                <input class="search" id="marketSearch" placeholder="Search asset" aria-label="Search asset">
            </div>
            <div class="market-table">
                <div class="market-row table-head"><span>ASSET</span><span>LAST PRICE</span><span>24H CHANGE</span><span>24H VOLUME</span><span></span></div>
                <div id="marketRows"><div class="market-row"><span>Loading live markets…</span></div></div>
            </div>
        </section>
    </main>

    <x-foomex.footer />
    <x-foomex.wallet-modal />
    <script src="{{ asset('js/foomex-markets.js') }}" defer></script>
    <script type="module" src="{{ asset('js/wallet-auth.js') }}"></script>
</body>
</html>
