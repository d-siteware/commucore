<?php

declare(strict_types=1);

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        $setting = DB::table('settings')
            ->where('group', 'sepa')
            ->where('key', 'ebics_passphrase')
            ->first();

        if ($setting === null) {
            return;
        }

        $value = json_decode((string) $setting->value, true);

        if (! is_string($value) || $value === '') {
            return;
        }

        try {
            Crypt::decryptString($value);

            return;
        } catch (DecryptException) {
            if ($this->looksLikeEncryptedPayload($value)) {
                Log::warning('Stored EBICS passphrase cannot be decrypted; it must be re-entered.', [
                    'setting_id' => $setting->id,
                ]);

                return;
            }
        }

        DB::table('settings')
            ->where('id', $setting->id)
            ->update([
                'value' => json_encode(Crypt::encryptString($value)),
                'updated_at' => now(),
            ]);

        Cache::forget('setting:sepa.ebics_passphrase');
    }

    public function down(): void
    {
        // Do not put an encrypted credential back into plaintext on rollback.
    }

    private function looksLikeEncryptedPayload(string $value): bool
    {
        $decoded = base64_decode($value, true);
        $payload = $decoded === false ? null : json_decode($decoded, true);

        return is_array($payload)
            && isset($payload['iv'], $payload['value'], $payload['mac']);
    }
};
