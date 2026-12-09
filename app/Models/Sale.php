<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentType;
use App\Enums\SaleStatus;
use Carbon\CarbonInterface;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A sale. Created and voided only through SaleService; nothing else edits it.
 */
class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'number', 'customer_id', 'sold_at', 'subtotal', 'discount', 'total', 'payment_type',
        'amount_tendered', 'change_due', 'gcash_reference', 'credit_due_on', 'status',
        'voided_at', 'void_reason', 'voided_by', 'cashier_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sold_at' => 'datetime',
            'voided_at' => 'datetime',
            'credit_due_on' => 'date',
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'amount_tendered' => 'decimal:2',
            'change_due' => 'decimal:2',
            'payment_type' => PaymentType::class,
            'status' => SaleStatus::class,
        ];
    }

    /**
     * @return HasMany<SaleItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isVoided(): bool
    {
        return $this->status === SaleStatus::Voided;
    }

    /**
     * @param  Builder<Sale>  $query
     * @return Builder<Sale>
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', SaleStatus::Completed->value);
    }

    /**
     * @param  Builder<Sale>  $query
     * @return Builder<Sale>
     */
    public function scopeVoided(Builder $query): Builder
    {
        return $query->where('status', SaleStatus::Voided->value);
    }

    /**
     * Sales sold between two dates, inclusive by day.
     *
     * @param  Builder<Sale>  $query
     * @return Builder<Sale>
     */
    public function scopeBetween(Builder $query, ?CarbonInterface $from, ?CarbonInterface $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->where('sold_at', '>=', $from->copy()->startOfDay()))
            ->when($to, fn (Builder $q) => $q->where('sold_at', '<=', $to->copy()->endOfDay()));
    }

    /**
     * @param  Builder<Sale>  $query
     * @return Builder<Sale>
     */
    public function scopeOfPaymentType(Builder $query, ?PaymentType $type): Builder
    {
        return $query->when($type, fn (Builder $q) => $q->where('payment_type', $type->value));
    }

    /**
     * @param  Builder<Sale>  $query
     * @return Builder<Sale>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $query->when($term !== '', fn (Builder $q) => $q->where('number', 'like', "%{$term}%"));
    }

    /**
     * @param  Builder<Sale>  $query
     * @return Builder<Sale>
     */
    public function scopeForCashier(Builder $query, ?int $cashierId): Builder
    {
        return $query->when($cashierId, fn (Builder $q) => $q->where('cashier_id', $cashierId));
    }
}
