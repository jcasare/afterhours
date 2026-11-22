<?php

use App\Domains\Identity\Google\JwksGoogleTokenVerifier;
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

    Http::fake(['www.googleapis.com/*' => Http::response(['keys' => [[
        'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => 'k1',
        'n' => $b64($rsa['n']), 'e' => $b64($rsa['e']),
    ]]])]);

    $this->sign = function (array $overrides = []) {
        openssl_pkey_export($this->key, $pem);

        return JWT::encode([
            'iss' => 'https://accounts.google.com',
            'aud' => 'android-client',
            'sub' => '1234',
            'email' => 'Ama@Gmail.com',
            'email_verified' => true,
            'name' => 'Ama',
            'iat' => time(),
            'exp' => time() + 600,
            ...$overrides,
        ], $pem, 'RS256', 'k1');
    };
});

it('accepts a token signed by Google for one of our clients', function () {
    $profile = (new JwksGoogleTokenVerifier(['web-client', 'android-client']))->verify(($this->sign)());

    expect($profile->subject)->toBe('1234')
        ->and($profile->email)->toBe('ama@gmail.com')
        ->and($profile->emailVerified)->toBeTrue();
});

it('rejects tokens that are expired, for another app, or from another issuer', function (array $claims) {
    (new JwksGoogleTokenVerifier(['android-client']))->verify(($this->sign)($claims));
})->with([
    'expired' => [['exp' => time() - 60]],
    'other audience' => [['aud' => 'someone-elses-app']],
    'other issuer' => [['iss' => 'https://evil.example.com']],
])->throws(ValidationException::class);

it('rejects tokens signed with a different key', function () {
    $other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($other, $pem);
    $forged = JWT::encode(['iss' => 'accounts.google.com', 'aud' => 'android-client', 'sub' => '1', 'exp' => time() + 60], $pem, 'RS256', 'k1');

    (new JwksGoogleTokenVerifier(['android-client']))->verify($forged);
})->throws(ValidationException::class);
