<?php

namespace App\Livewire\Quotations;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\SalesDocumentSetting;
use App\Services\QuotationApprovalService;
use App\Services\QuotationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class CreateQuotation extends Component
{
    public ?int $customerId = null;
    public string $productSearch = '';
    public string $quotationDate = '';
    public string $validUntil = '';
    public ?string $customerNotes = null;
    public ?string $internalNotes = null;
    public ?string $termsAndConditions = null;

    /** @var array<int, array{product_id:int, quantity:float, unit_price:float, discount:float}> */
    public array $cart = [];

    public ?int $createdQuotationId = null;
    public ?string $createdQuotationNumber = null;
    public ?string $statusMessage = null;

    public function mount(): void
    {
        $user = Auth::user();

        abort_unless($user && $user->company_id, 403);

        $settings = SalesDocumentSetting::firstOrCreate(
            ['company_id' => $user->company_id],
            ['quotation_approval_threshold' => 10000]
        );

        $this->quotationDate = now()->toDateString();
        $this->validUntil = now()
            ->addDays((int) ($settings->default_validity_days ?: 30))
            ->toDateString();

        $this->termsAndConditions = $settings->default_terms_and_conditions;
    }

    public function getCustomersProperty()
    {
        $user = Auth::user();

        return Customer::query()
            ->where('company_id', $user->company_id)
            ->where('is_active', true)
            ->orderBy('business_name')
            ->orderBy('first_name')
            ->limit(500)
            ->get();
    }

    public function getProductsProperty()
    {
        $user = Auth::user();

        return Product::query()
            ->where('company_id', $user->company_id)
            ->where('is_active', true)
            ->when(trim($this->productSearch) !== '', function ($query) {
                $term = '%' . trim($this->productSearch) . '%';

                $query->where(function ($subQuery) use ($term) {
                    $subQuery->where('product_name', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('barcode', 'like', $term);
                });
            })
            ->orderBy('product_name')
            ->limit(15)
            ->get();
    }

    public function addProduct(int $productId): void
    {
        $this->ensureQuotationNotCreated();

        $user = Auth::user();

        $product = Product::query()
            ->where('company_id', $user->company_id)
            ->where('is_active', true)
            ->findOrFail($productId);

        if (isset($this->cart[$product->id])) {
            $this->cart[$product->id]['quantity'] =
                (float) $this->cart[$product->id]['quantity'] + 1;
        } else {
            $this->cart[$product->id] = [
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => (float) $product->selling_price,
                'discount' => 0,
            ];
        }

        $this->productSearch = '';
    }

    public function removeProduct(int $productId): void
    {
        $this->ensureQuotationNotCreated();
        unset($this->cart[$productId]);
    }

    public function updatedCart(): void
    {
        foreach ($this->cart as $key => $line) {
            if ((float) ($line['quantity'] ?? 0) <= 0) {
                $this->cart[$key]['quantity'] = 1;
            }

            if ((float) ($line['unit_price'] ?? 0) < 0) {
                $this->cart[$key]['unit_price'] = 0;
            }

            if ((float) ($line['discount'] ?? 0) < 0) {
                $this->cart[$key]['discount'] = 0;
            }
        }
    }

    public function getSummaryProperty(): array
    {
        if ($this->cart === []) {
            return ['subtotal' => 0, 'discount' => 0, 'tax' => 0, 'total' => 0];
        }

        try {
            return app(QuotationService::class)->calculateCart(Auth::user(), $this->cart);
        } catch (\Throwable $exception) {
            return ['subtotal' => 0, 'discount' => 0, 'tax' => 0, 'total' => 0];
        }
    }

    public function saveDraft(): void
    {
        $this->persistQuotation(false);
    }

    public function submitForApproval(): void
    {
        $this->persistQuotation(true);
    }

    protected function persistQuotation(bool $submit): void
    {
        $this->ensureQuotationNotCreated();

        $this->validate([
            'customerId' => ['required', 'integer'],
            'quotationDate' => ['required', 'date'],
            'validUntil' => ['required', 'date', 'after_or_equal:quotationDate'],
            'customerNotes' => ['nullable', 'string', 'max:5000'],
            'internalNotes' => ['nullable', 'string', 'max:5000'],
            'termsAndConditions' => ['nullable', 'string', 'max:10000'],
            'cart' => ['required', 'array', 'min:1'],
        ]);

        $user = Auth::user();

        $quotation = app(QuotationService::class)->createDraft(
            user: $user,
            customerId: (int) $this->customerId,
            cart: array_values($this->cart),
            attributes: [
                'quotation_date' => $this->quotationDate,
                'valid_until' => $this->validUntil,
                'customer_notes' => $this->customerNotes,
                'internal_notes' => $this->internalNotes,
                'terms_and_conditions' => $this->termsAndConditions,
            ],
        );

        if ($submit) {
            $quotation = app(QuotationApprovalService::class)->submit(
                quotation: $quotation,
                submittedBy: $user,
            );
        }

        $this->createdQuotationId = $quotation->id;
        $this->createdQuotationNumber = $quotation->quotation_number;
        $this->statusMessage = $submit
            ? 'Quotation submitted. Current status: ' . str_replace('_', ' ', $quotation->status) . '.'
            : 'Quotation saved as draft.';
    }

    public function startNewQuotation(): void
    {
        $this->reset([
            'customerId',
            'productSearch',
            'customerNotes',
            'internalNotes',
            'cart',
            'createdQuotationId',
            'createdQuotationNumber',
            'statusMessage',
        ]);

        $this->quotationDate = now()->toDateString();
        $this->validUntil = now()->addDays(30)->toDateString();
    }

    protected function ensureQuotationNotCreated(): void
    {
        if ($this->createdQuotationId) {
            throw ValidationException::withMessages([
                'quotation' => 'This quotation has already been saved. Start a new quotation to create another.',
            ]);
        }
    }

    public function render()
    {
        return view('livewire.quotations.create-quotation');
    }
}
