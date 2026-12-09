<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AdjustmentReason;
use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Enums\ProductUnit;
use App\Exceptions\CreditException;
use App\Exceptions\InventoryException;
use App\Exceptions\SaleException;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\CreditService;
use App\Services\InventoryService;
use App\Services\SaleService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local demo data: a catalogue, suppliers, farmers and about six months of
 * deliveries, sales, utang and adjustments. Every stock change goes through
 * InventoryService and SaleService, so the ledger is consistent.
 *
 * Each event is "played" at a backdated time with Carbon::setTestNow().
 */
class DemoDataSeeder extends Seeder
{
    /** Days of history to build (null = 182, about six months). Tests set a shorter window. */
    public static ?int $window = null;

    /** Multiplier on the number of sales per day. Tests lower it to stay fast. */
    public static float $volume = 1.0;

    private const SEED = 20261204;

    private const PEAK_MONTHS = [6, 7, 11, 12];

    private const SHOULDER_MONTHS = [5, 10];

    /** Customer indexes (position in data/customers.php) by utang behaviour. */
    private const OVERDUE_CUSTOMERS = [2, 9, 17, 26];

    private const PAID_CUSTOMERS = [0, 7, 13, 19, 29, 33];

    private const NEAR_LIMIT_CUSTOMER = 4;

    private const REGULAR_CUSTOMERS = [1, 3, 5, 6, 10, 11, 14, 15, 18, 22, 23, 25, 27, 30, 34, 35, 37, 38];

    /** Ends the demo with these items running low or out, so the dashboard has something to show. */
    private const LOW_STOCK_SKUS = ['FE-006', 'SD-005', 'AG-011', 'FE-011', 'TE-009'];

    private const OUT_OF_STOCK_SKUS = ['AG-004', 'SD-014', 'TE-006'];

    private const DISCONTINUED_SKU = 'TE-012';

    private InventoryService $inventory;

    private SaleService $sales;

    private CreditService $credit;

    private User $admin;

    private User $cashier;

    private int $days;

    private Carbon $realNow;

    private Carbon $today;

    /** @var array<int, Supplier> */
    private array $suppliers = [];

    /** @var array<int, Customer> */
    private array $customers = [];

    /** @var array<int, Product> id => product (refreshed often) */
    private array $products = [];

    /** @var array<int, int> product id => stock on hand (mirror, refreshed from the database) */
    private array $stock = [];

    /** @var array<int, float> product id => base cost price */
    private array $baseCost = [];

    /** @var array<int, float> product id => supplier price drift */
    private array $drift = [];

    /** @var array<int, int> product id => supplier index */
    private array $supplierOf = [];

    /** @var array<int, float> customer id => utang balance (mirror) */
    private array $balance = [];

    /** @var array<int, list<array{0: int, 1: float}>> customer id => open utang sales [days ago, remaining], oldest first */
    private array $queue = [];

    /** @var array<int, bool> customer id => already made its one partial payment (overdue group) */
    private array $paidOnce = [];

    /** @var list<Sale> */
    private array $daySales = [];

    private int $deliveryCounter = 24800;

