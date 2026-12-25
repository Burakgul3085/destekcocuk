<?php

namespace App\Http\Controllers;

use App\Enums\CommentStatus;
use App\Models\Book;
use App\Models\Comment;
use App\Models\Post;
use App\Support\Shield;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

/** Ziyaretçi yorumu: onay bekler. IP adresi saklanmaz, yalnız hız sınırı için kısa süre sayılır. */
class CommentController extends Controller
{
    private const PER_HOUR = 6;

    /** Bütün ziyaretçiler için toplam; robot saldırısında onay listesi dolmasın */
    private const ALL_PER_HOUR = 200;

    public function __invoke(Request $request, string $type, int $id): JsonResponse|RedirectResponse
    {
        $subject = Comment::TYPES[$type]::published()->findOrFail($id);
        abort_unless($subject->commentsOpen(), 404);

        $validator = Validator::make($request->all(), [
            'ad' => ['required', 'string', 'min:2', 'max:40'], 'yorum' => ['required', 'string', 'min:3', 'max:1500'], 'yetiskin' => ['accepted'],
        ], [
            'ad.*' => t('yorum.hata_ad'), 'yorum.*' => t('yorum.hata_yorum'), 'yetiskin.*' => t('yorum.hata_yetiskin'),
        ]);
        $validator->after(function ($v) use ($request) {
            $text = (is_string($request->input('yorum')) ? $request->input('yorum') : '').' '.(is_string($request->input('ad')) ? $request->input('ad') : '');
            if (preg_match('~https?://|www\.|\[url|<a\s~i', $text)) {
                $v->errors()->add('yorum', t('yorum.hata_baglanti'));
            } elseif (preg_match('/[^\s@]+@[^\s@]+\.[a-z]{2,}|(?:\d[\s().-]?){10,}/i', $text)) {
                $v->errors()->add('yorum', t('yorum.hata_kisisel'));
            }
        });
        if ($validator->fails()) {
            return $this->reply($request, $subject, $validator->errors()->first(), 422, $validator->errors()->keys()[0]);
        }

        $key = 'yorum:'.Shield::who($request);
        if (RateLimiter::tooManyAttempts($key, self::PER_HOUR) || RateLimiter::tooManyAttempts('yorum:hepsi', self::ALL_PER_HOUR)) {
            Shield::noteOnce($request, 'hiz');

            return $this->reply($request, $subject, t('yorum.hata_hiz'), 429);
        }
        RateLimiter::hit($key, 3600);
        RateLimiter::hit('yorum:hepsi', 3600);

        $data = ['commentable_type' => $type, 'commentable_id' => $id, 'name' => trim($request->input('ad')), 'body' => trim($request->input('yorum'))];

        // Görünmeyen kutuyu dolduran robottur; ona da "alındı" denir ki yöntem değiştirmesin
        if (filled($request->input('site'))) {
            Shield::noteOnce($request, 'robot');
        } elseif (! Comment::withTrashed()->where($data)->exists()) {
            (new Comment($data + ['locale' => app()->getLocale(), 'status' => CommentStatus::Pending]))->saveQuietly();
        }

        return $this->reply($request, $subject, t('yorum.alindi'), 200);
    }

    private function reply(Request $request, Book|Post $subject, string $message, int $status, ?string $field = null): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['mesaj' => $message, 'alan' => $field], $status);
        }
        $back = lroute($subject instanceof Book ? 'books.show' : 'posts.show', $subject->slug);

        return $status === 200 ? redirect()->to("{$back}?yorum=alindi#yorumlar") : redirect()->to("{$back}?yorum=hata#yorumlar")->with('yorum_hata', $message)->withInput($request->only('ad', 'yorum'));
    }
}
