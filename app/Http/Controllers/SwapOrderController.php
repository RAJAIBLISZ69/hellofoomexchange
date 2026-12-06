<?php

namespace App\Http\Controllers;

use App\Models\SwapOrder;
use App\Services\BinanceMarketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SwapOrderController extends Controller
{
    public function store(Request $request, BinanceMarketService $markets): JsonResponse
    {
        // Fixed deposit addresses are shared across orders, so incoming funds cannot
        // be attributed safely. Keep order creation disabled until per-order
        // attribution and independent on-chain verification are implemented.
        abort(503, 'Swap deposits are temporarily disabled until deposit attribution and blockchain verification are available.');

        $depositAddresses = config('foomex.deposit_addresses');
        $receiveNetworks = config('foomex.receive_networks');
        $receiveWalletChains = config('foomex.receive_wallet_chains');
        $data = $request->validate([
            'pay_asset' => ['required', Rule::in(array_keys($depositAddresses))],
            'receive_asset' => ['required', Rule::in(array_keys($receiveNetworks)), 'different:pay_asset'],
            'pay_amount' => ['required', 'numeric', 'gt:0', 'decimal:0,18'],
        ]);

        $walletChain = $receiveWalletChains[$data['receive_asset']] ?? null;
        abort_unless($walletChain, 422, 'This receive network is not supported by the connected wallets yet.');

        $receiveWallet = $request->user()->wallets()
            ->where('chain', $walletChain)
            ->latest('verified_at')
            ->first();

        abort_unless($receiveWallet, 422, 'Connect a compatible wallet for the token you want to receive.');
        abort_unless($this->validReceiveAddress($data['receive_asset'], $receiveWallet->address), 422, 'The connected wallet address does not match the selected receive network.');

        $marketPrices = $markets->featuredMarkets()->keyBy('symbol');
        $payPrice = $this->priceFor($data['pay_asset'], $marketPrices);
        $receivePrice = $this->priceFor($data['receive_asset'], $marketPrices);
        abort_unless($payPrice && $receivePrice, 503, 'A live quote is not available for this pair.');

        $rate = $payPrice / $receivePrice;
        $expiresAt = now()->addMinutes((int) config('foomex.quote_lifetime_minutes'));
        $deposit = $depositAddresses[$data['pay_asset']];
        $order = SwapOrder::create([
            'public_id' => (string) Str::uuid(),
            'user_id' => $request->user()->id,
            'pay_asset' => $data['pay_asset'],
            'receive_asset' => $data['receive_asset'],
            'pay_amount' => $data['pay_amount'],
            'expected_receive_amount' => $data['pay_amount'] * $rate,
            'quoted_rate' => $rate,
            'deposit_address' => $deposit['address'],
            'deposit_network' => $deposit['network'],
            'receive_address' => $receiveWallet->address,
            'receive_network' => $receiveNetworks[$data['receive_asset']],
            'status' => 'awaiting_deposit',
            'quote_expires_at' => $expiresAt,
        ]);

        return response()->json([
            'order' => [
                'id' => $order->public_id,
                'status' => $order->status,
                'pay_asset' => $order->pay_asset,
                'pay_amount' => $order->pay_amount,
                'receive_asset' => $order->receive_asset,
                'expected_receive_amount' => $order->expected_receive_amount,
                'deposit_address' => $order->deposit_address,
                'deposit_network' => $order->deposit_network,
                'quote_expires_at' => $expiresAt->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * Record a transaction reference supplied by the user.
     *
     * This does not verify that a transaction exists or that funds were received.
     * A settlement worker must independently verify the transaction on-chain and
     * wait for the required confirmations before any payout is considered.
     */
    public function submitDepositTransaction(Request $request, string $publicId): JsonResponse
    {
        $order = SwapOrder::query()
            ->where('public_id', $publicId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        abort_if($order->quote_expires_at->isPast(), 422, 'This quote has expired. Create a new order before sending funds.');
        abort_unless($order->status === 'awaiting_deposit', 422, 'This order cannot accept another deposit transaction.');

        $transactionHash = trim((string) $request->input('transaction_hash', ''));

        if (in_array($order->deposit_network, ['Ethereum', 'Avalanche C-Chain'], true)
            && preg_match('/^0x[a-fA-F0-9]{64}$/i', $transactionHash)) {
            $transactionHash = strtolower(substr($transactionHash, 2));
        } elseif (preg_match('/^[a-fA-F0-9]{64}$/', $transactionHash)) {
            $transactionHash = strtolower($transactionHash);
        }

        $data = validator(
            ['transaction_hash' => $transactionHash],
            [
                'transaction_hash' => [
                    'required',
                    'string',
                    'max:150',
                    Rule::unique('swap_orders', 'deposit_transaction_hash'),
                ],
            ]
        )->validate();

        $transactionHash = $data['transaction_hash'];
        abort_unless(
            $this->validTransactionHash($order->deposit_network, $transactionHash),
            422,
            'The transaction hash format does not match the deposit network.'
        );

        $order->update([
            'deposit_transaction_hash' => $transactionHash,
            'status' => 'deposit_submitted',
        ]);

        return response()->json([
            'status' => $order->status,
            'message' => 'Transaction submitted. Waiting for blockchain confirmation.',
        ]);
    }

    private function validTransactionHash(string $network, string $hash): bool
    {
        return match ($network) {
            'Bitcoin', 'TRON', 'XRP Ledger' => (bool) preg_match('/^[a-fA-F0-9]{64}$/', $hash),
            'Ethereum', 'Avalanche C-Chain' => (bool) preg_match('/^(0x)?[a-fA-F0-9]{64}$/', $hash),
            'Solana' => (bool) preg_match('/^[1-9A-HJ-NP-Za-km-z]{64,90}$/', $hash),
            default => false,
        };
    }

    private function priceFor(string $asset, $prices): ?float
    {
        if ($asset === 'USDT') {
            return 1.0;
        }

        return isset($prices[$asset]) ? (float) $prices[$asset]['price'] : null;
    }

    private function validReceiveAddress(string $asset, string $address): bool
    {
        return match ($asset) {
            'BTC' => (bool) preg_match('/^(bc1|[13])[a-zA-HJ-NP-Z0-9]{25,90}$/', $address),
            'ETH', 'AVAX', 'USDT' => (bool) preg_match('/^0x[a-fA-F0-9]{40}$/', $address),
            'SOL' => (bool) preg_match('/^[1-9A-HJ-NP-Za-km-z]{32,44}$/', $address),
            'TRX' => (bool) preg_match('/^T[1-9A-HJ-NP-Za-km-z]{33}$/', $address),
            'XRP' => (bool) preg_match('/^r[1-9A-HJ-NP-Za-km-z]{24,34}$/', $address),
            default => false,
        };
    }
}
