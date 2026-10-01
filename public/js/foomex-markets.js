(() => {
    const icons = {
        BTC: ['bitcoin.png', 'btc'], SOL: ['solana.png', 'sol'], ETH: ['ethereum.png', 'eth'],
        TRX: ['tron.png', 'trx'], AVAX: ['avalanche.png', 'avax'], XRP: ['xrp.png', 'xrp'],
    };
    const list = document.getElementById('marketRows');
    const search = document.getElementById('marketSearch');
    const endpoint = document.body.dataset.marketsUrl;
    const converterUrl = document.body.dataset.converterUrl;
    const money = (value) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: value < 1 ? 4 : 2 }).format(value);
    const compact = (value) => '$' + new Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 2 }).format(value);
    let markets = [];

    function marketRow(item) {
        const [icon, color] = icons[item.symbol] ?? [null, 'btc'];
        const direction = item.change >= 0 ? 'up' : 'down';
        return `<div class="market-row">
            <div class="market-asset"><span class="market-icon ${color}">${icon ? `<img src="/assets/${icon}" alt="">` : item.symbol[0]}</span><span>${item.symbol}<small class="market-symbol">${item.symbol} / USDT</small></span></div>
            <span class="market-value">${money(item.price)}</span>
            <span class="market-value ${direction}">${item.change >= 0 ? '+' : ''}${item.change.toFixed(2)}%</span>
            <span class="market-value">${compact(item.volume)}</span>
            <a class="trade-link" href="${converterUrl}?asset=${encodeURIComponent(item.symbol)}#swap">CONVERT ↗</a>
        </div>`;
    }

    function render(items) {
        list.innerHTML = items.map(marketRow).join('') || '<div class="market-row"><span>No asset found.</span></div>';
    }

    async function loadMarkets() {
        try {
            const response = await fetch(endpoint);
            if (!response.ok) throw new Error();
            markets = await response.json();
            render(markets);
        } catch {
            list.innerHTML = '<div class="market-row"><span>Market data is temporarily unavailable.</span></div>';
        }
    }

    search.addEventListener('input', ({ target }) => render(markets.filter(({ symbol }) => symbol.toLowerCase().includes(target.value.toLowerCase()))));
    loadMarkets();
    setInterval(loadMarkets, 30000);
})();
