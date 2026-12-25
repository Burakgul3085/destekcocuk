<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satın Al raporu için; kimin bastığı yine tutulmaz. Boş değer "o gün ölçülmüyordu" ya da "tarayıcı söylemedi" demektir.
        Schema::table('shop_clicks', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('stock');       // tıklandığı andaki etiket fiyatı
            $table->decimal('list_price', 10, 2)->nullable()->after('price');  // indirimliyse üstü çizili fiyat
            $table->string('device', 20)->nullable()->after('locale');
            $table->string('source', 100)->nullable()->after('device');        // siteye nereden gelinmiş: Google, Instagram…
            $table->string('came_from', 40)->nullable()->after('source');      // ürün sayfasından önceki sayfa: "sayfa:home", "yazi:12", "dis"
            $table->string('place', 10)->nullable()->after('came_from');       // ust: sayfadaki düğme, alt: telefonda alttaki çubuk
            $table->boolean('is_first')->nullable()->after('place');           // o kişinin o günkü ilk basışı mı
        });
        // Günün işareti ertesi gün silinir; o gün içinde Satın Al'a basılırsa kaynağı buradan okunur
        Schema::table('visit_marks', fn (Blueprint $table) => $table->string('source', 100)->nullable());
    }

    public function down(): void
    {
        Schema::table('shop_clicks', fn (Blueprint $table) => $table->dropColumn(['price', 'list_price', 'device', 'source', 'came_from', 'place', 'is_first']));
        Schema::table('visit_marks', fn (Blueprint $table) => $table->dropColumn('source'));
    }
};
