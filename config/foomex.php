<?php

return [
    'deposit_addresses' => [
        'BTC' => ['address' => 'bc1pm7jr2k5yeqyf7ycayfezvd8hvx5r8hvkl7wwv3dgav7rarg3wfpq94nnva', 'network' => 'Bitcoin'],
        'ETH' => ['address' => '0x3e50a414a9f8f8eece73ed7e1482b7d3698f2220', 'network' => 'Ethereum'],
        'SOL' => ['address' => 'FkmdH3PjWxqTuFMPcgxxmpvfHAELERdeMT4TD8uwKsFh', 'network' => 'Solana'],
        'TRX' => ['address' => 'TSq6QU5Re6rbrwTNgah9q7JsPLfGHy9yP8', 'network' => 'TRON'],
        'AVAX' => ['address' => '0x3e50a414a9f8f8eece73ed7e1482b7d3698f2220', 'network' => 'Avalanche C-Chain'],
        'XRP' => ['address' => 'rUapWui8vLFXgvx822ba58TmACJo6odi4z', 'network' => 'XRP Ledger'],
    ],

    'receive_networks' => [
        'BTC' => 'Bitcoin',
        'ETH' => 'Ethereum',
        'SOL' => 'Solana',
        'TRX' => 'TRON',
        'AVAX' => 'Avalanche C-Chain',
        'XRP' => 'XRP Ledger',
        'USDT' => 'Ethereum (ERC-20)',
    ],

    // A connected wallet can only be used as the payout destination on networks
    // it actually supports. Add more entries when their wallet integrations are
    // implemented and signature-verified.
    'receive_wallet_chains' => [
        'ETH' => 'evm',
        'AVAX' => 'evm',
        'USDT' => 'evm',
        'SOL' => 'solana',
    ],

    'quote_lifetime_minutes' => 10,
];
