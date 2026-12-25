<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    public const LABELS = [
        'ordered' => 'Đã đặt', 'pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận',
        'processing' => 'Đang chuẩn bị hàng', 'shipping' => 'Đang giao hàng',
        'delivered' => 'Đã giao', 'canceled' => 'Đã hủy', 'returned' => 'Đã trả hàng',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class)->latestOfMany();
    }

    public function hasLatePayment(): bool
    {
        return $this->transactions()->where('review_reason', 'late_success')->exists();
    }

    public function canCancel(): bool
    {
        return in_array($this->status, ['ordered', 'pending', 'confirmed', 'processing'], true);
    }

    public function nextStatuses(): array
    {
        $payment = $this->transaction;
        if (! $payment || $this->hasLatePayment() || $payment->review_reason || $payment->refund_status || ($payment->mode !== 'cod' && $payment->status !== 'approved')) {
            return [];
        }
        $next = match ($this->status) {
            'pending', 'ordered' => ['confirmed'],
            'confirmed' => ['processing'],
            'processing' => ['shipping'],
            'shipping' => ['delivered'],
            default => [],
        };
        if ($payment->mode === 'cod' && $payment->status === 'pending' && $this->canCancel()) {
            $next[] = 'canceled';
        }

        return $next;
    }

    public function canRefund(): bool
    {
        $payment = $this->transaction;

        return $payment && ! $this->hasLatePayment() && ! $payment->review_reason && in_array($payment->mode, ['cod', 'vnpay'], true)
            && $payment->status === 'approved' && ! $payment->refund_status
            && ($this->canCancel() || $this->status === 'delivered');
    }

    public function canRetry(): bool
    {
        $payment = $this->transaction;

        return $payment?->mode === 'vnpay' && ! $this->hasLatePayment() && ! $payment->review_reason &&
            (($payment->status === 'declined' && $this->status === 'canceled' && $this->stock_released_at)
            || ($payment->status === 'pending' && in_array($this->status, ['ordered', 'pending'], true) && $payment->payment_url && now()->lt($payment->vnp_expires_at)));
    }
}
