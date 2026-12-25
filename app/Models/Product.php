<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    public function scopeInDate($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', today('Asia/Ho_Chi_Minh')->toDateString()));
    }

    public function isExpired(): bool
    {
        return $this->expires_on && $this->expires_on < today('Asia/Ho_Chi_Minh')->toDateString();
    }

    public function stockIdentity(): array
    {
        if (! $this->variant_label && ! $this->lot_number && ! $this->expires_on) {
            return [];
        }

        return ['SKU' => $this->SKU, 'variant' => $this->variant_label, 'lot' => $this->lot_number, 'expires_on' => $this->expires_on];
    }

    public function matchesSnapshot(array $snapshot): bool
    {
        $identity = $this->stockIdentity();
        if (! $identity) {
            return empty($snapshot['variant']) && empty($snapshot['lot']) && empty($snapshot['expires_on']);
        }
        foreach ($identity as $key => $value) {
            if (($snapshot[$key] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }

    public function displayName(): string
    {
        return implode(' · ', array_filter([$this->name, $this->variant_label, $this->lot_number ? 'Lô '.$this->lot_number : null]));
    }

    public function orderSnapshot(): array
    {
        return [
            'name' => $this->displayName(),
            'variant' => $this->variant_label,
            'lot' => $this->lot_number,
            'expires_on' => $this->expires_on,
            'SKU' => $this->SKU,
            'image' => $this->image,
            'brand' => $this->brand?->name,
            'category' => $this->category?->name,
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function averageRating()
    {
        if (array_key_exists('comments_avg_rating', $this->attributes)) {
            return (float) $this->comments_avg_rating;
        }

        return $this->relationLoaded('comments') ? ($this->comments->avg('rating') ?? 0) : ($this->comments()->avg('rating') ?? 0);
    }
}
