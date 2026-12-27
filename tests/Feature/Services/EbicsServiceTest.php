<?php

declare(strict_types=1);

use App\Services\Sepa\EbicsService;
use App\Services\Sepa\SepaSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('stores the EBICS keyring with owner-only permissions', function (): void {
    $originalStoragePath = app()->storagePath();
    $temporaryStoragePath = sys_get_temp_dir().'/commucore-ebics-'.Str::uuid();
    app()->useStoragePath($temporaryStoragePath);

    try {
        $settings = app(SepaSettingsService::class);
        $settings->setEbicsHost('https://ebics.bank.de');
        $settings->setEbicsHostId('HOSTID');
        $settings->setEbicsPartnerId('PARTNER01');
        $settings->setEbicsUserId('USER001');
        $settings->setEbicsPassphrase('test-passphrase');

        $service = new EbicsService($settings);
        $service->initialize();

        $keyringPath = $service->keyringPath();

        expect(fileperms(dirname($keyringPath)) & 0777)->toBe(0700)
            ->and(fileperms($keyringPath) & 0777)->toBe(0600);
    } finally {
        File::deleteDirectory($temporaryStoragePath);
        app()->useStoragePath($originalStoragePath);
    }
});
