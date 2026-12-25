<?php

use App\Models\Form;
use App\Models\Media;
use App\Models\Page;

// Panelden değişen ayarlar: okunur adı (işlem günlüğünde görünür) ve varsayılanı
return [
    'site.name' => ['label' => 'Site adı', 'default' => 'Destek Çocuk'],
    'site.slogan' => ['label' => 'Slogan', 'default' => ['tr' => 'Küçük kalpler için büyük hikâyeler', 'en' => 'Big stories for little hearts']],
    'site.description' => ['label' => 'Arama motoru açıklaması', 'default' => ['tr' => 'Destek Çocuk kitapları: yaşa göre seçin, sayfalarını çevirin.', 'en' => 'Destek Çocuk books: choose by age and turn the pages.']],
    'site.company' => ['label' => 'Alt bilgi yazısı', 'default' => ['tr' => 'Destek Çocuk, Destek Medya Grubu’nun bir kuruluşudur.', 'en' => 'Destek Çocuk is part of Destek Media Group.']],
    'site.logo' => ['label' => 'Logo', 'default' => null, 'model' => Media::class],
    'site.favicon' => ['label' => 'Sekme simgesi', 'default' => null, 'model' => Media::class],

    'company.name' => ['label' => 'Şirket unvanı', 'default' => null],
    'company.mersis' => ['label' => 'MERSİS numarası', 'default' => null],
    'company.address' => ['label' => 'Tebligat adresi', 'default' => null],
    'company.kep' => ['label' => 'KEP adresi', 'default' => null],
    'company.email' => ['label' => 'Kişisel veri başvuruları için e-posta', 'default' => null],
    'company.host' => ['label' => 'Sunucu şirketi ve ülkesi', 'default' => ['tr' => null, 'en' => null]],
    'company.mailer' => ['label' => 'E-posta hizmeti ve ülkesi', 'default' => ['tr' => null, 'en' => null]],
    'company.retention' => ['label' => 'Kayıtların ve yedeklerin saklama süresi', 'default' => ['tr' => null, 'en' => null]],

    'footer.social' => ['label' => 'Sosyal medya', 'default' => []],
    'footer.brands' => ['label' => 'Grup markaları', 'default' => []],
    'credit.show' => ['label' => 'Yazılım künyesi', 'default' => true],
    'credit.name' => ['label' => 'Künyedeki ad', 'default' => 'Burak Gül'],
    'credit.title' => ['label' => 'Künyedeki unvan', 'default' => ['tr' => 'Tasarım ve yazılım', 'en' => 'Design & development']],
    'credit.phone' => ['label' => 'Künyedeki telefon', 'default' => '0542 658 85 30'],
    'credit.email' => ['label' => 'Künyedeki e-posta', 'default' => 'burakgul3085@gmail.com'],
    'credit.linkedin' => ['label' => 'Künyedeki LinkedIn', 'default' => 'https://www.linkedin.com/in/burakgul1006/'],

    'contact.title' => ['label' => 'İletişim sayfası başlığı', 'default' => ['tr' => 'Bize yazın', 'en' => 'Write to us']],
    'contact.text' => ['label' => 'İletişim sayfası yazısı', 'default' => ['tr' => 'Soru, öneri ya da dosya: hepsi bu posta kutusuna düşer.', 'en' => 'Questions, ideas or manuscripts: they all land in this mailbox.']],
    'contact.form' => ['label' => 'İletişim sayfasındaki form', 'default' => null, 'model' => Form::class],
    'contact.addresses' => ['label' => 'Adresler', 'default' => []],
    'contact.phones' => ['label' => 'Telefonlar', 'default' => []],
    'contact.emails' => ['label' => 'E-posta adresleri', 'default' => []],
    'contact.hours' => ['label' => 'Çalışma saatleri', 'default' => ['tr' => null, 'en' => null]],
    'contact.week' => ['label' => 'Çalışma günleri ve saatleri', 'default' => []],
    'contact.closed' => ['label' => 'Kapalı günler', 'default' => []],
    'contact.map' => ['label' => 'İletişim sayfasında harita', 'default' => true],
    'contact.whatsapp' => ['label' => 'WhatsApp numarası', 'default' => null],
    'contact.privacy' => ['label' => 'Aydınlatma metni sayfası', 'default' => null, 'model' => Page::class],

    'bulk.title' => ['label' => 'Toplu alım sayfası başlığı', 'default' => ['tr' => 'Sınıfınıza bir kamyon hikâye', 'en' => 'A truckload of stories for your class']],
    'bulk.text' => ['label' => 'Toplu alım sayfası yazısı', 'default' => ['tr' => 'Okul, kütüphane ve kurumlar için toplu alım. Kitapları ve adedi yazın, size özel teklifi hazırlayalım.', 'en' => 'Bulk orders for schools, libraries and organisations. Tell us the titles and the quantity and we will prepare a quote for you.']],
    'bulk.steps' => ['label' => 'Toplu alım adımları', 'default' => [
        ['baslik' => ['tr' => 'Kitapları seçin', 'en' => 'Pick the books'], 'metin' => ['tr' => 'Formda istediğiniz kitapları işaretleyin, kaç tane istediğinizi yazın.', 'en' => 'Tick the books you would like in the form and tell us how many.']],
        ['baslik' => ['tr' => 'Teklifinizi alın', 'en' => 'Get your quote'], 'metin' => ['tr' => 'Kurumunuza özel fiyatı hazırlayıp e-postayla ya da telefonla size dönelim.', 'en' => 'We prepare a price for your organisation and get back to you by e-mail or phone.']],
        ['baslik' => ['tr' => 'Kitaplar yola çıksın', 'en' => 'Books on the way'], 'metin' => ['tr' => 'Onayınızın ardından kitaplar kurumunuza gönderilsin.', 'en' => 'Once you approve, the books are sent to your organisation.']],
    ]],
    'bulk.body' => ['label' => 'Toplu alım sayfası içeriği', 'default' => []],
    'bulk.form' => ['label' => 'Toplu alım sayfasındaki form', 'default' => null, 'model' => Form::class],

    'newsletter.open' => ['label' => 'Bülten üyeliği', 'default' => true],
    'newsletter.title' => ['label' => 'Bülten sayfası başlığı', 'default' => ['tr' => 'Şişede mektup var', 'en' => 'A message in a bottle']],
    'newsletter.text' => ['label' => 'Bülten sayfası yazısı', 'default' => ['tr' => 'Yeni kitaplar ve okuma önerileri ayda bir size gelsin.', 'en' => 'New books and reading ideas, once a month.']],

    'comments.books' => ['label' => 'Kitap sayfalarında yorum', 'default' => true],

    'seo.indexing' => ['label' => 'Google’da görünsün', 'default' => true],
    'seo.verify' => ['label' => 'Search Console doğrulama kodu', 'default' => null],
    'seo.image' => ['label' => 'Paylaşım görseli', 'default' => null, 'model' => Media::class],
    'stats.ga' => ['label' => 'Google Analytics ölçüm kimliği', 'default' => null],
    'stats.cookie_page' => ['label' => 'Çerez politikası sayfası', 'default' => null, 'model' => Page::class],

    'translation.on' => ['label' => 'Otomatik çeviri', 'default' => true],
    'translation.words' => ['label' => 'Çeviri sözlüğü', 'default' => [['tr' => 'Destek Çocuk', 'en' => 'Destek Çocuk'], ['tr' => 'Destek Dükkan', 'en' => 'Destek Dükkan'], ['tr' => 'Destek Medya Grubu', 'en' => 'Destek Media Group']]],

    'preview.watermark' => ['label' => 'Filigran', 'default' => true],
    'preview.watermark_image' => ['label' => 'Filigran görseli', 'default' => null],
    'preview.watermark_opacity' => ['label' => 'Filigran belirginliği', 'default' => 16],

    'theme.primary' => ['label' => 'Ana renk', 'default' => '#FFB900'],
    'theme.ink' => ['label' => 'Yazı rengi', 'default' => '#141C2B'],
    'theme.accent' => ['label' => 'Vurgu rengi', 'default' => '#C24A00'],
    'theme.deep' => ['label' => 'Koyu zemin rengi', 'default' => '#135871'],
    'theme.sea' => ['label' => 'Açık zemin rengi', 'default' => '#3DA5B8'],
    'theme.heading_font' => ['label' => 'Başlık yazı tipi', 'default' => 'grandstander'],
    'theme.body_font' => ['label' => 'Metin yazı tipi', 'default' => 'andika'],
];
