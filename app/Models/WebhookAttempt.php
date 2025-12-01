<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class WebhookAttempt extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'idempotency_key',
        'order_id',
        'payment_status',
        'processed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
            'payment_status' => PaymentStatus::class,
        ];
    }

    /**
     * Get the order associated with the webhook attempt.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
