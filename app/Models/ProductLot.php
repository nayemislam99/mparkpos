<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductLot extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'product_id',
        'variation_id',
        'purchase_id',
        'purchase_item_id',
        'lot_number',
        'cost_price',
        'sale_price',
        'initial_quantity',
        'current_quantity',
        'expiry_date',
        'received_date',
        'status',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'initial_quantity' => 'decimal:3',
        'current_quantity' => 'decimal:3',
        'expiry_date' => 'date',
        'received_date' => 'date',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'variation_id');
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function purchaseItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class);
    }

    public function saleItemLots(): HasMany
    {
        return $this->hasMany(SaleItemLot::class);
    }

    /**
     * Scope only active lots with stock remaining.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('current_quantity', '>', 0);
    }

    /**
     * Scope for First-In, First-Out (FIFO) ordering.
     */
    public function scopeFifo(Builder $query): Builder
    {
        return $query->orderBy('received_date', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Check if lot is expired.
     */
    public function isExpired(): bool
    {
        return $this->expiry_date !== null && $this->expiry_date->isPast();
    }
}
