<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bir bültenin bir üyeye gidişi */
#[Unguarded]
class NewsletterDelivery extends Model
{
    public $timestamps = false;

    protected $casts = ['sent_at' => 'datetime'];

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(Subscriber::class)->withTrashed();
    }
}
