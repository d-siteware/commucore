<?php

declare(strict_types=1);

use App\Livewire\App\Branding\Page;
use App\Models\User;
use App\Services\Accounting\DatevSettingsService;
use Database\Seeders\DatevSettingsSeeder;
use Livewire\Livewire;

describe('DATEV settings form (Branding page)', function (): void {

    it('loads defaults with empty placeholder numbers', function (): void {
        $user = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($user)
            ->test(Page::class)
            ->assertSet('datevForm.berater_nr', '')
            ->assertSet('datevForm.mandant_nr', '')
            ->assertSet('datevForm.konto_laenge', 5)
            ->assertSet('datevForm.skr', '42');
    });

    it('saves valid DATEV settings and marks the export as configured', function (): void {
        $user = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($user)
            ->test(Page::class)
            ->set('datevForm.berater_nr', '12345')
            ->set('datevForm.mandant_nr', '67890')
            ->set('datevForm.skr', '42')
            ->set('datevForm.application_info', 'CommuCore')
            ->call('saveDatev')
            ->assertHasNoErrors();

        $settings = app(DatevSettingsService::class);

        expect($settings->beraterNr())->toBe('12345')
            ->and($settings->mandantNr())->toBe('67890')
            ->and($settings->kontoLaenge())->toBe(5)
            ->and($settings->skr())->toBe('42')
            ->and($settings->isConfigured())->toBeTrue();
    });

    it('rejects charts of accounts other than SKR42', function (): void {
        $user = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($user)
            ->test(Page::class)
            ->set('datevForm.berater_nr', '12345')
            ->set('datevForm.mandant_nr', '67890')
            ->set('datevForm.skr', '49')
            ->call('saveDatev')
            ->assertHasErrors(['datevForm.skr']);
    });

    it('derives the account number length from the selected SKR', function (): void {
        $user = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($user)
            ->test(Page::class)
            ->set('datevForm.konto_laenge', 8) // manueller Eingriff wird beim Speichern überschrieben
            ->set('datevForm.berater_nr', '12345')
            ->set('datevForm.mandant_nr', '67890')
            ->call('saveDatev')
            ->assertHasNoErrors()
            ->assertSet('datevForm.konto_laenge', 5);

        expect(app(DatevSettingsService::class)->kontoLaenge())->toBe(5);
    });

    it('preserves a deliberately configured mandate account length above five when saving the form', function (): void {
        $settings = app(DatevSettingsService::class);
        $settings->setKontoLaenge(6);
        $user = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($user)
            ->test(Page::class)
            ->set('datevForm.berater_nr', '12345')
            ->set('datevForm.mandant_nr', '67890')
            ->call('saveDatev')
            ->assertHasNoErrors()
            ->assertSet('datevForm.konto_laenge', 6);

        expect($settings->kontoLaenge())->toBe(6);
    });

    it('seeds the SKR42 default without overwriting an existing mandate account length', function (): void {
        $seeder = new DatevSettingsSeeder;
        $settings = app(DatevSettingsService::class);

        $seeder->run();
        expect($settings->kontoLaenge())->toBe(5);

        $settings->setKontoLaenge(6);
        $seeder->run();

        expect($settings->kontoLaenge())->toBe(6);
    });

    it('corrects a legacy four-digit SKR42 default and preserves configured lengths', function (): void {
        $settings = app(DatevSettingsService::class);
        $settings->setKontoLaenge(4);
        expect($settings->kontoLaenge())->toBe(4);

        $migration = require database_path('migrations/2026_12_23_000001_correct_datev_skr42_account_length.php');
        $migration->up();

        expect($settings->kontoLaenge())->toBe(5);

        $settings->setKontoLaenge(6);
        $migration->up();
        expect($settings->kontoLaenge())->toBe(6);

        $settings->setSkr('49');
        $settings->setKontoLaenge(4);
        $migration->up();
        expect($settings->kontoLaenge())->toBe(4);
    });

    it('rejects invalid Beraternummer and Mandantennummer', function (): void {
        $user = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($user)
            ->test(Page::class)
            ->set('datevForm.berater_nr', '999')      // < 1001
            ->set('datevForm.mandant_nr', '123456')   // > 99999
            ->call('saveDatev')
            ->assertHasErrors(['datevForm.berater_nr', 'datevForm.mandant_nr']);
    });

    it('requires Beraternummer and Mandantennummer', function (): void {
        $user = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($user)
            ->test(Page::class)
            ->set('datevForm.berater_nr', '')
            ->set('datevForm.mandant_nr', '')
            ->call('saveDatev')
            ->assertHasErrors(['datevForm.berater_nr', 'datevForm.mandant_nr']);
    });

    it('loads stored numbers into the form once configured', function (): void {
        $settings = app(DatevSettingsService::class);
        $settings->setBeraterNr('4711');
        $settings->setMandantNr('42');

        $user = User::factory()->create(['is_admin' => true]);

        Livewire::actingAs($user)
            ->test(Page::class)
            ->assertSet('datevForm.berater_nr', '4711')
            ->assertSet('datevForm.mandant_nr', '42');
    });

});
