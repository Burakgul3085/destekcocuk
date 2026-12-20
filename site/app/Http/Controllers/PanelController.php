<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Models\Newsletter;
use App\Support\FormFields;
use App\Support\Mailing;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Yalnız panele girenlere açık adresler (AdminPanelProvider) */
class PanelController extends Controller
{
    /** Başvuruyla gelen dosya; tarayıcıda açılmaz, bilgisayara iner */
    public function file(int $submission, string $field): StreamedResponse
    {
        $submission = FormSubmission::findOrFail($submission);
        $file = $submission->file($field);
        $path = "basvuru/{$submission->folder}/".($file['file'] ?? '');
        abort_unless($file && Storage::disk(FormFields::DISK)->exists($path), 404);

        return Storage::disk(FormFields::DISK)->download($path, $file['value'], ['Cache-Control' => 'private, no-store', 'Content-Type' => 'application/octet-stream']);
    }

    /** Bültenin e-postadaki görünüşü */
    public function newsletter(Request $request, int $newsletter): Response
    {
        $mail = Mailing::mail(Newsletter::findOrFail($newsletter), null, $request->query('dil') === 'en' ? 'en' : 'tr');

        return response($mail->render())->header('Cache-Control', 'private, no-store');
    }
}
