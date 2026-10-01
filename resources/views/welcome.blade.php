@php($connectedWallet = auth()->check() ? auth()->user()->wallets()->latest('verified_at')->first() : null)
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>FoomEx — The clear way to explore crypto.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;500;600;700;800&family=Press+Start+2P&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/foomex-home.css') }}">
</head>
<body
    data-market-url="{{ url('/market-data/chart') }}"
    data-mini-markets-url="{{ route('market.mini') }}"
    data-featured-url="{{ route('market.featured') }}"
    data-wallet-challenge-url="{{ route('wallet.challenge') }}"
    data-wallet-verify-url="{{ route('wallet.verify') }}"
    data-wallet-logout-url="{{ route('wallet.logout') }}"
    data-walletconnect-project-id="{{ config('services.walletconnect.project_id') }}"
    data-swap-order-url="{{ route('swap-orders.store') }}"
    data-swap-transaction-url="{{ url('/swap-orders/__ORDER__/transaction') }}"
    @auth
        data-connected-wallet-address="{{ $connectedWallet?->address }}"
        data-connected-wallet-chain="{{ $connectedWallet?->chain }}"
        data-connected-wallet-provider="{{ $connectedWallet?->provider }}"
    @endauth
>
    <x-foomex.header />
    <x-foomex.market-tape />

    <main class="shell">
        <section class="hero">
            <div>
                <span class="eyebrow">Foom exchange · live market intelligence</span>
                <h1>Crypto moves, made <em>clear.</em></h1>
                <p>Explore real-time market information, compare prices, and plan your next move from one focused workspace.</p>
                <div class="hero-actions">
                    <a class="btn btn-dark" href="#swap">Start an exchange ↗</a>
                    <a class="btn btn-outline" href="#markets">Explore markets</a>
                </div>
            </div>
            <aside class="hero-note">
                <span class="eyebrow">Bitcoin 24h range</span>
                <strong id="rangeValue">—</strong>
                <p><span id="rangeLow">Loading market data</span><br><span class="mono" id="marketStatus">LIVE DATA · BINANCE</span></p>
            </aside>
        </section>

        <section class="dashboard" id="swap">
            <div class="chart-pane">
                <div class="pane-head">
                    <div class="coin">
                        <span class="coin-icon">₿</span>
                        <div><h2><span id="chartAssetName">Bitcoin</span> <small id="chartPair">BTC / USDT</small></h2><small>Binance Spot market</small></div>
                        <select id="chartAsset" class="chart-asset-select" aria-label="Chart asset"></select>
                    </div>
                    <div class="price"><b id="marketPrice">Loading…</b><span id="marketChange">Fetching live data</span></div>
                </div>
                <div class="tabs">
                    <button data-interval="1m">1H</button><button data-interval="5m">1D</button>
                    <button data-interval="1h" class="selected">1W</button><button data-interval="4h">1M</button>
                    <button data-interval="1d">1Y</button><button data-interval="1w">ALL</button>
                    <span class="chart-mode-switch"><button class="selected" data-chart-type="candle">CANDLE</button><button data-chart-type="line">LINE</button></span>
                </div>
                <svg id="priceChart" class="chart" viewBox="0 0 720 260" preserveAspectRatio="none" role="img" aria-label="Bitcoin market price chart">
                    <text class="chart-label" x="0" y="130">Loading live BTC / USDT chart…</text>
                </svg>
                <div class="chart-footer">
                    <span>24h volume <b class="mono" id="marketVolume">—</b></span>
                    <span>24h high <b class="mono" id="marketHigh">—</b></span>
                    <span class="mono" id="dataSource">LIVE · BINANCE</span>
                </div>
            </div>

            <aside class="swap-pane">
                <span class="eyebrow">Live converter</span><h2>Build your exchange.</h2>
                <p>Live Binance reference pricing for the selected token pair.</p>
                <div class="swap-box">
                    <div class="swap-top"><span>You pay</span><span>Balance: —</span></div>
                    <div class="swap-input"><input id="payAmount" type="number" value="0.05" min="0" step="0.01" aria-label="Amount to exchange"><label class="asset"><i id="payIcon">₿</i><select id="payAsset" aria-label="Asset to pay"></select></label></div>
                </div>
                <div class="swap-down">↓</div>
                <div class="swap-box receive">
                    <div class="swap-top"><span>You receive</span><span>Balance: —</span></div>
                    <div class="swap-input"><input id="receiveAmount" type="text" value="—" readonly aria-label="Estimated amount received"><label class="asset"><i id="receiveIcon">$</i><select id="receiveAsset" aria-label="Asset to receive"></select></label></div>
                </div>
                @auth
                    <div class="receive-address-label"><span>Your connected receive wallet</span><span id="receiveNetworkHint">Ethereum (ERC-20) for USDT</span></div>
                    <div class="receive-address" id="receiveAddress" aria-live="polite"></div>
                @endauth
                <div class="estimate">
                    <div><span>Rate</span><strong id="swapRate">Loading live rate…</strong></div>
                    <div><span>24h change</span><strong id="swapChange">—</strong></div>
                    <div><span>24h volume</span><strong id="swapVolume">—</strong></div>
                    <div><span>Network fee</span><strong>Not included</strong></div>
                    <div><span>Price impact</span><strong>0.00%</strong></div>
                </div>
                @auth
                    <button class="btn btn-acid" data-swap>Create swap order</button>
                    <p class="rate-note" id="swapActionStatus">Your connected wallet will receive the output token.</p>
                    <section class="deposit-instructions" id="depositInstructions" hidden aria-live="polite"></section>
                @else
                    <button class="btn btn-acid" data-wallet>Connect wallet to swap</button>
                    <p class="rate-note">Connect a wallet to continue with this live quote.</p>
                @endauth
            </aside>
        </section>

        <section class="section" id="markets">
            <div class="section-head">
                <div><span class="eyebrow">Live market overview</span><h2>Markets at a glance.</h2></div>
                <a class="text-link" href="{{ route('markets') }}">View all markets ↗</a>
            </div>
            <div class="market-grid">
                @foreach (['BTC', 'SOL', 'ETH', 'TRX', 'AVAX', 'XRP'] as $asset)
                    <a class="market-card" data-market-card="{{ $asset }}" href="{{ url('/') }}?asset={{ $asset }}#swap" aria-label="Convert {{ $asset }}">
                        <div class="top"><span class="mini-icon">{{ substr($asset, 0, 1) }}</span><span class="mono" data-card-change>—</span></div>
                        <h3 data-card-name>{{ $asset }}</h3><span class="symbol">{{ $asset }} / USDT</span><strong data-card-price>Loading…</strong>
                        <svg class="mini-line" viewBox="0 0 150 32" preserveAspectRatio="none"><path data-card-line d="M0 25 L150 8"/></svg>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="why" id="learn">
            <div><span class="eyebrow">Built for a thoughtful first step</span><h2>Less noise.<br>More signal.</h2></div>
            <div class="features">
                <div class="feature"><span class="number">01</span><b>See the whole picture</b><p>One simple view for prices, movements, and assets that matter to you.</p></div>
                <div class="feature"><span class="number">02</span><b>Make moves with context</b><p>Compare two different assets with an up-to-date market reference before you continue.</p></div>
                <div class="feature"><span class="number">03</span><b>Your keys stay yours</b><p>Wallet connection will always ask for permission. No hidden access, ever.</p></div>
            </div>
        </section>

        <section class="trust-section">
            <article class="trust-card dark"><span class="eyebrow eyebrow-acid">Wallet access</span><h2>Your keys stay yours.</h2><p>FoomEx verifies wallet ownership through a signature request. Your private key stays inside your wallet application.</p><div class="trust-list"><span>NO PRIVATE<br>KEY ACCESS</span><span>WALLET<br>SIGNATURE LOGIN</span></div></article>
            <article class="trust-card"><span class="eyebrow">About Foom Exchange</span><h2>Built for informed decisions.</h2><p>FoomEx puts live market context in one focused interface. The design favors transparent pricing, straightforward language, and clear product states.</p><div class="trust-list"><span>MARKET DATA<br>FROM BINANCE</span><span>LIVE QUOTES<br>EVERY 30 SEC</span></div></article>
        </section>
        <section class="faq-section" id="faq">
            <div><span class="eyebrow">Frequently asked questions</span><h2>Everything you need to know about FoomEx.</h2></div>
            <div class="faq-list">
                <details open><summary>Is FoomEx secure and trustworthy?<span>+</span></summary><p>FoomEx uses wallet signatures to verify ownership and never asks for your seed phrase or private key. Market references come from Binance Spot, while you remain in control of your connected wallet.</p></details>
                <details><summary>What fees do I need to pay?<span>+</span></summary><p>The displayed market quote does not include network or provider fees. Always review the final route, network cost, and quote before confirming any on-chain action.</p></details>
                <details><summary>Which wallets can I connect?<span>+</span></summary><p>OKX Wallet, Phantom, Trust Wallet, and WalletConnect are available. Wallet support depends on the network and token pair you choose.</p></details>
                <details><summary>Why can’t I exchange a token for itself?<span>+</span></summary><p>An exchange needs two different assets. FoomEx automatically keeps the pay and receive token selections different so the quote remains meaningful.</p></details>
                <details><summary>How often does market data update?<span>+</span></summary><p>Prices, 24-hour change, volume, high, low, and chart candles are refreshed from Binance Spot every 30 seconds.</p></details>
            </div>
        </section>
        <section class="trust-section" id="contact">
            <article class="trust-card"><span class="eyebrow">Contact</span><h2>Questions about FoomEx?</h2><p>For partnerships, product feedback, account access, or market-data support, contact our team.</p><a class="btn btn-outline" href="https://mail.google.com/mail/?view=cm&amp;fs=1&amp;to=hellofoomex%40gmail.com" target="_blank" rel="noopener noreferrer">hellofoomex@gmail.com ↗</a></article>
            <article class="trust-card dark"><span class="eyebrow eyebrow-acid">Market disclosure</span><h2>Live data, clear context.</h2><p>Prices, volume, 24-hour range, and candles are sourced from Binance Spot. Final execution conditions may differ by route and network.</p><div class="trust-list"><span>BINANCE<br>SPOT MARKET</span><span>UPDATED<br>EVERY 30 SEC</span></div></article>
        </section>
    </main>

    <x-foomex.footer />
    <x-foomex.wallet-modal />
    <script type="module" src="{{ asset('js/foomex-market.js') }}"></script>
    <script type="module" src="{{ asset('js/wallet-auth.js') }}"></script>
</body>
</html>
