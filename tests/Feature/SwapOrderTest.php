<?php

namespace Tests\Feature;

use App\Models\SwapOrder;
use App\Models\User;
use App\Models\Wallet;
use App\Services\BinanceMarketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class SwapOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_swap_order_creation_is_disabled_until_deposits_can_be_attributed_and_verified(): void
    {
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'chain' => 'evm',
            'address' => '0x3e50a414a9f8f8eece73ed7e1482b7d3698f2220',
            'provider' => 'trust',
            'verified_at' => now(),
        ]);

        $this->actingAs($user)->postJson(route('swap-orders.store'), [
            'pay_asset' => 'BTC',
            'receive_asset' => 'USDT',
            'pay_amount' => '0.05',
        ])->assertStatus(503)
            ->assertJsonPath('message', 'Swap deposits are temporarily disabled until deposit attribution and blockchain verification are available.');

        $this->assertDatabaseCount('swap_orders', 0);
    }

    public function test_a_swap_order_rejects_the_same_token_pair(): void
    {
        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'chain' => 'evm',
            'address' => '0x3e50a414a9f8f8eece73ed7e1482b7d3698f2220',
            'provider' => 'trust',
            'verified_at' => now(),
        ]);

        $this->actingAs($user)->postJson(route('swap-orders.store'), [
            'pay_asset' => 'BTC',
            'receive_asset' => 'BTC',
            'pay_amount' => '0.05',
        ])->assertUnprocessable()->assertJsonValidationErrors('receive_asset');
    }

    public function test_a_deposit_transaction_hash_cannot_be_reused_for_another_order(): void
    {
        $user = User::factory()->create();
        $orders = collect();

        foreach (range(1, 2) as $index) {
            $orders->push(SwapOrder::create([
                'public_id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'pay_asset' => 'BTC',
                'receive_asset' => 'USDT',
                'pay_amount' => '0.05',
                'expected_receive_amount' => '4000.000000000000000000',
                'quoted_rate' => '80000.000000000000000000',
                'deposit_address' => 'bc1pm7jr2k5yeqyf7ycayfezvd8hvx5r8hvkl7wwv3dgav7rarg3wfpq94nnva',
                'deposit_network' => 'Bitcoin',
                'receive_address' => '0x3e50a414a9f8f8eece73ed7e1482b7d3698f2220',
                'receive_network' => 'Ethereum (ERC-20)',
                'status' => 'awaiting_deposit',
                'quote_expires_at' => now()->addMinutes(10),
            ]));
        }

        $transactionHash = str_repeat('b', 64);

        $this->actingAs($user)->postJson(route('swap-orders.transaction', $orders[0]->public_id), [
            'transaction_hash' => $transactionHash,
        ])->assertOk();

        $this->actingAs($user)->postJson(route('swap-orders.transaction', $orders[1]->public_id), [
            'transaction_hash' => strtoupper($transactionHash),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('transaction_hash');
    }

    public function test_a_bitcoin_deposit_rejects_a_non_hex_transaction_hash(): void
    {
        $user = User::factory()->create();
        $order = SwapOrder::create([
            'public_id' => (string) Str::uuid(),
            'user_id' => $user->id,
            'pay_asset' => 'BTC',
            'receive_asset' => 'USDT',
            'pay_amount' => '0.05',
            'expected_receive_amount' => '4000.000000000000000000',
            'quoted_rate' => '80000.000000000000000000',
            'deposit_address' => 'bc1pm7jr2k5yeqyf7ycayfezvd8hvx5r8hvkl7wwv3dgav7rarg3wfpq94nnva',
            'deposit_network' => 'Bitcoin',
            'receive_address' => '0x3e50a414a9f8f8eece73ed7e1482b7d3698f2220',
            'receive_network' => 'Ethereum (ERC-20)',
            'status' => 'awaiting_deposit',
            'quote_expires_at' => now()->addMinutes(10),
        ]);

        $this->actingAs($user)->postJson(route('swap-orders.transaction', $order->public_id), [
            'transaction_hash' => str_repeat('z', 64),
        ])->assertUnprocessable()->assertJsonPath('message', 'The transaction hash format does not match the deposit network.');
    }
}
