<?php

declare(strict_types=1);

use App\Livewire\Accounting\SepaCollection\Index\Page as SepaCollectionPage;
use App\Livewire\App\Branding\Page as BrandingPage;
use App\Models\User;
use App\Services\Sepa\SepaSettingsService;
use Livewire\Livewire;

describe('SEPA settings security', function (): void {
    it('does not expose the stored EBICS passphrase in the Livewire form state', function (): void {
        $settings = app(SepaSettingsService::class);
        $settings->setEbicsHost('https://ebics.bank.de');
        $settings->setEbicsHostId('HOSTID');
        $settings->setEbicsPartnerId('PARTNER01');
        $settings->setEbicsUserId('USER001');
        $settings->setEbicsPassphrase('stored-ebics-passphrase');
        $user = User::factory()->admin()->create();

        Livewire::actingAs($user)
            ->test(BrandingPage::class)
            ->assertSet('sepaForm.ebics_passphrase', '')
            ->set('sepaForm.creditor_id', 'DE00ZZZ00000000000')
            ->set('sepaForm.transfer_mode', 'ebics')
            ->call('saveSepa')
            ->assertHasNoErrors()
            ->assertSet('sepaForm.ebics_passphrase', '');

        expect($settings->ebicsPassphrase())->toBe('stored-ebics-passphrase');
    });

    it('requires a passphrase when enabling EBICS without a saved one', function (): void {
        Livewire::actingAs(User::factory()->admin()->create())
            ->test(BrandingPage::class)
            ->set('sepaForm.creditor_id', 'DE00ZZZ00000000000')
            ->set('sepaForm.transfer_mode', 'ebics')
            ->set('sepaForm.ebics_host', 'https://ebics.bank.de')
            ->set('sepaForm.ebics_host_id', 'HOSTID')
            ->set('sepaForm.ebics_partner_id', 'PARTNER01')
            ->set('sepaForm.ebics_user_id', 'USER001')
            ->call('saveSepa')
            ->assertHasErrors(['sepaForm.ebics_passphrase' => 'required']);
    });

    it('denies ordinary users access to settings containing bank account information', function (): void {
        Livewire::actingAs(User::factory()->create())
            ->test(BrandingPage::class)
            ->assertForbidden();
    });
});

describe('SEPA collection access control', function (): void {
    it('allows authorized accounting users to access the collection page', function (): void {
        Livewire::actingAs(User::factory()->admin()->create())
            ->test(SepaCollectionPage::class)
            ->assertOk();
    });

    it('denies ordinary users access to collections and EBICS actions', function (): void {
        Livewire::actingAs(User::factory()->create())
            ->test(SepaCollectionPage::class)
            ->assertForbidden();
    });

    it('rechecks authorization before an EBICS upload action', function (): void {
        $page = Livewire::actingAs(User::factory()->admin()->create())
            ->test(SepaCollectionPage::class);

        $this->actingAs(User::factory()->create());

        $page->call('uploadToEbics')->assertForbidden();
    });
});
