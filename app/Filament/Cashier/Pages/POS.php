<?php

namespace App\Filament\Cashier\Pages;

use Filament\Pages\Page;
use App\Services\Lekuka\DeviceService;
use App\Services\Lekuka\ReceiptService;
use App\Services\Lekuka\ConfigurationService;
use UnitEnum;
use BackedEnum;
use App\Models\Product;
use App\Models\Category;
use App\Models\Customer;
use App\Models\LekukaDevice;
use App\Models\PaymentMethod;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use App\Services\SalesService;
use App\Services\RegisterSessionService;
use Filament\Notifications\Notification;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Forms\Components\Repeater;

class POS extends Page implements HasActions
{
    use InteractsWithActions;

    public $products = [];

    public $categories = [];

    public array $cart = [];

    public ?int $selectedCategory = null;

    public string $search = '';

    public ?int $customerId = null;

    public ?Customer $customer = null;

    public float $subtotal = 0;

    public float $discount = 0;

    public float $vat = 0;

    public float $total = 0;

    public string $barcode = '';

    public float $amountReceived = 0;

    public float $change = 0;

    public ?int $paymentMethodId = null;

    public bool $showSaleCompletedModal = false;

    public array $completedSale = [];

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationLabel = 'Point of Sale';

    protected static UnitEnum|string|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.cashier.pages.p-o-s';

    protected ?string $heading = '';

    protected ?string $subheading = '';

    public function mount(): void
    {
        $this->loadCategories();

        $this->loadProducts();

        $this->cart = [];

        $this->calculateTotals();

        $walkIn = Customer::firstOrCreate(
            ['customer_code' => 'WALK-IN'],
            [
                'customer_name' => 'Walk-in Customer',
                'phone' => null,
            ]
        );

        $this->customer = $walkIn;
        $this->customerId = $walkIn->id;

    }

    protected function loadCategories(): void
    {
        $this->categories = Category::query()
            ->where('is_active', true)
            ->orderBy('category_name')
            ->get();
    }

    protected function loadProducts(): void
    {
        $query = Product::query()
            ->with([
                'category',
                'unit',
            ])
            ->where('is_active', true);

        /*
        |--------------------------------------------------------------------------
        | Category Filter
        |--------------------------------------------------------------------------
        */

        if ($this->selectedCategory) {

            $query->where('category_id', $this->selectedCategory);

        }

        /*
        |--------------------------------------------------------------------------
        | Product Search
        |--------------------------------------------------------------------------
        */

        if ($this->search != '') {

            $query->where(function ($q) {

                $q->where('product_name', 'like', "%{$this->search}%")
                  ->orWhere('barcode', 'like', "%{$this->search}%")
                  ->orWhere('sku', 'like', "%{$this->search}%");

            });

        }

        $this->products = $query
            ->orderBy('product_name')
            ->get();
    }

    public function addToCart(int $productId): void
    {


        $product = Product::query()
            ->with('unit')
            ->find($productId);

        if (! $product) {
            return;
        }

        /*
         * Check if product already exists in the cart.
         */
        if (isset($this->cart[$productId])) {

            $this->cart[$productId]['quantity']++;

            $this->cart[$productId]['line_total'] =
                $this->cart[$productId]['quantity'] *
                $this->cart[$productId]['price'];

        } else {

            $this->cart[$productId] = [

                'id' => $product->id,

                'barcode' => $product->barcode,

                'name' => $product->product_name,

                'unit' => $product->unit?->short_name,

                'price' => (float) $product->selling_price,

                'quantity' => 1,

                'discount' => 0,

                'tax' => (float) ($product->tax_rate ?? 0),

                'lekuka_tax_id' => $product->lekuka_tax_id,

                'lekuka_tax_type' => $product->lekuka_tax_type,

                'lekuka_tax_code' => $product->lekuka_tax_code,

                'additional_tax_rate' => (float) ($product->lekuka_additional_tax_rate ?? 0),

                'additional_tax_type' => $product->lekuka_additional_tax_type,

                'main_tax_type' => $product->lekuka_tax_type,

                'line_total' => (float) $product->selling_price,

            ];
        }
        $this->calculateTotals();
    }

    
    public function calculateTotals(): void
    {
        $this->subtotal = 0;
        $this->discount = 0;
        $this->vat = 0;
        $this->total = 0;

        $discountService = app(\App\Services\DiscountService::class);
        $taxService = app(\App\Services\TaxService::class);

        foreach ($this->cart as $item) {

            $discountResult = $discountService->calculate(
                unitPrice: (float) $item['price'],
                quantity: (float) $item['quantity'],
                discount: (float) ($item['discount'] ?? 0),
            );

            $taxResult = $taxService->calculateInclusive(
                price: $discountResult['effective_unit_price'],
                qty: (float) $item['quantity'],
                rate: (float) ($item['tax'] ?? 0),
                additionalRate: (float) ($item['additional_tax_rate'] ?? 0),
                additionalType: $item['additional_tax_type'] ?? null,
                mainType: $item['main_tax_type'] ?? null,
            );

            $this->subtotal += $taxResult['subtotal'];
            $this->discount += $discountResult['discount'];
            $this->vat += $taxResult['tax'];
            $this->total += $taxResult['total'];
        }

        $this->subtotal = round($this->subtotal, 2);
        $this->discount = round($this->discount, 2);
        $this->vat = round($this->vat, 2);
        $this->total = round($this->total, 2);
    }


