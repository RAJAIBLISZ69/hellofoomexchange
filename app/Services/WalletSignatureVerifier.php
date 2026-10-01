<?php

namespace App\Services;

use Elliptic\EC;
use kornrunner\Keccak;
use ParagonIE_Sodium_Compat;
use Throwable;
use Tuupola\Base58;

class WalletSignatureVerifier
{
    public function verify(string $chain, string $address, string $message, string $signature): bool
    {
        return match ($chain) {
            'evm' => $this->verifyEvm($address, $message, $signature),
            'solana' => $this->verifySolana($address, $message, $signature),
            default => false,
        };
    }

    private function verifyEvm(string $address, string $message, string $signature): bool
    {
        if (! preg_match('/^0x[a-fA-F0-9]{40}$/', $address) || ! preg_match('/^0x[a-fA-F0-9]{130}$/', $signature)) {
            return false;
        }

        try {
            $hash = Keccak::hash("\x19Ethereum Signed Message:\n".strlen($message).$message, 256);
            $recoveryId = hexdec(substr($signature, 130, 2)) - 27;

            if (! in_array($recoveryId, [0, 1], true)) {
                return false;
            }

            $publicKey = (new EC('secp256k1'))->recoverPubKey($hash, [
                'r' => substr($signature, 2, 64),
                's' => substr($signature, 66, 64),
            ], $recoveryId);
            $recovered = '0x'.substr(Keccak::hash(substr(hex2bin($publicKey->encode('hex')), 1), 256), 24);

            return hash_equals(strtolower($address), strtolower($recovered));
        } catch (Throwable) {
            return false;
        }
    }

    private function verifySolana(string $address, string $message, string $signature): bool
    {
        try {
            $publicKey = (new Base58(['characters' => Base58::BITCOIN]))->decode($address);
            $signatureBytes = base64_decode($signature, true);

            if ($signatureBytes === false || strlen($publicKey) !== 32 || strlen($signatureBytes) !== 64) {
                return false;
            }

            return ParagonIE_Sodium_Compat::crypto_sign_verify_detached($signatureBytes, $message, $publicKey);
        } catch (Throwable) {
            return false;
        }
    }
}
