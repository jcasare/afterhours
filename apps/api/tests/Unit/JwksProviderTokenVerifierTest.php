<?php

use App\Domains\Identity\Enums\IdentityProvider;
use App\Domains\Identity\Federation\JwksProviderTokenVerifier;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

uses(Tests\TestCase::class);

beforeEach(function () {
    Cache::flush();
    $this->key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    $rsa = openssl_pkey_get_details($this->key)['rsa'];
    $b64 = fn (string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    $jwks = ['keys' => [['kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => 'k1', 'n' => $b64($rsa['n']), 'e' => $b64($rsa['e'])]]];

    Http::fake([
        'www.googleapis.com/*' => Http::response($jwks),
        'appleid.apple.com/*' => Http::response($jwks),
    ]);

    $this->verifier = new JwksProviderTokenVerifier([
        'google' => ['android-client'],
        'apple' => ['com.example.campus'],
    ]);

    $this->sign = function (array $claims) {
        openssl_pkey_export($this->key, $pem);

        return JWT::encode(['sub' => '1234', 'iat' => time(), 'exp' => time() + 600, ...$claims], $pem, 'RS256', 'k1');
    };
});

it('accepts a Google token for one of our clients', function () {
    $profile = $this->verifier->verify(IdentityProvider::Google, ($this->sign)([
        'iss' => 'https://accounts.google.com', 'aud' => 'android-client', 'email' => 'Ama@Gmail.com', 'email_verified' => true,
    ]));

    expect($profile->email)->toBe('ama@gmail.com')->and($profile->emailVerified)->toBeTrue();
});

it('accepts an Apple token with a matching nonce and a string email_verified', function () {
    $profile = $this->verifier->verify(IdentityProvider::Apple, ($this->sign)([
        'iss' => 'https://appleid.apple.com', 'aud' => 'com.example.campus',
        'email' => 'x@privaterelay.appleid.com', 'email_verified' => 'true', 'nonce' => hash('sha256', 'raw-nonce'),
    ]), 'raw-nonce');

    expect($profile->emailVerified)->toBeTrue();
});

it('rejects bad tokens', function (IdentityProvider $provider, array $claims, ?string $nonce = null) {
    $this->verifier->verify($provider, ($this->sign)($claims), $nonce);
})->with([
    'expired' => [IdentityProvider::Google, ['iss' => 'accounts.google.com', 'aud' => 'android-client', 'exp' => time() - 60]],
    'other audience' => [IdentityProvider::Google, ['iss' => 'accounts.google.com', 'aud' => 'someone-else']],
    'other issuer' => [IdentityProvider::Apple, ['iss' => 'https://evil.example.com', 'aud' => 'com.example.campus']],
    'google token sent as apple' => [IdentityProvider::Apple, ['iss' => 'accounts.google.com', 'aud' => 'android-client']],
    'replayed apple nonce' => [IdentityProvider::Apple, ['iss' => 'https://appleid.apple.com', 'aud' => 'com.example.campus', 'nonce' => hash('sha256', 'old')], 'new'],
])->throws(ValidationException::class);

it('rejects tokens signed with a different key', function () {
    $other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($other, $pem);
    $forged = JWT::encode(['iss' => 'https://appleid.apple.com', 'aud' => 'com.example.campus', 'sub' => '1', 'exp' => time() + 60], $pem, 'RS256', 'k1');

    $this->verifier->verify(IdentityProvider::Apple, $forged);
})->throws(ValidationException::class);
