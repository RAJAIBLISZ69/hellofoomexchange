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

    public function test_an_authenticated_user_can_create_a_real_deposit_order(): void
    {
        $marketService = Mockery::mock(BinanceMarketService::class);
        $marketService->shouldReceive('featuredMarkets')->once()->andReturn(new Collection([
            ['symbol' => 'BTC', 'price' => 80000.0],
            ['symbol' => 'ETH', 'price' => 2000.0],
            ['symbol' => 'SOL', 'price' => 100.0],
            ['symbol' => 'TRX', 'price' => 0.25],
            ['symbol' => 'AVAX', 'price' => 20.0],
            ['symbol' => 'XRP', 'price' => 1.0],
        ]));
        $this->app->instance(BinanceMarketService::class, $marketService);

        $user = User::factory()->create();
        Wallet::create([
            'user_id' => $user->id,
            'chain' => 'evm',
            'address' => '0x3e50a414a9f8f8eece73ed7e1482b7d3698f2220',
            'provider' => 'trust',
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($user)->postJson(route('swap-orders.store'), [
            'pay_asset' => 'BTC',
            'receive_asset' => 'USDT',
            'pay_amount' => '0.05',
        ])->assertCreated();

        $response->assertJsonPath('order.status', 'awaiting_deposit')
            ->assertJsonPath('order.deposit_network', 'Bitcoin')
            ->assertJsonPath('order.deposit_address', 'bc1pm7jr2k5yeqyf7ycayfezvd8hvx5r8hvkl7wwv3dgav7rarg3wfpq94nnva');

        $this->assertDatabaseHas('swap_orders', [
            'pay_asset' => 'BTC',
            'receive_asset' => 'USDT',
            'status' => 'awaiting_deposit',
            'receive_address' => '0x3e50a414a9f8f8eece73ed7e1482b7d3698f2220',
        ]);

        $transactionHash = str_repeat('a', 64);
        $this->actingAs($user)->postJson(route('swap-orders.transaction', $response->json('order.id')), [
            'transaction_hash' => $transactionHash,
        ])->assertOk()->assertJsonPath('status', 'deposit_submitted');

        $this->assertDatabaseHas('swap_orders', [
            'deposit_transaction_hash' => $transactionHash,
            'status' => 'deposit_submitted',
        ]);

        $secondOrder = SwapOrder::create([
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

        $this->actingAs($user)->postJson(route('swap-orders.transaction', $secondOrder->public_id), [
            'transaction_hash' => '0x'.strtoupper($transactionHash),
        ])->assertUnprocessable()->assertJsonValidationErrors('transaction_hash');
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