    private int $saleCount = 0;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo data can only be seeded in local or testing environments.');
        }

        if (Product::query()->where('sku', 'FE-001')->exists()) {
            $this->command?->info('Demo catalogue already exists, skipping demo data.');

            return;
        }

        $this->inventory = app(InventoryService::class);
        $this->sales = app(SaleService::class);
        $this->credit = app(CreditService::class);
        $this->admin = User::query()->where('email', 'admin@harvesta.test')->firstOrFail();
        $this->cashier = User::query()->where('email', 'cashier@harvesta.test')->firstOrFail();
        $this->days = max(30, self::$window ?? 182);
        $this->realNow = now();
        $this->today = now()->startOfDay();

        mt_srand(self::SEED);

        $this->createSuppliers();
        $this->createProducts();
        $this->createCustomers();

        try {
            $this->simulate();
        } finally {
            Carbon::setTestNow();
        }

        $this->command?->info(sprintf(
            'Demo data ready: %d products, %d suppliers, %d customers, %d sales.',
            count($this->products), count($this->suppliers), count($this->customers), $this->saleCount,
        ));
    }

    // ---------------------------------------------------------------- catalogue

    private function createSuppliers(): void
    {
        foreach (require __DIR__.'/data/suppliers.php' as [$name, $contact, $phone, $email, $address, $notes]) {
            $this->suppliers[] = Supplier::create([
                'name' => $name, 'contact_person' => $contact, 'phone' => $phone,
                'email' => $email, 'address' => $address, 'notes' => $notes,
            ]);
        }
    }

    private function createProducts(): void
    {
        $categories = Category::query()->pluck('id', 'name');

        foreach (require __DIR__.'/data/products.php' as [$category, $sku, $name, $brand, $unit, $size, $price, $margin, $reorder, $supplier]) {
            $cost = round($price / (1 + $margin / 100), 2);

            $product = Product::create([
                'sku' => $sku,
                'name' => $name,
                'category_id' => $categories[$category],
                'brand' => $brand,
                'unit' => ProductUnit::from($unit),
                'unit_size' => $size,
                'cost_price' => number_format($cost, 2, '.', ''),
                'selling_price' => number_format((float) $price, 2, '.', ''),
                'reorder_level' => $reorder,
                'is_active' => true,
            ]);

            $this->baseCost[$product->id] = $cost;
            $this->drift[$product->id] = 0.97 + mt_rand(0, 30) / 1000;
            $this->supplierOf[$product->id] = $supplier;
        }

        $this->refresh();
    }

    private function createCustomers(): void
    {
        $prefixes = ['0917', '0918', '0927', '0939', '0956'];

        foreach (require __DIR__.'/data/customers.php' as $i => [$name, $address, $farm, $limit]) {
            $customer = Customer::create([
                'name' => $name,
                'phone' => $prefixes[$i % 5].' 555 '.sprintf('%04d', 100 + ($i * 37) % 9000),
                'address' => $address,
                'farm_notes' => $farm,
                'credit_limit' => number_format((float) $limit, 2, '.', ''),
            ]);

            $this->customers[$i] = $customer;
            $this->balance[$customer->id] = 0.0;
            $this->queue[$customer->id] = [];
        }
    }

    private function refresh(): void
    {
        $this->products = Product::query()->get()->keyBy('id')->all();
        $this->stock = Product::query()->pluck('stock_on_hand', 'id')->map(fn ($v) => (int) $v)->all();
    }

    // ---------------------------------------------------------------- timeline

    private function simulate(): void
    {
        $nearSteps = [
            (int) round($this->days * 0.11) => 0.33,
            (int) round($this->days * 0.05) => 0.66,
            2 => 0.95,
        ];
        $voidDays = [(int) round($this->days * 0.25), (int) round($this->days * 0.07)];
        $adjustments = $this->adjustmentPlan();

        for ($ago = $this->days; $ago >= 0; $ago--) {
            $date = $this->today->copy()->subDays($ago);
            $this->daySales = [];

            if ($ago === $this->days) {
                $this->openingDelivery($date);
            } elseif ($ago % 3 === 0 && ! $date->isSunday()) {
                $this->restock($date, $ago);
            }

            $this->refresh();

            if (isset($adjustments[$ago])) {
                $this->adjust($date, $adjustments[$ago]);
            }

            if (isset($nearSteps[$ago])) {
                $this->nearLimitStep($date, $nearSteps[$ago]);
            }

            if ($ago >= 1 && $ago <= 6) {
                $this->refresh();
                $this->clearanceSales($date, $ago);
            }

            $this->runSalesDay($date, $ago);
            $this->runPayments($date, $ago);

            if (in_array($ago, $voidDays, true)) {
                $this->voidOne($date, array_search($ago, $voidDays, true) === 0
                    ? 'Customer returned the item unopened'
                    : 'Wrong product rung up');
            }
        }

        Product::query()->where('sku', self::DISCONTINUED_SKU)->update(['is_active' => false]);
    }

    private function at(Carbon $date, int $minutes): Carbon
    {
        $moment = $date->copy()->addMinutes($minutes);
        if ($moment->gt($this->realNow)) {
            $moment = $this->realNow->copy();
        }
        Carbon::setTestNow($moment);

        return $moment;
    }

    private function isPeak(Carbon $date): bool
    {
        return in_array($date->month, self::PEAK_MONTHS, true);
    }

    // ---------------------------------------------------------------- deliveries

    private function openingDelivery(Carbon $date): void
    {
        $wanted = [];
        foreach ($this->products as $product) {
            $wanted[$product->id] = $product->reorder_level * 5;
        }

        $this->deliver($date, $wanted);
    }

    private function restock(Carbon $date, int $ago): void
    {
        $wanted = [];
        $freeze = (int) min(21, intdiv($this->days, 3));

        foreach ($this->products as $product) {
            if (! $product->is_active) {
                continue;
            }
            if ($ago < $freeze && in_array($product->sku, [...self::LOW_STOCK_SKUS, ...self::OUT_OF_STOCK_SKUS], true)) {
                continue;
            }
            if ($product->sku === self::DISCONTINUED_SKU && $ago < $this->days * 0.45) {
                continue;
            }
            if ($this->stock[$product->id] > $product->reorder_level * 2.5) {
                continue;
            }

            $multiplier = $this->isPeak($date) ? 4 : 3;
            $wanted[$product->id] = (int) ($product->reorder_level * $multiplier) + mt_rand(0, $product->reorder_level);
        }

        if ($wanted !== []) {
            $this->deliver($date, $wanted);
        }
    }

    /**
     * @param  array<int, int>  $wanted  product id => quantity
     */
    private function deliver(Carbon $date, array $wanted): void
    {
        $bySupplier = [];
        foreach ($wanted as $productId => $quantity) {
            $bySupplier[$this->supplierOf[$productId]][$productId] = $quantity;
        }
        ksort($bySupplier);

        $prefixes = require __DIR__.'/data/suppliers.php';

        foreach ($bySupplier as $supplierIndex => $items) {
            $this->at($date, 480 + mt_rand(0, 90));

            $lines = [];
            foreach ($items as $productId => $quantity) {
                $this->drift[$productId] = min(1.07, max(0.94, $this->drift[$productId] + mt_rand(-20, 25) / 1000));
                $lines[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_cost' => number_format($this->baseCost[$productId] * $this->drift[$productId], 2, '.', ''),
                ];
            }

            try {
                $this->inventory->receiveDelivery($this->suppliers[$supplierIndex], [
                    'reference' => $prefixes[$supplierIndex][6].(++$this->deliveryCounter),
                    'received_on' => $date->toDateString(),
                    'notes' => null,
                ], $lines, $this->admin);
            } catch (InventoryException $e) {
                $this->command?->warn('Delivery skipped: '.$e->getMessage());
            }
        }
    }

    // ---------------------------------------------------------------- adjustments

    /**
     * @return array<int, array{0: string, 1: int, 2: AdjustmentReason, 3: string}>
     */
    private function adjustmentPlan(): array
    {
        $plan = [
            [0.85, 'AG-001', -3, AdjustmentReason::Expired, 'Past shelf life, set aside for disposal'],
            [0.70, 'FE-003', -2, AdjustmentReason::Damaged, 'Torn sacks, fertilizer got wet after the roof leak'],
            [0.55, 'AF-002', 3, AdjustmentReason::CountCorrection, 'Monthly stock count found 3 more sacks than the system'],
            [0.40, 'SD-011', -6, AdjustmentReason::Expired, 'Old seed packs past the germination date'],
            [0.25, 'AF-001', -1, AdjustmentReason::Damaged, 'Rat damage in the storeroom'],
            [0.10, 'AG-009', -2, AdjustmentReason::ReturnedToSupplier, 'Leaking packs sent back to the supplier'],
            [0.04, 'TE-005', -1, AdjustmentReason::CountCorrection, 'Monthly stock count came up one short'],
        ];

        $byDay = [];
        foreach ($plan as [$fraction, $sku, $change, $reason, $notes]) {
            $byDay[(int) round($this->days * $fraction)] = [$sku, $change, $reason, $notes];
        }

        return $byDay;
    }

    /**
     * @param  array{0: string, 1: int, 2: AdjustmentReason, 3: string}  $entry
     */
    private function adjust(Carbon $date, array $entry): void
    {
        [$sku, $change, $reason, $notes] = $entry;

        $product = Product::query()->where('sku', $sku)->first();
        if ($product === null) {
            return;
        }
        if ($change < 0) {
            $change = -min(abs($change), $product->stock_on_hand);
        }
        if ($change === 0) {
            return;
        }

        $this->at($date, 17 * 60 + mt_rand(0, 40));

        try {
            $this->inventory->adjustStock($product, $change, $reason, $notes, $this->admin);
        } catch (InventoryException) {
            // Nothing to adjust today; the demo simply has one fewer adjustment.
        }

        $this->refresh();
    }

    // ---------------------------------------------------------------- sales

    private function runSalesDay(Carbon $date, int $ago): void
    {
        $factor = $this->isPeak($date) ? 2.4 : (in_array($date->month, self::SHOULDER_MONTHS, true) ? 1.4 : 1.0);
        if ($date->isSunday()) {
            $factor *= 0.4;
        }

        $count = (int) round(7 * self::$volume * $factor * (0.75 + mt_rand(0, 50) / 100));

        $minutes = [];
        for ($i = 0; $i < $count; $i++) {
            $minutes[] = mt_rand(7 * 60, 18 * 60 - 1);
        }
        sort($minutes);

        foreach ($minutes as $minute) {
            $this->at($date, $minute);
            $this->singleSale($date, $ago);
        }
    }

    private function singleSale(Carbon $date, int $ago): void
    {
        $roll = mt_rand(1, 100);
        $type = $roll <= 60 ? PaymentType::Cash : ($roll <= 80 ? PaymentType::Gcash : PaymentType::Utang);
        $seller = mt_rand(1, 100) <= 75 ? $this->cashier : $this->admin;

        $customer = null;
        if ($type === PaymentType::Utang) {
            $customer = $this->pickUtangCustomer($ago);
            if ($customer === null) {
                return;
            }
        } elseif (mt_rand(1, 100) <= 25) {
            $customer = $this->customers[array_rand($this->customers)];
        }

        $cart = $this->buildCart($date);
        if ($cart === []) {
            return;
        }

        $subtotal = $this->cartTotal($cart);
        $discount = ($subtotal >= 1500 && mt_rand(1, 100) <= 35) ? mt_rand(2, 20) * 10 : 0;
        $total = $subtotal - $discount;

        if ($type === PaymentType::Utang && (float) $customer->credit_limit < $this->balance[$customer->id] + $total) {
            return;
        }

        $this->checkout($seller, $cart, $discount, $type, $customer, $ago, $total);
    }

    /**
     * @param  array<int, int>  $cart  product id => quantity
     */
    private function checkout(User $seller, array $cart, int|float $discount, PaymentType $type, ?Customer $customer, int $ago, float $total): ?Sale
    {
        $lines = [];
        foreach ($cart as $productId => $quantity) {
            $lines[] = ['product_id' => $productId, 'quantity' => $quantity];
        }

        $payment = ['type' => $type];
        if ($type === PaymentType::Cash) {
            $payment['amount_tendered'] = $this->tendered($total);
        } elseif ($type === PaymentType::Gcash) {
            $payment['gcash_reference'] = 'GC'.sprintf('%010d', mt_rand(1000000000, 9999999999));
        }

        try {
            $sale = $this->sales->checkout($seller, $lines, $discount, $payment, $customer);
        } catch (SaleException) {
            return null; // Never oversell: skip the sale rather than force it.
        }

        $this->saleCount++;
        foreach ($cart as $productId => $quantity) {
            $this->stock[$productId] -= $quantity;
        }

        if ($type === PaymentType::Utang && $customer !== null) {
            $this->balance[$customer->id] += $total;
            $this->queue[$customer->id][] = [$ago, $total];
        } else {
            $this->daySales[] = $sale;
        }

        return $sale;
    }

    private function tendered(float $total): string
    {
        $step = [1, 50, 100, 500, 1000][mt_rand(0, 4)];
        $amount = $step === 1 ? $total : ceil($total / $step) * $step;

        return number_format($amount, 2, '.', '');
    }

    /**
     * @return array<int, int> product id => quantity
     */
    private function buildCart(Carbon $date): array
    {
        $lineCount = [1, 1, 1, 2, 2, 2, 3, 3, 4][mt_rand(0, 8)];
        $cart = [];

        for ($i = 0; $i < $lineCount; $i++) {
            $weights = [];
            foreach ($this->products as $product) {
                $left = $this->stock[$product->id] - ($cart[$product->id] ?? 0);
                if (! $product->is_active || $left <= 0 || isset($cart[$product->id])) {
                    continue;
                }
                $weights[$product->id] = max(1.0, $product->reorder_level * $this->categoryFactor($product, $date));
            }
            if ($weights === []) {
                break;
            }

            $productId = $this->weightedPick($weights);
            $product = $this->products[$productId];
            $cart[$productId] = min($this->quantityFor($product, $date), $this->stock[$productId]);
        }

        return $cart;
    }

    private function categoryFactor(Product $product, Carbon $date): float
    {
        $category = $product->category_id;
        $isInputs = in_array($category, $this->categoryIds(['Fertilizers', 'Seeds']), true);

        if ($this->isPeak($date)) {
            if ($isInputs) {
                return 3.0;
            }

            return in_array($category, $this->categoryIds(['Agrochemicals']), true) ? 1.6 : 1.0;
        }

        return $isInputs && in_array($date->month, self::SHOULDER_MONTHS, true) ? 1.8 : 1.0;
    }

    /** @var array<string, int>|null */
    private ?array $categoryMap = null;

    /**
     * @param  list<string>  $names
     * @return list<int>
     */
    private function categoryIds(array $names): array
    {
        $this->categoryMap ??= Category::query()->pluck('id', 'name')->all();

        return array_map(fn (string $name) => $this->categoryMap[$name], $names);
    }

    private function quantityFor(Product $product, Carbon $date): int
    {
        $pool = match ($product->unit) {
            ProductUnit::Sack, ProductUnit::Bag => $this->isPeak($date) ? [1, 1, 1, 2, 2, 3, 4, 5] : [1, 1, 1, 2, 2, 3],
            ProductUnit::Bottle => [1, 1, 2, 2, 3],
            ProductUnit::Pack => [1, 2, 3, 5],
            ProductUnit::Kg => [5, 10, 20, 25, 50],
            ProductUnit::Liter => [1, 2, 3, 5],
            ProductUnit::Piece => [1, 1, 1, 2],
        };

        return $pool[mt_rand(0, count($pool) - 1)];
    }

    /**
     * @param  array<int, float>  $weights
     */
    private function weightedPick(array $weights): int
    {
        $roll = mt_rand(0, (int) (array_sum($weights) * 100)) / 100;
        foreach ($weights as $id => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $id;
            }
        }

        return array_key_last($weights);
    }

    /**
     * @param  array<int, int>  $cart
     */
    private function cartTotal(array $cart): float
    {
        $total = 0.0;
        foreach ($cart as $productId => $quantity) {
            $total += $quantity * (float) $this->products[$productId]->selling_price;
        }

        return $total;
    }

    private function pickUtangCustomer(int $ago): ?Customer
    {
        $pool = self::REGULAR_CUSTOMERS;
        if ($ago > 45) {
            $pool = [...$pool, ...self::PAID_CUSTOMERS];
        }
        if ($ago >= 95 && $ago <= $this->days - 3) {
            $pool = [...$pool, ...self::OVERDUE_CUSTOMERS];
        }

        $customer = $this->customers[$pool[mt_rand(0, count($pool) - 1)]];

        return (float) $customer->credit_limit >= $this->balance[$customer->id] + 300 ? $customer : null;
    }

    // ---------------------------------------------------------------- utang payments

    private function runPayments(Carbon $date, int $ago): void
    {
        foreach ($this->customers as $index => $customer) {
            $id = $customer->id;
            if ($this->balance[$id] <= 0.0 || $index === self::NEAR_LIMIT_CUSTOMER) {
                continue;
            }

            $amount = null;

            if (in_array($index, self::OVERDUE_CUSTOMERS, true)) {
                // One partial payment, never enough to clear the old utang.
                if (! isset($this->paidOnce[$id]) && $ago <= 85 && $ago >= 30 && mt_rand(1, 100) <= 6) {
                    $amount = max(100.0, round($this->balance[$id] * mt_rand(20, 40) / 100 / 50) * 50);
                    $this->paidOnce[$id] = true;
                }
            } else {
                $isPaidGroup = in_array($index, self::PAID_CUSTOMERS, true);
                $overOld = array_sum(array_map(
                    fn (array $open) => $open[0] - $ago > 60 ? $open[1] : 0.0,
                    $this->queue[$id],
                ));
                $lastAge = $this->queue[$id] === [] ? 0 : end($this->queue[$id])[0] - $ago;

                if ($isPaidGroup && ($ago <= 3 || ($lastAge >= 20 && mt_rand(1, 100) <= 8))) {
                    $amount = $this->balance[$id];
                } elseif ($overOld > 0) {
                    $amount = $overOld;
                } elseif (mt_rand(1, 100) <= 4) {
                    $amount = min($this->balance[$id], max(100.0, round($this->balance[$id] * mt_rand(30, 100) / 100 / 50) * 50));
                }
            }

            if ($amount !== null && $amount > 0) {
                $this->pay($customer, round($amount, 2), $date);
            }
        }
    }

    private function pay(Customer $customer, float $amount, Carbon $date): void
    {
        $this->at($date, 9 * 60 + mt_rand(0, 8 * 60));

        $method = mt_rand(1, 100) <= 70 ? PaymentMethod::Cash : PaymentMethod::Gcash;
        $reference = $method === PaymentMethod::Gcash ? 'GC'.sprintf('%010d', mt_rand(1000000000, 9999999999)) : null;

        try {
            $this->credit->recordPayment($customer, number_format($amount, 2, '.', ''), $method, $reference, null, $this->cashier, now());
        } catch (CreditException) {
            return;
        }

        $this->balance[$customer->id] -= $amount;

        $left = $amount;
        $queue = $this->queue[$customer->id];
        foreach ($queue as $i => $open) {
            if ($left <= 0.004) {
                break;
            }
            $take = min($left, $open[1]);
            $queue[$i][1] -= $take;
            $left -= $take;
        }
        $this->queue[$customer->id] = array_values(array_filter($queue, fn (array $open) => $open[1] > 0.004));
    }

    /**
     * Builds one customer's utang up towards their limit across the last weeks.
     */
    private function nearLimitStep(Carbon $date, float $fraction): void
    {
        $customer = $this->customers[self::NEAR_LIMIT_CUSTOMER];
        $skus = [...self::LOW_STOCK_SKUS, ...self::OUT_OF_STOCK_SKUS, self::DISCONTINUED_SKU];
        $target = (float) $customer->credit_limit * $fraction - $this->balance[$customer->id];

        $cart = [];
        for ($i = 0; $i < 14; $i++) {
            $left = $target - $this->cartTotal($cart);
            $options = [];
            foreach ($this->products as $product) {
                $price = (float) $product->selling_price;
                $free = $this->stock[$product->id] - $product->reorder_level - 1 - ($cart[$product->id] ?? 0);
                if ($product->is_active && ! in_array($product->sku, $skus, true) && $price <= $left && $free > 0) {
                    $options[] = $product;
                }
            }
            if ($options === []) {
                break;
            }

            /** @var Product $product */
            $product = $options[mt_rand(0, count($options) - 1)];
            $free = $this->stock[$product->id] - $product->reorder_level - 1 - ($cart[$product->id] ?? 0);
            $quantity = min($free, (int) floor($left / (float) $product->selling_price), mt_rand(1, 4));
            $cart[$product->id] = ($cart[$product->id] ?? 0) + $quantity;
        }

        if ($cart === []) {
            return;
        }

        $this->at($date, 10 * 60 + mt_rand(0, 120));
        $this->checkout($this->cashier, $cart, 0, PaymentType::Utang, $customer, (int) $this->today->diffInDays($date), $this->cartTotal($cart));
    }

    // ---------------------------------------------------------------- voids

    private function voidOne(Carbon $date, string $reason): void
    {
        if ($this->daySales === []) {
            return;
        }

        $sale = $this->daySales[mt_rand(0, count($this->daySales) - 1)];

        $this->at($date, 18 * 60 + 30);

        try {
            $this->sales->void($sale, $this->admin, $reason);
        } catch (SaleException) {
            return;
        }

        $this->refresh();
    }

    // ---------------------------------------------------------------- end state

    /**
     * Sells the "running low" and "sold out" items down over the last week.
     */
    private function clearanceSales(Carbon $date, int $ago): void
    {
        // Larger farm orders spread over the last six days, so no single day spikes.
        $minute = 7 * 60 + 30;

        foreach ([...self::OUT_OF_STOCK_SKUS, ...self::LOW_STOCK_SKUS] as $i => $sku) {
            if ($i % 6 !== $ago - 1) {
                continue;
            }

            $product = Product::query()->where('sku', $sku)->first();
            if ($product === null) {
                continue;
            }

            $isOut = in_array($sku, self::OUT_OF_STOCK_SKUS, true);
            $goal = $isOut ? 0 : max(1, $product->reorder_level - 1 - mt_rand(0, 1));
            $stock = $product->stock_on_hand;
            $orders = $stock - $goal > 12 ? 2 : 1;
            $chunk = (int) ceil(($stock - $goal) / $orders);

            while ($stock > $goal) {
                $quantity = min($stock - $goal, $chunk);
                $minute = min($minute + mt_rand(25, 50), 17 * 60 + 45);
                $this->at($date, $minute);

                $sale = $this->checkout(
                    $this->cashier,
                    [$product->id => $quantity],
                    0,
                    $i % 3 === 1 ? PaymentType::Gcash : PaymentType::Cash,
                    null,
                    0,
                    $quantity * (float) $product->selling_price,
                );
                if ($sale === null) {
                    break;
                }
                $stock -= $quantity;
            }
        }
    }
}
