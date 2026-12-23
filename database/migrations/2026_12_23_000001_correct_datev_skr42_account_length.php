<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $kontoLaenge = DB::table('settings')
            ->where('group', 'datev')
            ->where('key', 'konto_laenge')
            ->first();

        if ($kontoLaenge === null || (int) json_decode((string) $kontoLaenge->value, true) !== 4) {
            return;
        }

        $skrSetting = DB::table('settings')
            ->where('group', 'datev')
            ->where('key', 'skr')
            ->first();
        $skr = $skrSetting === null ? '42' : (string) json_decode((string) $skrSetting->value, true);

        if ($skr !== '42') {
            return;
        }

        DB::table('settings')
            ->where('id', $kontoLaenge->id)
            ->update([
                'value' => json_encode(5),
                'updated_at' => now(),
            ]);

        Cache::forget('setting:datev.konto_laenge');
    }

    public function down(): void
    {
        // A rollback cannot distinguish this correction from a later intentional setting.
    }
};
