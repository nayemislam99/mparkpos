<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Purchase extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'supplier_id',
        'created_by',
        'invoice_no',
        'purchase_type',
        'purchase_date',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'shipping_cost',
        'total_amount',
        'paid_amount',
        'due_amount',
        'previous_due',
        'payment_status',
        'payment_method',
        'payment_account',
        'reference_no',
        'status',
        'note',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'previous_due' => 'decimal:2',
    ];

    public function isGeneral(): bool
    {
        return ($this->purchase_type ?? 'general') === 'general';
    }

    public function isOwnStock(): bool
    {
        return ($this->purchase_type ?? '') === 'ownstock';
    }

    public function isOpening(): bool
    {
        return ($this->purchase_type ?? '') === 'opening';
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->purchase_type) {
            'ownstock' => 'Own Stock',
            'opening' => 'Opening Stock',
            default => 'General Purchase',
        };
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }
}
