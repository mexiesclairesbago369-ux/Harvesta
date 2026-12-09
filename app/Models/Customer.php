<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentType;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name', 'phone', 'address', 'farm_notes', 'credit_limit', 'notes'];

    protected static function booted(): void
    {
        static::creating(function (Customer $customer): void {
            if ($customer->credit_limit === null) {
                $customer->credit_limit = config('harvesta.default_credit_limit');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['credit_limit' => 'decimal:2'];
    }

    /**
     * Whether this customer has records that forbid deleting them.
     *
     * Sales and utang (credit) payments both count.
     */
    public function hasHistory(): bool
    {
        return $this->sales()->exists() || $this->creditPayments()->exists();
    }

    /**
     * @return HasMany<Sale, $this>
     */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /**
     * @return HasMany<CreditPayment, $this>
     */
    public function creditPayments(): HasMany
    {
        return $this->hasMany(CreditPayment::class);
    }

    /**
     * Completed utang sales, oldest first.
     *
     * @return HasMany<Sale, $this>
     */
    public function utangSales(): HasMany
    {
        return $this->hasMany(Sale::class)
            ->completed()
            ->where('payment_type', PaymentType::Utang->value)
            ->orderBy('sold_at')
            ->orderBy('id');
    }

    /**
     * Adds utang_total (completed utang sales) and paid_total (credit payments).
     *
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function scopeWithCreditTotals(Builder $query): Builder
    {
        return $query
            ->withSum(['sales as utang_total' => fn (Builder $q) => $q->completed()->where('payment_type', PaymentType::Utang->value)], 'total')
            ->withSum('creditPayments as paid_total', 'amount');
    }

    /**
     * Utang balance from the totals added by withCreditTotals (null counts as 0).
     *
     * @return Attribute<string, never>
     */
    protected function creditBalance(): Attribute
    {
        return Attribute::get(fn (): string => bcsub(
            (string) ($this->getAttribute('utang_total') ?? '0'),
            (string) ($this->getAttribute('paid_total') ?? '0'),
            2,
        ));
    }

    /**
     * @param  Builder<Customer>  $query
     * @return Builder<Customer>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $query->when($term !== '', fn (Builder $q) => $q->where(function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where('name', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('address', 'like', $like);
        }));
    }
}