    public function increaseQty(int $productId): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        // Later we'll validate available stock here.
        $this->cart[$productId]['quantity']++;

        $this->cart[$productId]['line_total'] =
            $this->cart[$productId]['price'] *
            $this->cart[$productId]['quantity'];

        $this->calculateTotals();
    }

    public function decreaseQty(int $productId): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        if ($this->cart[$productId]['quantity'] <= 1) {

            unset($this->cart[$productId]);

        } else {

            $this->cart[$productId]['quantity']--;

            $this->cart[$productId]['line_total'] =
                $this->cart[$productId]['price'] *
                $this->cart[$productId]['quantity'];
        }

        $this->calculateTotals();
    }
    
    public function removeItem(int $productId): void
    {
        unset($this->cart[$productId]);

        $this->calculateTotals();
    }

    public function clearCart(): void
    {
        $this->cart = [];

        $this->calculateTotals();
    }

    public function updatedSearch(): void
    {
        $this->loadProducts();
    }

    public function selectCategory(?int $categoryId): void
    {
        $this->selectedCategory = $categoryId;

        $this->loadProducts();
    }

    public function scanBarcode(): void
    {
        if (blank($this->barcode)) {
            return;
        }

        $product = Product::query()
            ->where('barcode', trim($this->barcode))
            ->where('is_active', true)
            ->first();

        if (! $product) {

            $this->dispatch('notify', [
                'type' => 'danger',
                'message' => 'Product not found.',
            ]);

            $this->barcode = '';

            return;
        }

        $this->addToCart($product->id);

        $this->barcode = '';
    }

    public function customerAction(): Action
    {
        return Action::make('customer')

            ->label('Change')

            ->icon('heroicon-o-user')

            ->modalHeading('Select Customer')

            ->modalWidth('2xl')

            ->form([

                Forms\Components\Select::make('customer_id')

                    ->label('Customer')

                    ->searchable()

                    ->preload()

                    ->options(

                        Customer::orderBy('first_name')

                            ->pluck('first_name', 'id')

                    )

                    ->required(),

            ])

            ->action(function (array $data): void {

                $this->customer = Customer::find($data['customer_id']);

                $this->customerId = $this->customer->id;

            });
    }


    public function laybyAction(): Action
    {
        return Action::make('layby')
            ->label('Create Lay-by')
            ->icon('heroicon-o-calendar-days')
            ->color('warning')
            ->modalHeading('Create Customer Lay-by')
            ->modalDescription('The full sale value will be recorded, stock will be reserved, and only the initial deposit will be collected.')
            ->modalWidth('2xl')
            ->form([

                Forms\Components\Placeholder::make('sale_total')
                    ->label('Full Sale Value')
                    ->content(fn () => 'M ' . number_format($this->total, 2)),

                Forms\Components\TextInput::make('deposit')
                    ->label('Initial Deposit')
                    ->numeric()
                    ->prefix('M')
                    ->required()
                    ->minValue(0.01)
                    ->maxValue(fn () => max(0, round($this->total - 0.01, 2)))
                    ->live(),

                Forms\Components\Placeholder::make('outstanding')
                    ->label('Outstanding Balance')
                    ->content(function (Get $get) {
                        $deposit = (float) ($get('deposit') ?? 0);

                        return 'M ' . number_format(
                            max(0, $this->total - $deposit),
                            2
                        );
                    }),

                Forms\Components\Select::make('payment_method_id')
                    ->label('Deposit Payment Method')
                    ->options(
                        PaymentMethod::query()
                            ->where('is_active', true)
                            ->where(function ($query) {
                                $query->whereNull('company_id')
                                    ->orWhere('company_id', auth()->user()->company_id);
                            })
                            ->orderBy('sort_order')
                            ->pluck('name', 'id')
                    )
                    ->required()
                    ->searchable()
                    ->live(),

                Forms\Components\TextInput::make('amount_received')
                    ->label('Cash Tendered (Optional)')
                    ->numeric()
                    ->prefix('M')
                    ->minValue(0)
                    ->visible(function (Get $get): bool {
                        $method = PaymentMethod::find(
                            $get('payment_method_id')
                        );

                        return (bool) ($method?->is_cash ?? false);
                    }),

                Forms\Components\TextInput::make('reference_number')
                    ->label('Reference Number')
                    ->visible(function (Get $get): bool {
                        $method = PaymentMethod::find(
                            $get('payment_method_id')
                        );

                        return (bool) ($method?->requires_reference ?? false);
                    })
                    ->required(function (Get $get): bool {
                        $method = PaymentMethod::find(
                            $get('payment_method_id')
                        );

                        return (bool) ($method?->requires_reference ?? false);
                    }),

            ])
            ->action(function (array $data): void {

                if (empty($this->cart)) {
                    Notification::make()
                        ->title('Your cart is empty.')
                        ->danger()
                        ->send();

                    return;
                }

                try {

                    // A lay-by must belong to a registered customer.
                    $customer = Customer::query()
                        ->where('id', $this->customerId)
                        ->where('customer_code', '!=', 'WALK-IN')
                        ->first();

                    if (! $customer) {
                        throw new \InvalidArgumentException(
                            'Please select a registered customer before creating a lay-by.'
                        );
                    }

                    $deposit = round((float) $data['deposit'], 2);

                    if ($deposit <= 0 || $deposit >= $this->total) {
                        throw new \InvalidArgumentException(
                            'The deposit must be greater than zero and less than the full sale value.'
                        );
                    }

                    $paymentMethod = PaymentMethod::query()
                        ->where('is_active', true)
                        ->where(function ($query) {
                            $query->whereNull('company_id')
                                ->orWhere('company_id', auth()->user()->company_id);
                        })
                        ->findOrFail($data['payment_method_id']);

                    $payments = [[
                        'payment_method_id' => $paymentMethod->id,
                        'amount_paid' => $deposit,
                        'amount_received' => filled($data['amount_received'] ?? null)
                            ? (float) $data['amount_received']
                            : $deposit,
                        'reference_number' => $data['reference_number'] ?? null,
                        'remarks' => 'Initial lay-by deposit',
                    ]];

                    $sale = app(SalesService::class)->createLayby(
                        cart: $this->cart,
                        customerId: $customer->id,
                        payments: $payments,
                        cashier: auth()->user(),
                    );

                    $this->completedSale = [
                        'id' => $sale->id,
                        'sale_number' => $sale->sale_number,
                        'receipt_no' => null,
                        'total' => (float) $sale->total,
                        'paid' => (float) $sale->amount_paid,
                        'balance' => round(
                            (float) $sale->total - (float) $sale->amount_paid,
                            2
                        ),
                        'change' => (float) $sale->change,
                        'sale_type' => 'layby',
                    ];

                    $this->clearCart();

                    Notification::make()
                        ->title('Lay-by created successfully')
                        ->body(
                            'Reference: ' . $sale->sale_number .
                            '. Outstanding balance: M ' .
                            number_format($this->completedSale['balance'], 2)
                        )
                        ->success()
                        ->persistent()
                        ->send();

                    $this->showSaleCompletedModal = true;

                } 
                catch (\Illuminate\Validation\ValidationException $e) {
                    throw $e;
                }
                catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Lay-by creation failed', [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                        'trace' => $e->getTraceAsString(),
                        'customer_id' => $this->customerId,
                        'cart' => $this->cart,
                    ]);

                    \Filament\Notifications\Notification::make()
                        ->title('Unable to create lay-by')
                        ->body('An unexpected error occurred. Check the application log for details.')
                        ->danger()
                        ->send();
                }
            });
    }


    public function checkoutAction(): Action
    {
        return Action::make('checkout')
            ->label('Checkout')
            ->icon('heroicon-o-credit-card')
            ->color('success')
            ->modalHeading('Checkout')
            ->modalWidth('2xl')
            ->form([

                Forms\Components\Placeholder::make('amount_due')
                    ->label('Amount Due')
                    ->content(fn () => 'M ' . number_format($this->total, 2)),

                Repeater::make('payments')
                    ->label('Payment Breakdown')
                    ->schema([

                        Forms\Components\Select::make('payment_method_id')
                            ->label('Payment Method')
                            ->options(
                                PaymentMethod::where('is_active', true)
                                    ->orderBy('sort_order')
                                    ->pluck('name', 'id')
                            )
                            ->required()
                            ->searchable()
                            ->live()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('amount_paid')
                            ->label('Amount Allocated')
                            ->numeric()
                            ->prefix('M')
                            ->required()
                            ->minValue(0.01)
                            ->live()
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('amount_received')
                            ->label('Cash Tendered (Optional)')
                            ->numeric()
                            ->prefix('M')
                            ->minValue(0)
                            ->visible(function (Get $get): bool {
                                $method = PaymentMethod::find(
                                    $get('payment_method_id')
                                );

                                return (bool) ($method?->is_cash ?? false);
                            })
                            ->columnSpan(1),

                        Forms\Components\TextInput::make('reference_number')
                            ->label('Reference Number')
                            ->visible(function (Get $get): bool {
                                $method = PaymentMethod::find(
                                    $get('payment_method_id')
                                );

                                return (bool) ($method?->requires_reference ?? false);
                            })
                            ->required(function (Get $get): bool {
                                $method = PaymentMethod::find(
                                    $get('payment_method_id')
                                );

                                return (bool) ($method?->requires_reference ?? false);
                            })
                            ->columnSpan(1),

                    ])
                    ->columns(2)
                    ->default([
                        [
                            'amount_paid' => number_format($this->total, 2, '.', ''),
                        ],
                    ])
                    ->minItems(1)
                    ->addActionLabel('Add another payment method')
                    ->reorderable(false)
                    ->columnSpanFull(),

            ])
            ->action(function (array $data): void {

                if (empty($this->cart)) {
                    Notification::make()
                        ->title('Your cart is empty.')
                        ->danger()
                        ->send();

                    return;
                }

                try {

                    $payments = collect($data['payments'] ?? [])
                        ->map(function (array $payment): array {

                            $amountAllocated = round(
                                (float) ($payment['amount_paid'] ?? 0),
                                2
                            );

                            return [
                                'payment_method_id' => (int) $payment['payment_method_id'],
                                'amount_paid' => $amountAllocated,

                                // Only cash payments use the received amount.
                                // If omitted, exact cash will be assumed.
                                'amount_received' => filled($payment['amount_received'] ?? null)
                                    ? (float) $payment['amount_received']
                                    : $amountAllocated,

                                'reference_number' => $payment['reference_number'] ?? null,
                            ];

                        })
                        ->values()
                        ->all();

                    $sale = app(SalesService::class)->processSale(

                        cart: $this->cart,

                        customerId: $this->customerId,

                        payments: $payments,

                        cashier: auth()->user(),

                    );

                    /*
                    |--------------------------------------------------------------------------
                    | Lekuka Fiscalisation
                    |--------------------------------------------------------------------------
                    | Intentionally left commented out during manual testing.
                    */

                    /*try {

                        $device = LekukaDevice::where('registered', 1)->firstOrFail();

                        $sale = app(ReceiptService::class)->submit($sale, $device);

                    } catch (\Throwable $e) {

                        report($e);

                        Notification::make()
                            ->danger()
                            ->title('Fiscalisation Failed')
                            ->body($e->getMessage())
                            ->persistent()
                            ->send();

                    }*/

                    $this->completedSale = [
                        'id'          => $sale->id,
                        'sale_number' => $sale->sale_number,
                        'receipt_no'  => $sale->lekukaReceipt?->receipt_number,
                        'total'       => (float) $sale->total,
                        'paid'        => (float) $sale->amount_paid,
                        'change'      => (float) $sale->change,
                    ];

                    $this->clearCart();

                    $this->showSaleCompletedModal = true;

                } catch (\InvalidArgumentException $e) {

                    Notification::make()
                        ->title('Payment validation failed')
                        ->body($e->getMessage())
                        ->danger()
                        ->persistent()
                        ->send();

                } catch (\Throwable $e) {

                    report($e);

                    Notification::make()
                        ->title('Unable to complete sale')
                        ->body('An unexpected error occurred while processing the sale.')
                        ->danger()
                        ->persistent()
                        ->send();

                }

            });
    }

    public function printReceipt()
    {
        $saleId = data_get($this->completedSale, 'id');

        if (! $saleId) {
            Notification::make()
                ->title('Receipt unavailable')
                ->body('The completed sale ID could not be found.')
                ->danger()
                ->send();

            return;
        }

        return redirect()->route(
            'cashier.sales.receipt',
            ['sale' => $saleId]
        );
    }

    public function closeSaleCompletedModal(): void
    {
        $this->showSaleCompletedModal = false;

        $this->completedSale = [];

        $this->search = '';
        $this->barcode = '';

        $this->dispatch('focus-barcode');
    }

    public function updateDiscount(int $productId, $discount): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }

        $product = Product::findOrFail($productId);

        try {
            $result = app(\App\Services\DiscountService::class)->calculate(
                unitPrice: (float) $this->cart[$productId]['price'],
                quantity: (float) $this->cart[$productId]['quantity'],
                discount: (float) $discount,
                costPrice: (float) $product->cost_price,
            );

            $this->cart[$productId]['discount'] = $result['discount'];

            $this->calculateTotals();

        } catch (\InvalidArgumentException $e) {

            Notification::make()
                ->title('Invalid discount')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

}
