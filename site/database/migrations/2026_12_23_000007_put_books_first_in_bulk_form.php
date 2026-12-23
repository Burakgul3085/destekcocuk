<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Toplu alım sayfasında önce kitaplar seçilir. Yalnız hazır gelen sıra değişir; panelde sırası değiştirilmiş forma dokunulmaz. */
return new class extends Migration
{
    private const OLD = ['ad', 'kurum', 'eposta', 'telefon', 'tur', 'adet', 'kitaplar', 'not'];

    private const NEW = ['kitaplar', 'adet', 'tur', 'ad', 'kurum', 'eposta', 'telefon', 'not'];

    public function up(): void
    {
        $this->order(self::OLD, self::NEW);
    }

    public function down(): void
    {
        $this->order(self::NEW, self::OLD);
    }

    private function order(array $from, array $to): void
    {
        $form = DB::table('forms')->find((int) (json_decode((string) DB::table('settings')->where('key', 'bulk.form')->value('value'), true) ?: 0));
        $fields = $form ? (json_decode($form->fields, true) ?: []) : [];
        if (array_column($fields, 'id') !== $from) {
            return;
        }
        $by = array_column($fields, null, 'id');
        DB::table('forms')->where('id', $form->id)->update(['fields' => json_encode(array_map(fn ($id) => $by[$id], $to), JSON_UNESCAPED_UNICODE)]);
    }
};
