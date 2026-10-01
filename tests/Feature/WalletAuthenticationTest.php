<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use ParagonIE_Sodium_Compat;
use Tests\TestCase;
use Tuupola\Base58;

class WalletAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_solana_wallet_can_authenticate_with_a_valid_challenge_signature(): void
    {
        $keypair = ParagonIE_Sodium_Compat::crypto_sign_seed_keypair(str_repeat("\x02", 32));
        $publicKey = ParagonIE_Sodium_Compat::crypto_sign_publickey($keypair);
        $secretKey = ParagonIE_Sodium_Compat::crypto_sign_secretkey($keypair);
        $address = (new Base58(['characters' => Base58::BITCOIN]))->encode($publicKey);

        $challenge = $this->postJson(route('wallet.challenge'), [
            'address' => $address,
            'chain' => 'solana',
        ])->assertOk()->json('message');

        $signature = base64_encode(ParagonIE_Sodium_Compat::crypto_sign_detached($challenge, $secretKey));

        $this->postJson(route('wallet.verify'), [
            'address' => $address,
            'chain' => 'solana',
            'provider' => 'phantom',
            'signature' => $signature,
        ])->assertOk()->assertJsonPath('user.address', $address);

        $this->assertAuthenticated();
        $this->assertDatabaseHas('wallets', [
            'address' => $address,
            'chain' => 'solana',
            'provider' => 'phantom',
        ]);
        $this->get('/')->assertOk()
            ->assertSee('Create swap order')
            ->assertDontSee('Connect wallet to swap');
    }
}
