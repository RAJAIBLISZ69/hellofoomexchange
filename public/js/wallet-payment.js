const EVM_CHAINS = {
    ETH: '0x1',
    AVAX: '0xa86a',
};

const toAtomicUnits = (amount, decimals) => {
    const [whole = '0', fraction = ''] = String(amount).split('.');
    const normalizedFraction = `${fraction}${'0'.repeat(decimals)}`.slice(0, decimals);
    return BigInt(whole) * (10n ** BigInt(decimals)) + BigInt(normalizedFraction || 0);
};

const trustProvider = () => {
    const providers = window.ethereum?.providers ?? [];
    return window.trustwallet?.ethereum
        ?? window.trustwallet
        ?? providers.find(provider => provider.isTrust || provider.isTrustWallet)
        ?? null;
};

const okxEvmProvider = () => window.okxwallet?.ethereum ?? window.okxwallet ?? null;

const evmPayment = async (provider, order) => {
    const chainId = EVM_CHAINS[order.pay_asset];
    if (!provider || !chainId) throw new Error('This connected wallet cannot send the selected asset directly.');

    const [from] = await provider.request({ method: 'eth_requestAccounts' });
    const currentChain = await provider.request({ method: 'eth_chainId' });
    if (currentChain.toLowerCase() !== chainId) {
        await provider.request({ method: 'wallet_switchEthereumChain', params: [{ chainId }] });
    }

    return provider.request({
        method: 'eth_sendTransaction',
        params: [{
            from,
            to: order.deposit_address,
            value: `0x${toAtomicUnits(order.pay_amount, 18).toString(16)}`,
        }],
    });
};

const bitcoinPayment = async order => {
    const provider = window.okxwallet?.bitcoin;
    if (!provider?.sendBitcoin) throw new Error('OKX Wallet with Bitcoin support is required to pay BTC directly.');

    await provider.connect();
    const satoshis = Number(toAtomicUnits(order.pay_amount, 8));
    return provider.sendBitcoin(order.deposit_address, satoshis);
};

const solanaPayment = async (order, wallet) => {
    const provider = wallet === 'okx' ? window.okxwallet?.solana : window.phantom?.solana;
    if (!provider?.connect) throw new Error(`${paymentLabel(wallet)} with Solana support is required to pay SOL directly.`);

    const { Connection, PublicKey, SystemProgram, Transaction } = await import('https://esm.sh/@solana/web3.js@1.98.4?bundle');
    await provider.connect();
    const connection = new Connection('https://api.mainnet-beta.solana.com', 'confirmed');
    const transaction = new Transaction().add(SystemProgram.transfer({
        fromPubkey: new PublicKey(provider.publicKey.toString()),
        toPubkey: new PublicKey(order.deposit_address),
        lamports: toAtomicUnits(order.pay_amount, 9),
    }));
    transaction.feePayer = new PublicKey(provider.publicKey.toString());
    transaction.recentBlockhash = (await connection.getLatestBlockhash('finalized')).blockhash;
    const result = await provider.signAndSendTransaction(transaction);
    return result.signature;
};

const tronPayment = async order => {
    const provider = window.okxwallet?.tronLink;
    if (!provider?.tronWeb) throw new Error('OKX Wallet with TRON support is required to pay TRX directly.');

    await provider.request({ method: 'tron_requestAccounts' });
    const tronWeb = provider.tronWeb;
    const from = tronWeb.defaultAddress?.base58;
    if (!from) throw new Error('Choose a TRON account in OKX Wallet before confirming this payment.');

    const transaction = await tronWeb.transactionBuilder.sendTrx(
        order.deposit_address,
        Number(toAtomicUnits(order.pay_amount, 6)),
        from,
    );
    const signedTransaction = await tronWeb.trx.sign(transaction);
    const receipt = await tronWeb.trx.sendRawTransaction(signedTransaction);
    if (!receipt?.result || !receipt.txid) throw new Error('OKX Wallet could not broadcast the TRX payment.');
    return receipt.txid;
};

export const paymentLabel = provider => ({
    okx: 'OKX Wallet',
    trust: 'Trust Wallet',
    phantom: 'Phantom',
}[provider] ?? 'connected wallet');

export const canPayDirectly = (provider, asset) => ({
    okx: ['BTC', 'ETH', 'AVAX', 'SOL', 'TRX'],
    trust: ['ETH', 'AVAX'],
    phantom: ['SOL'],
}[provider] ?? []).includes(asset);

export async function payDeposit(order, provider) {
    if (!canPayDirectly(provider, order.pay_asset)) {
        throw new Error(`${paymentLabel(provider)} cannot pay ${order.pay_asset} directly in this flow.`);
    }

    if (order.pay_asset === 'BTC') return bitcoinPayment(order);
    if (order.pay_asset === 'SOL') return solanaPayment(order, provider);
    if (order.pay_asset === 'TRX') return tronPayment(order);
    return evmPayment(provider === 'okx' ? okxEvmProvider() : trustProvider(), order);
}
