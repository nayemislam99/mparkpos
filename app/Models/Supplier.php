<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'branch_id',
        'name',
        'company_name',
        'code',
        'phone',
        'email',
        'address',
        'city',
        'supplier_type',
        'opening_balance',
        'opening_balance_type',
        'advance_balance',
        'due_limit',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'advance_balance' => 'decimal:2',
        'due_limit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    /**
     * Total purchases invoiced from this supplier.
     */
    public function getInvoiceTotalAttribute(): float
    {
        return (float) $this->purchases()
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');
    }

    /**
     * Payments made instantly at purchase time.
     */
    public function getInstantPaidAttribute(): float
    {
        return (float) $this->purchases()
            ->where('status', '!=', 'cancelled')
            ->sum('paid_amount');
    }

    /**
     * Subsequent due payments made to this supplier.
     */
    public function getOthersPaidAttribute(): float
    {
        return (float) $this->payments()
            ->where('type', 'due_payment')
            ->sum('amount');
    }

    /**
     * Total products returned to this supplier.
     */
    public function getReturnProductsAttribute(): float
    {
        return (float) $this->returns()->sum('total_amount');
    }

    /**
     * Calculated balance:
     * (Opening Due or -Opening Advance) + (Invoice Total - Instant Paid - Others Paid - Return Products)
     */
    public function getCalculatedBalanceAttribute(): float
    {
        $opening = $this->opening_balance_type === 'advance'
            ? -((float) $this->opening_balance)
            : (float) $this->opening_balance;

        $invoiced = $this->invoice_total;
        $instant = $this->instant_paid;
        $others = $this->others_paid;
        $returned = $this->return_products;

        return (float) ($opening + $invoiced - $instant - $others - $returned);
    }

    /**
     * DB / Current outstanding balance (alias for calculated balance).
     */
    public function getDbBalanceAttribute(): float
    {
        return $this->calculated_balance;
    }

    /**
     * Generate next supplier code for company.
     */
    public static function generateCode(int $companyId): string
    {
        $last = static::where('company_id', $companyId)
            ->withTrashed()
            ->orderByDesc('id')
            ->value('id');

        $nextId = ($last ?? 0) + 1;
        return 'SUP-' . str_pad((string) $nextId, 5, '0', STR_PAD_LEFT);
    }
}
