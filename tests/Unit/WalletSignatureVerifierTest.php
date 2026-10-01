<?php

namespace Tests\Unit;

use App\Services\WalletSignatureVerifier;
use ParagonIE_Sodium_Compat;
use PHPUnit\Framework\TestCase;
use Tuupola\Base58;

class WalletSignatureVerifierTest extends TestCase
{
    public function test_it_verifies_an_evm_personal_sign_signature(): void
    {
        $verified = (new WalletSignatureVerifier)->verify(
            'evm',
            '0x5a214a45585b336a776b62a3a61dbafd39f9fa2a',
            'I like signatures',
            '0xacb175089543ac060ed48c3e25ada5ffeed6f008da9eaca3806e4acb707b9481401409ae1f5f9f290f54f29684e7bac1d79b2964e0edcb7f083bacd5fc48882e1b',
        );

        $this->assertTrue($verified);
    }

    public function test_it_verifies_a_solana_detached_signature(): void
    {
        $message = 'Sign in to FoomEx';
        $keypair = ParagonIE_Sodium_Compat::crypto_sign_seed_keypair(str_repeat("\x01", 32));
        $publicKey = ParagonIE_Sodium_Compat::crypto_sign_publickey($keypair);
        $secretKey = ParagonIE_Sodium_Compat::crypto_sign_secretkey($keypair);
        $address = (new Base58(['characters' => Base58::BITCOIN]))->encode($publicKey);
        $signature = base64_encode(ParagonIE_Sodium_Compat::crypto_sign_detached($message, $secretKey));

        $this->assertTrue((new WalletSignatureVerifier)->verify('solana', $address, $message, $signature));
        $this->assertFalse((new WalletSignatureVerifier)->verify('solana', $address, $message.'!', $signature));
    }
}
