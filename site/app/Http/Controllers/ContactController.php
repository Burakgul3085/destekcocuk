<?php

namespace App\Http\Controllers;

use App\Support\Blocks;
use App\Support\Contact;
use App\Support\Settings;
use Illuminate\View\View;

/** İletişim ve toplu alım sayfaları; yazıları, formu ve bilgileri panelden gelir */
class ContactController extends Controller
{
    public function contact(): View
    {
        abort_unless(Contact::hasPage(), 404);

        return view('site.iletisim', ['form' => Contact::form('contact.form'), 'info' => Contact::info()]);
    }

    public function bulk(): View
    {
        abort_unless(Contact::hasBulkPage(), 404);

        return view('site.toplu-alim', ['form' => Contact::form('bulk.form'), 'blocks' => Blocks::present(Settings::get('bulk.body'))]);
    }
}
