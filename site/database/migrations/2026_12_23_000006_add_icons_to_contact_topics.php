<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** İletişim formundaki konular artık simgeli düğme; hazır gelen seçeneklere simge eklenir, değiştirilmiş olanlara dokunulmaz */
return new class extends Migration
{
    private const ICONS = ['Kitaplar hakkında' => 'kitap', 'Dosya göndermek istiyorum (yazar, çizer)' => 'blog', 'Yurt dışı yayın hakları' => 'dunya', 'Basın ve iş birliği' => 'megafon', 'Başka bir konu' => 'sohbet'];

    public function up(): void
    {
        $this->change(fn (array $o) => $o + (isset(self::ICONS[$o['tr'] ?? '']) ? ['ikon' => self::ICONS[$o['tr']]] : []));
    }

    public function down(): void
    {
        $this->change(fn (array $o) => array_diff_key($o, ['ikon' => 1]));
    }

    private function change(callable $option): void
    {
        $form = DB::table('forms')->find((int) (json_decode((string) DB::table('settings')->where('key', 'contact.form')->value('value'), true) ?: 0));
        if (! $form) {
            return;
        }
        $fields = array_map(fn ($f) => isset($f['options']) ? ['options' => array_map($option, $f['options'])] + $f : $f, json_decode($form->fields, true) ?: []);
        DB::table('forms')->where('id', $form->id)->update(['fields' => json_encode($fields, JSON_UNESCAPED_UNICODE)]);
    }
};
