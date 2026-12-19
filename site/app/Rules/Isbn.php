<?php

namespace App\Rules;

use App\Models\Edition;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Isbn implements ValidationRule
{
    /** @param int|null $editionId Düzenlenen baskı; kendi numarası tekrar sayılmaz */
    public function __construct(private ?int $editionId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $code = strtoupper(preg_replace('/[\s-]+/', '', (string) $value));
        $sum = 0;

        if (preg_match('/^97[89]\d{10}$/', $code)) {
            foreach (str_split($code) as $i => $digit) {
                $sum += (int) $digit * ($i % 2 ? 3 : 1);
            }
            $valid = $sum % 10 === 0;
        } elseif (preg_match('/^\d{9}[\dX]$/', $code)) {
            foreach (str_split($code) as $i => $digit) {
                $sum += ($digit === 'X' ? 10 : (int) $digit) * (10 - $i);
            }
            $valid = $sum % 11 === 0;
        } else {
            $valid = false;
        }

        if (! $valid) {
            $fail('ISBN hatalı görünüyor. Kitabın arkasındaki 13 haneli numarayı kontrol edin.');

            return;
        }

        $same = Edition::with('book')->whereKeyNot($this->editionId)->whereRaw("replace(replace(isbn, '-', ''), ' ', '') = ?", [$code])->first();
        if ($same) {
            $fail("Bu ISBN başka bir baskıda kayıtlı: {$same->activityTitle()}.");
        }
    }
}
