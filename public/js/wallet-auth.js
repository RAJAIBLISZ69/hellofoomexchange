const modal = document.getElementById('walletModal');

if (modal) {
    const status = document.getElementById('modalState');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const {
        walletChallengeUrl: challengeUrl,
        walletVerifyUrl: verifyUrl,
        walletLogoutUrl: logoutUrl,
        walletconnectProjectId: projectId,
    } = document.body.dataset;

    const showStatus = (message, error = false) => {
        status.textContent = message;
        status.classList.toggle('error', error);
        status.classList.add('show');
    };

    const post = async (url, payload = {}) => {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(payload),
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(data.message || 'Request failed. Please try again.');
        return data;
    };

    const authenticateEvm = async (provider, walletName) => {
        const [address] = await provider.request({ method: 'eth_requestAccounts' });
        const { message } = await post(challengeUrl, { address, chain: 'evm' });
        showStatus('Confirm the sign-in message in your wallet…');
        const signature = await provider.request({
            method: 'personal_sign',
            params: [message, address],
        });
        return post(verifyUrl, { address, chain: 'evm', provider: walletName, signature });
    };

    const authenticatePhantom = async () => {
        const provider = window.phantom?.solana;
        if (!provider?.isPhantom) {
            throw new Error('Phantom extension was not found. Install Phantom and refresh this page.');
        }

        const { publicKey } = await provider.connect();
        const address = publicKey.toString();
        const { message } = await post(challengeUrl, { address, chain: 'solana' });
        showStatus('Confirm the sign-in message in Phantom…');
        const signed = await provider.signMessage(new TextEncoder().encode(message), 'utf8');
        const bytes = signed.signature ?? signed;
        const signature = btoa(String.fromCharCode(...bytes));
        return post(verifyUrl, { address, chain: 'solana', provider: 'phantom', signature });
    };

    const injectedProvider = (name) => {
        const providers = window.ethereum?.providers ?? [];
        if (name === 'trust') {
            return window.trustwallet?.ethereum
                ?? window.trustwallet
                ?? providers.find(provider => provider.isTrust || provider.isTrustWallet)
                ?? null;
        }
        if (name === 'okx') {
            return window.okxwallet?.ethereum
                ?? window.okxwallet
                ?? providers.find(provider => provider.isOkxWallet)
                ?? null;
        }
        return null;
    };

    const authenticateWalletConnect = async () => {
        if (!projectId) {
            throw new Error('WalletConnect is not configured. Add REOWN_PROJECT_ID to the server environment.');
        }

        showStatus('Loading WalletConnect…');
        const module = await import('https://esm.sh/@walletconnect/ethereum-provider@2.25.0?bundle');
        const EthereumProvider = module.default;
        const provider = await EthereumProvider.init({
            projectId,
            chains: [1],
            optionalChains: [10, 56, 137, 42161, 43114],
            showQrModal: true,
            metadata: {
                name: 'FoomEx',
                description: 'Foom Exchange market access',
                url: window.location.origin,
                icons: [],
            },
        });
        await provider.connect();
        return authenticateEvm(provider, 'walletconnect');
    };

    const connect = async (wallet) => {
        showStatus('Opening wallet…');
        let result;

        if (wallet === 'phantom') {
            result = await authenticatePhantom();
        } else if (wallet === 'walletconnect') {
            result = await authenticateWalletConnect();
        } else {
            const provider = injectedProvider(wallet);
            if (!provider) {
                throw new Error(`${wallet === 'okx' ? 'OKX Wallet' : 'Trust Wallet'} extension was not found.`);
            }
            result = await authenticateEvm(provider, wallet);
        }

        showStatus(`Signed in as ${result.user.address.slice(0, 8)}…${result.user.address.slice(-6)}`);
        setTimeout(() => window.location.reload(), 650);
    };

    const closeModal = () => {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    };

    document.querySelectorAll('[data-wallet]').forEach(button => button.addEventListener('click', () => {
        status.classList.remove('show', 'error');
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    }));

    document.getElementById('closeModal')?.addEventListener('click', closeModal);
    modal.addEventListener('click', event => {
        if (event.target === modal) closeModal();
    });

    document.querySelectorAll('[data-wallet-provider]').forEach(button => button.addEventListener('click', async () => {
        const walletButtons = document.querySelectorAll('[data-wallet-provider]');
        walletButtons.forEach(item => item.disabled = true);
        try {
            await connect(button.dataset.walletProvider);
        } catch (error) {
            showStatus(error.message, true);
        } finally {
            walletButtons.forEach(item => item.disabled = false);
        }
    }));

    document.querySelectorAll('[data-wallet-account]').forEach(button => button.addEventListener('click', async () => {
        if (!window.confirm('Sign out from FoomEx?')) return;
        await post(logoutUrl);
        window.location.reload();
    }));
}
