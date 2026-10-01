<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wallet;
use App\Services\WalletSignatureVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WalletAuthController extends Controller
{
    public function challenge(Request $request): JsonResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'max:128'],
            'chain' => ['required', Rule::in(['evm', 'solana'])],
        ]);
        $address = $this->normalizeAddress($data['chain'], $data['address']);
        $message = implode("\n", [
            'Sign in to FoomEx', '',
            "Wallet: {$address}",
            "Chain: {$data['chain']}",
            'Nonce: '.bin2hex(random_bytes(16)),
            'Issued At: '.now()->toIso8601String(), '',
            'This request will not trigger a blockchain transaction.',
        ]);

        $request->session()->put('wallet_challenge', [
            'address' => $address,
            'chain' => $data['chain'],
            'message' => $message,
            'expires_at' => now()->addMinutes(5)->timestamp,
        ]);

        return response()->json(['message' => $message]);
    }

    public function verify(Request $request, WalletSignatureVerifier $verifier): JsonResponse
    {
        $data = $request->validate([
            'address' => ['required', 'string', 'max:128'],
            'chain' => ['required', Rule::in(['evm', 'solana'])],
            'provider' => ['required', Rule::in(['trust', 'okx', 'phantom', 'walletconnect'])],
            'signature' => ['required', 'string', 'max:1024'],
        ]);
        $challenge = $request->session()->get('wallet_challenge');
        $address = $this->normalizeAddress($data['chain'], $data['address']);

        abort_unless(
            $challenge
            && $challenge['expires_at'] >= now()->timestamp
            && hash_equals($challenge['address'], $address)
            && hash_equals($challenge['chain'], $data['chain']),
            422,
            'Wallet challenge has expired. Please try again.'
        );
        abort_unless($verifier->verify($data['chain'], $address, $challenge['message'], $data['signature']), 422, 'Wallet signature could not be verified.');

        $email = $data['chain'].'+'.hash('sha256', $address).'@wallet.foomex.local';
        $user = User::firstOrCreate(['email' => $email], [
            'name' => 'FoomEx '.Str::upper(Str::substr($address, 0, 8)),
            'password' => Hash::make(Str::random(64)),
        ]);
        Wallet::updateOrCreate(['chain' => $data['chain'], 'address' => $address], [
            'user_id' => $user->id,
            'provider' => $data['provider'],
            'verified_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->forget('wallet_challenge');
        $request->session()->regenerate();

        return response()->json(['user' => ['name' => $user->name, 'address' => $address, 'chain' => $data['chain']]]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Signed out.']);
    }

    private function normalizeAddress(string $chain, string $address): string
    {
        return $chain === 'evm' ? strtolower($address) : $address;
    }
}
