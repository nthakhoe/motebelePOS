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

class EditQuotation extends Component
{
    public int $quotationId;
    public string $quotationNumber = '';
    public ?int $customerId = null;
    public string $productSearch = '';
    public string $quotationDate = '';
    public string $validUntil = '';
    public ?string $customerNotes = null;
    public ?string $internalNotes = null;
    public ?string $termsAndConditions = null;
    public array $cart = [];
    public bool $saved = false;
    public ?string $statusMessage = null;

    public function mount(int $quotationId): void
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id, 403);

        $quotation = $this->editableQuotation($quotationId);
        $this->quotationId = $quotation->id;
        $this->quotationNumber = $quotation->quotation_number;
        $this->customerId = (int) $quotation->customer_id;
        $this->quotationDate = $quotation->quotation_date?->format('Y-m-d') ?? now()->toDateString();
        $this->validUntil = $quotation->valid_until?->format('Y-m-d') ?? now()->addDays(30)->toDateString();
        $this->customerNotes = $quotation->customer_notes;
        $this->internalNotes = $quotation->internal_notes;
        $this->termsAndConditions = $quotation->terms_and_conditions;

        foreach ($quotation->items as $item) {
            if (! $item->product_id) {
                throw ValidationException::withMessages([
                    'items' => "Quotation item '{$item->description}' is no longer linked to a product and cannot be edited through the product selector.",
                ]);
            }
            $this->cart[$item->product_id] = [
                'product_id' => (int) $item->product_id,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'discount' => (float) $item->discount,
            ];
        }
    }

    protected function editableQuotation(int $id): Quotation
    {
        return Quotation::query()
            ->where('company_id', Auth::user()->company_id)
            ->whereIn('status', ['draft', 'rejected'])
            ->with(['items.product', 'customer'])
            ->findOrFail($id);
    }

    public function getCustomersProperty()
    {
        return Customer::query()->where('company_id', Auth::user()->company_id)
            ->where('is_active', true)->orderBy('business_name')->orderBy('first_name')->limit(500)->get();
    }

    public function getProductsProperty()
    {
        return Product::query()->where('company_id', Auth::user()->company_id)->where('is_active', true)
            ->when(trim($this->productSearch) !== '', function ($query) {
                $term = '%' . trim($this->productSearch) . '%';
                $query->where(fn ($q) => $q->where('product_name', 'like', $term)
                    ->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term));
            })->orderBy('product_name')->limit(15)->get();
    }

    public function addProduct(int $productId): void
    {
        $this->ensureEditable();
        $product = Product::query()->where('company_id', Auth::user()->company_id)
            ->where('is_active', true)->findOrFail($productId);
        if (isset($this->cart[$product->id])) {
            $this->cart[$product->id]['quantity'] = (float) $this->cart[$product->id]['quantity'] + 1;
        } else {
            $this->cart[$product->id] = ['product_id' => $product->id, 'quantity' => 1,
                'unit_price' => (float) $product->selling_price, 'discount' => 0];
        }
        $this->productSearch = '';
    }

    public function removeProduct(int $productId): void
    {
        $this->ensureEditable();
        unset($this->cart[$productId]);
    }

    public function updatedCart(): void
    {
        foreach ($this->cart as $key => $line) {
            if ((float) ($line['quantity'] ?? 0) <= 0) $this->cart[$key]['quantity'] = 1;
            if ((float) ($line['unit_price'] ?? 0) < 0) $this->cart[$key]['unit_price'] = 0;
            if ((float) ($line['discount'] ?? 0) < 0) $this->cart[$key]['discount'] = 0;
        }
    }

    public function getSummaryProperty(): array
    {
        if ($this->cart === []) return ['subtotal'=>0,'discount'=>0,'tax'=>0,'total'=>0];
        try { return app(QuotationService::class)->calculateCart(Auth::user(), $this->cart); }
        catch (\Throwable $e) { return ['subtotal'=>0,'discount'=>0,'tax'=>0,'total'=>0]; }
    }

    public function saveChanges(): void
    {
        $this->persist(false);
    }

    public function submitForApproval(): void
    {
        $this->persist(true);
    }

    protected function persist(bool $submit): void
    {
        $this->ensureEditable();
        $this->validate([
            'customerId' => ['required','integer'],
            'quotationDate' => ['required','date'],
            'validUntil' => ['required','date','after_or_equal:quotationDate'],
            'customerNotes' => ['nullable','string','max:5000'],
            'internalNotes' => ['nullable','string','max:5000'],
            'termsAndConditions' => ['nullable','string','max:10000'],
            'cart' => ['required','array','min:1'],
        ]);

        $quotation = app(QuotationService::class)->updateEditable(
            quotation: $this->editableQuotation($this->quotationId),
            user: Auth::user(),
            customerId: (int) $this->customerId,
            cart: array_values($this->cart),
            attributes: ['quotation_date'=>$this->quotationDate,'valid_until'=>$this->validUntil,
                'customer_notes'=>$this->customerNotes,'internal_notes'=>$this->internalNotes,
                'terms_and_conditions'=>$this->termsAndConditions],
        );

        if ($submit) {
            $quotation = app(QuotationApprovalService::class)->submit($quotation, Auth::user());
        }
        $this->saved = true;
        $this->statusMessage = $submit
            ? 'Quotation updated and submitted. Current status: '.str_replace('_',' ',$quotation->status).'.'
            : 'Quotation changes saved. Current status: '.str_replace('_',' ',$quotation->status).'.';
        $this->dispatch('quotation-register-updated');
    }

    protected function ensureEditable(): void
    {
        $this->editableQuotation($this->quotationId);
        if ($this->saved) throw ValidationException::withMessages(['quotation'=>'This edit has already been saved.']);
    }

    public function close(): void
    {
        $this->dispatch('close-quotation-edit');
    }

    public function render()
    {
        return view('livewire.quotations.edit-quotation');
    }
}
