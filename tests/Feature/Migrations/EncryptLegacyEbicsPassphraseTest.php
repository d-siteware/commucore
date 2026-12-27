<?php

declare(strict_types=1);

use App\Services\Sepa\SepaSettingsService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('encrypts legacy plaintext EBICS passphrases and keeps unrecognized ciphertext fail-closed', function (): void {
    $settings = app(SettingsService::class);
    $settings->set('sepa.ebics_passphrase', 'legacy-plain-passphrase');

    $migration = require database_path('migrations/2026_12_26_000001_encrypt_legacy_ebics_passphrase.php');
    $migration->up();

    $storedValue = json_decode((string) DB::table('settings')
        ->where('group', 'sepa')
        ->where('key', 'ebics_passphrase')
        ->value('value'), true);

    expect($storedValue)->not->toBe('legacy-plain-passphrase')
        ->and(Crypt::decryptString($storedValue))->toBe('legacy-plain-passphrase')
        ->and(app(SepaSettingsService::class)->ebicsPassphrase())->toBe('legacy-plain-passphrase');

    $unreadableCiphertext = base64_encode(json_encode([
        'iv' => base64_encode(random_bytes(16)),
        'value' => base64_encode('ciphertext'),
        'mac' => str_repeat('0', 64),
        'tag' => '',
    ], JSON_THROW_ON_ERROR));
    $settings->set('sepa.ebics_passphrase', $unreadableCiphertext);

    $migration->up();

    expect(app(SepaSettingsService::class)->ebicsPassphrase())->toBe('');
});
