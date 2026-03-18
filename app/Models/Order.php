<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Support\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Order extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'public_identifier',
        'customer_name',
        'order_type',
        'status',
        'total_amount',
        'preparation_time',
        'notes',
        'kiosk_identifier',
        'ready_at',
        'delivered_at',
    ];

    protected $casts = [
        'order_type'   => OrderType::class,
        'status'       => OrderStatus::class,
        'total_amount' => 'decimal:2',
        'ready_at'     => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function isPaid(): bool
    {
        return $this->payments()->where('status', 'paid')->exists();
    }

    public function getEstimatedReadyAtAttribute(): \Carbon\Carbon
    {
        return $this->created_at->addMinutes($this->preparation_time);
    }

    public function scopeActive($query)
    {
        return $query->whereNotIn('status', [
            OrderStatus::Delivered->value,
            OrderStatus::Cancelled->value,
        ]);
    }

    public function scopePending($query)
    {
        return $query->where('status', OrderStatus::Pending->value);
    }
}
