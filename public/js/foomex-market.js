import { canPayDirectly, payDeposit, paymentLabel } from './wallet-payment.js';

(() => {
    const $ = selector => document.querySelector(selector);
    const $$ = selector => [...document.querySelectorAll(selector)];
    const assets = {
        BTC: { name: 'Bitcoin', icon: '₿', image: 'bitcoin.png', tone: 'btc' },
        SOL: { name: 'Solana', icon: 'S', image: 'solana.png', tone: 'sol' },
        ETH: { name: 'Ethereum', icon: '◆', image: 'ethereum.png', tone: 'eth' },
        TRX: { name: 'TRON', icon: 'T', image: 'tron.png', tone: 'trx' },
        AVAX: { name: 'Avalanche', icon: '▲', image: 'avalanche.png', tone: 'avax' },
        XRP: { name: 'XRP', icon: '✕', image: 'xrp.png', tone: 'xrp' },
        USDT: { name: 'Tether USD', icon: '$', image: 'usdt.svg', tone: 'usdt' },
    };
    const tradableAssets = Object.keys(assets).filter(symbol => symbol !== 'USDT');
    const receiveNetworks = {
        BTC: 'Bitcoin', ETH: 'Ethereum', SOL: 'Solana', TRX: 'TRON',
        AVAX: 'Avalanche C-Chain', XRP: 'XRP Ledger', USDT: 'Ethereum (ERC-20)',
    };
    const receiveWalletChains = { ETH: 'evm', AVAX: 'evm', USDT: 'evm', SOL: 'solana' };
    const connectedWallet = {
        address: document.body.dataset.connectedWalletAddress ?? '',
        chain: document.body.dataset.connectedWalletChain ?? '',
        provider: document.body.dataset.connectedWalletProvider ?? '',
    };
    const state = { prices: { USDT: 1 }, markets: {}, chartAsset: 'BTC', interval: '1h', chartType: 'candle', nextMiniRefreshAt: 0 };
    const requestedAsset = new URLSearchParams(window.location.search).get('asset')?.toUpperCase();
    const money = value => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: value < 1 ? 5 : 2 }).format(value);
    const number = value => new Intl.NumberFormat('en-US', { maximumFractionDigits: 8 }).format(value);
    const compact = value => new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 2 }).format(value);
    const percent = value => `${value >= 0 ? '+' : ''}${Number(value).toFixed(2)}%`;
    const iconImage = (asset, className = '') => asset.image
        ? `<img class="${className}" src="/assets/${asset.image}" alt="">`
        : asset.icon;

    function setChange(element, value, suffix = '') {
        if (!element) return;
        element.textContent = percent(value) + suffix;
        element.classList.remove('positive', 'negative');
        element.classList.add(value >= 0 ? 'positive' : 'negative');
    }

    function syncAssetOptions(changed = null) {
        const paySelect = $('#payAsset');
        const receiveSelect = $('#receiveAsset');
        if (paySelect.value === receiveSelect.value) {
            const other = Object.keys(assets).find(symbol => symbol !== (changed === 'receive' ? receiveSelect.value : paySelect.value));
            if (changed === 'receive') paySelect.value = other;
            else receiveSelect.value = other;
        }
        [...paySelect.options].forEach(option => { option.disabled = option.value === receiveSelect.value; });
        [...receiveSelect.options].forEach(option => {
            option.disabled = option.value === paySelect.value
                || (connectedWallet.chain && receiveWalletChains[option.value] !== connectedWallet.chain);
        });
    }

    function populateAssetSelectors() {
        const options = Object.entries(assets).map(([symbol, asset]) => `<option value="${symbol}">${asset.name} · ${symbol}</option>`).join('');
        $('#payAsset').innerHTML = Object.entries(assets).filter(([symbol]) => symbol !== 'USDT').map(([symbol, asset]) => `<option value="${symbol}">${asset.name} · ${symbol}</option>`).join('');
        $('#receiveAsset').innerHTML = options;
        $('#chartAsset').innerHTML = tradableAssets.map(symbol => `<option value="${symbol}">${symbol}</option>`).join('');
        const initialAsset = tradableAssets.includes(requestedAsset) ? requestedAsset : 'BTC';
        state.chartAsset = initialAsset;
        $('#payAsset').value = initialAsset;
        $('#receiveAsset').value = 'USDT';
        $('#chartAsset').value = initialAsset;
        syncAssetOptions();
        syncReceiveAddressHint();
    }

    function updateAssetBadge(select, icon) {
        const asset = assets[select.value];
        icon.innerHTML = iconImage(asset, 'asset-image');
        icon.className = asset.tone;
    }

    function updateConverter() {
        const pay = $('#payAsset').value;
        const receive = $('#receiveAsset').value;
        const rate = (state.prices[pay] ?? 0) / (state.prices[receive] ?? 1);
        const result = (Number($('#payAmount').value) || 0) * rate;
        $('#receiveAmount').value = rate ? number(result) : '—';
        $('#swapRate').textContent = rate ? `1 ${pay} = ${number(rate)} ${receive}` : 'Rate unavailable';
        const market = state.markets[pay] ?? state.markets[receive];
        if (market) {
            setChange($('#swapChange'), market.change);
            $('#swapVolume').textContent = '$' + compact(market.volume);
        }
        updateAssetBadge($('#payAsset'), $('#payIcon'));
        updateAssetBadge($('#receiveAsset'), $('#receiveIcon'));
    }

    function syncReceiveAddressHint() {
        const hint = $('#receiveNetworkHint');
        if (hint) hint.textContent = receiveNetworks[$('#receiveAsset').value];

        const destination = $('#receiveAddress');
        const action = $('[data-swap]');
        if (!destination || !action) return;

        const isCompatible = receiveWalletChains[$('#receiveAsset').value] === connectedWallet.chain;
        destination.textContent = isCompatible ? connectedWallet.address : 'Connect a compatible wallet to receive this token.';
        action.disabled = !isCompatible;
        if (!isCompatible) {
            setSwapReadyState(`Connect a ${receiveNetworks[$('#receiveAsset').value]} wallet to receive ${$('#receiveAsset').value}.`);
            $('#swapActionStatus')?.classList.remove('ready');
        }

        syncPaymentAction();
    }

    function syncPaymentAction() {
        const action = $('[data-swap]');
        if (!action) return;

        const payAsset = $('#payAsset').value;
        const receiveAsset = $('#receiveAsset').value;
        const destinationCompatible = receiveWalletChains[receiveAsset] === connectedWallet.chain;
        const paymentCompatible = canPayDirectly(connectedWallet.provider, payAsset);

        action.disabled = !destinationCompatible || !paymentCompatible;
        if (destinationCompatible && paymentCompatible) {
            action.textContent = `Confirm payment in ${paymentLabel(connectedWallet.provider)}`;
            setSwapReadyState(`Review and confirm the ${payAsset} payment in ${paymentLabel(connectedWallet.provider)}.`);
        } else if (destinationCompatible) {
            setSwapReadyState(`${paymentLabel(connectedWallet.provider)} cannot pay ${payAsset} directly. Select a supported asset.`);
            $('#swapActionStatus')?.classList.remove('ready');
        }
    }

    function lineChart(candles, y, width, height) {
        const step = width / (candles.length - 1);
        const points = candles.map((candle, index) => `${index * step},${y(candle.close)}`);
        const line = `M${points.join(' L')}`;
        return `<defs><linearGradient id="lineFade" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#d7fa55" stop-opacity=".55"/><stop offset="1" stop-color="#d7fa55" stop-opacity="0"/></linearGradient></defs><path class="chart-area" d="${line} L${width},${height} L0,${height} Z"/><path class="chart-line" d="${line}"/>`;
    }

    function candleChart(candles, y, width) {
        const step = width / candles.length;
        const bodyWidth = Math.max(3, step * .55);
        return candles.map((candle, index) => {
            const x = index * step + step / 2;
            const tone = candle.close >= candle.open ? 'candle-up' : 'candle-down';
            const top = Math.min(y(candle.open), y(candle.close));
            const body = Math.max(2, Math.abs(y(candle.open) - y(candle.close)));
            return `<line class="${tone}" x1="${x}" y1="${y(candle.high)}" x2="${x}" y2="${y(candle.low)}"/><rect class="${tone}" x="${x - bodyWidth / 2}" y="${top}" width="${bodyWidth}" height="${body}"/>`;
        }).join('');
    }

    function drawChart(candles) {
        const chart = $('#priceChart');
        const plotWidth = 610;
        const height = 225;
        const padding = 14;
        const values = candles.flatMap(({ high, low }) => [high, low]);
        const min = Math.min(...values);
        const max = Math.max(...values);
        const range = max - min || 1;
        const y = value => height - padding - ((value - min) / range) * (height - padding * 2);
        const grid = [32, 78, 124, 170, 216].map(line => `<line class="gridline" x1="0" y1="${line}" x2="${plotWidth}" y2="${line}"/>`).join('');
        const series = state.chartType === 'line' ? lineChart(candles, y, plotWidth, height) : candleChart(candles, y, plotWidth);
        const lastY = y(candles.at(-1).close);
        const tagY = Math.max(5, lastY - 10);
        chart.innerHTML = `${grid}${series}<line class="price-line" x1="0" y1="${lastY}" x2="610" y2="${lastY}"/><line class="live-divider" x1="625" y1="14" x2="625" y2="225"/><circle class="live-dot" cx="638" cy="${lastY}" r="3"/><rect class="live-tag" x="650" y="${tagY}" width="64" height="18"/><text x="657" y="${Math.max(17, lastY + 3)}" class="live-text">LIVE</text><text class="chart-label" x="0" y="255">48 PERIODS</text><text class="chart-label" x="478" y="255">BINANCE SPOT</text>`;
    }

    function renderChartMarket(data) {
        const asset = assets[data.symbol];
        $('#chartAssetName').textContent = asset.name;
        $('#chartPair').textContent = data.pair;
        $('.coin-icon').innerHTML = iconImage(asset, 'coin-image');
        $('.coin-icon').className = `coin-icon ${asset.tone}`;
        $('#marketPrice').textContent = money(data.price);
        setChange($('#marketChange'), data.change, ' · 24h');
        $('#marketVolume').textContent = '$' + compact(data.volume);
        $('#marketHigh').textContent = money(data.high);
        $('#rangeValue').textContent = `${money(data.low)} — ${money(data.high)}`;
        $('#rangeLow').textContent = `${data.symbol} 24h range · ${percent(data.change)}`;
        $('#marketStatus').textContent = `LIVE DATA · BINANCE · ${new Date(data.updated_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
        $('#dataSource').textContent = 'LIVE · BINANCE';
        drawChart(data.candles);
    }

    async function loadChart() {
        $('#dataSource').textContent = 'UPDATING…';
        try {
            const response = await fetch(`${document.body.dataset.marketUrl}/${state.chartAsset}?interval=${state.interval}`);
            if (!response.ok) throw new Error();
            renderChartMarket(await response.json());
        } catch {
            $('#dataSource').textContent = 'DATA UNAVAILABLE';
            $('#marketStatus').textContent = 'RETRYING MARKET DATA';
        }
    }

    function miniPath(candles) {
        const closes = candles.map(candle => candle.close);
        const low = Math.min(...closes);
        const high = Math.max(...closes);
        const range = high - low || 1;
        return closes.map((close, index) => {
            const x = (index / (closes.length - 1)) * 150;
            const y = 28 - ((close - low) / range) * 23;
            return `${index ? 'L' : 'M'}${x.toFixed(2)} ${y.toFixed(2)}`;
        }).join(' ');
    }

    function renderMiniChart(data) {
        const card = document.querySelector(`[data-market-card="${data.symbol}"]`);
        if (!card) return;
        const path = card.querySelector('[data-card-line]');
        path.setAttribute('d', miniPath(data.candles));
        path.classList.toggle('down', data.candles.at(-1).close < data.candles[0].close);
    }

    async function loadMiniCharts() {
        try {
            const response = await fetch(document.body.dataset.miniMarketsUrl);
            if (!response.ok) throw new Error();
            (await response.json()).forEach(renderMiniChart);
        } catch {
            // Preserve the existing series when Binance is temporarily unavailable.
        }
    }

    function renderCards(markets) {
        markets.forEach(market => {
            const card = document.querySelector(`[data-market-card="${market.symbol}"]`);
            if (!card) return;
            const asset = assets[market.symbol];
            const icon = card.querySelector('.mini-icon');
            icon.innerHTML = iconImage(asset, 'mini-image');
            icon.className = `mini-icon ${asset.tone}`;
            card.querySelector('[data-card-name]').textContent = asset.name;
            card.querySelector('[data-card-price]').textContent = money(market.price);
            setChange(card.querySelector('[data-card-change]'), market.change);
        });
    }

    function marketTicker(market) {
        const asset = assets[market.symbol];
        return `<span class="ticker"><span class="ticker-icon ${asset.tone}">${iconImage(asset, 'ticker-image')}</span><b>${asset.name}</b><span>${market.symbol} / USDT</span><strong>${money(market.price)}</strong><em class="${market.change >= 0 ? 'positive' : 'negative'}">${percent(market.change)}</em></span>`;
    }

    function renderTape(markets) {
        const items = markets.map(marketTicker).join('');
        $('#marketTape').innerHTML = `<span class="tape-group">${items}</span><span class="tape-group" aria-hidden="true">${items}</span>`;
    }

    async function loadMarkets() {
        try {
            const response = await fetch(document.body.dataset.featuredUrl);
            if (!response.ok) throw new Error();
            const markets = await response.json();
            markets.sort((left, right) => tradableAssets.indexOf(left.symbol) - tradableAssets.indexOf(right.symbol));
            markets.forEach(market => {
                state.markets[market.symbol] = market;
                state.prices[market.symbol] = market.price;
            });
            renderTape(markets);
            renderCards(markets);
            updateConverter();
            if (Date.now() >= state.nextMiniRefreshAt) {
                state.nextMiniRefreshAt = Date.now() + 60_000;
                loadMiniCharts();
            }
        } catch {
            $('#swapRate').textContent = 'Rate unavailable';
        }
    }

    function syncChartToConverter(changed) {
        syncAssetOptions(changed);
        const selected = $('#payAsset').value === 'USDT' ? $('#receiveAsset').value : $('#payAsset').value;
        if (selected !== 'USDT' && selected !== state.chartAsset) {
            state.chartAsset = selected;
            $('#chartAsset').value = selected;
            history.replaceState({}, '', `?asset=${encodeURIComponent(selected)}#swap`);
            loadChart();
        }
        updateConverter();
        syncPaymentAction();
    }

    function setSwapReadyState(message = null) {
        const status = $('#swapActionStatus');
        if (!status) return;
        status.textContent = message ?? `Live ${$('#payAsset').value} → ${$('#receiveAsset').value} quote is ready for order creation.`;
        status.classList.add('ready');
    }

    function formatAmount(value) {
        return new Intl.NumberFormat('en-US', { maximumFractionDigits: 8 }).format(Number(value));
    }

    function renderDepositInstructions(order) {
        const instructions = $('#depositInstructions');
        if (!instructions) return;
        const expires = new Date(order.quote_expires_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        instructions.hidden = false;
        instructions.innerHTML = `<span class="eyebrow">Order created · payment confirmation required</span><h3>Confirm exactly ${formatAmount(order.pay_amount)} ${order.pay_asset}</h3><p>Your wallet will open a payment request for the <b>${order.deposit_network}</b> network before ${expires}. Do not send funds manually outside this request.</p><small>Order ${order.id.slice(0, 8)} · Expected receive: ${formatAmount(order.expected_receive_amount)} ${order.receive_asset}</small>`;
    }

    async function createSwapOrder() {
        const receiveAsset = $('#receiveAsset').value;
        if (receiveWalletChains[receiveAsset] !== connectedWallet.chain) {
            setSwapReadyState(`Connect a compatible wallet to receive ${receiveAsset}.`);
            return;
        }
        const button = $('[data-swap]');
        let createdOrder = null;
        let transactionHash = null;
        button.disabled = true;
        button.textContent = 'Creating order…';
        try {
            const response = await fetch(document.body.dataset.swapOrderUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify({
                    pay_asset: $('#payAsset').value,
                    receive_asset: receiveAsset,
                    pay_amount: $('#payAmount').value,
                }),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const error = data.message ?? Object.values(data.errors ?? {}).flat()[0] ?? 'Unable to create the swap order.';
                throw new Error(error);
            }
            createdOrder = data.order;
            renderDepositInstructions(createdOrder);
            button.textContent = `Confirm in ${paymentLabel(connectedWallet.provider)}…`;
            setSwapReadyState(`Confirm ${data.order.pay_amount} ${data.order.pay_asset} in your wallet.`);

            transactionHash = await payDeposit(createdOrder, connectedWallet.provider);
            const transactionUrl = document.body.dataset.swapTransactionUrl.replace('__ORDER__', createdOrder.id);
            const transactionResponse = await fetch(transactionUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify({ transaction_hash: transactionHash }),
            });
            const transactionData = await transactionResponse.json().catch(() => ({}));
            if (!transactionResponse.ok) throw new Error(transactionData.message ?? 'Transaction was sent but could not be submitted to FoomEx.');

            setSwapReadyState('Payment submitted. Waiting for blockchain confirmation before payout.');
            button.textContent = 'Payment submitted';
        } catch (error) {
            const message = transactionHash
                ? `Payment was sent (${transactionHash}), but FoomEx could not record it. Contact support with this transaction hash.`
                : createdOrder
                    ? `Order ${createdOrder.id.slice(0, 8)} was created, but the wallet payment was not confirmed.`
                    : error.message || 'Payment was not confirmed.';
            setSwapReadyState(message);
            $('#swapActionStatus')?.classList.remove('ready');
            button.disabled = false;
            syncPaymentAction();
        }
    }

    populateAssetSelectors();
    $('#payAmount').addEventListener('input', updateConverter);
    $('#payAsset').addEventListener('change', () => {
        syncChartToConverter('pay');
        syncPaymentAction();
    });
    $('#receiveAsset').addEventListener('change', () => {
        syncChartToConverter('receive');
        syncReceiveAddressHint();
    });
    $('#chartAsset').addEventListener('change', event => {
        state.chartAsset = event.target.value;
        loadChart();
    });
    $$('[data-interval]').forEach(button => button.addEventListener('click', () => {
        $$('[data-interval]').forEach(tab => tab.classList.remove('selected'));
        button.classList.add('selected');
        state.interval = button.dataset.interval;
        loadChart();
    }));
    $$('[data-chart-type]').forEach(button => button.addEventListener('click', () => {
        $$('[data-chart-type]').forEach(tab => tab.classList.remove('selected'));
        button.classList.add('selected');
        state.chartType = button.dataset.chartType;
        loadChart();
    }));
    $('[data-swap]')?.addEventListener('click', createSwapOrder);

    loadMarkets();
    loadChart();
    setInterval(() => {
        loadMarkets();
        loadChart();
    }, 30000);
})();
