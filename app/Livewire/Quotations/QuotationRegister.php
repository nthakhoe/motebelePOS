<?php

namespace App\Livewire\Quotations;

use App\Models\Quotation;
use App\Services\QuotationConversionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class QuotationRegister extends Component
{
    protected $listeners = ['quotation-register-updated' => 'refreshRegister', 'close-quotation-edit' => 'closeEditForm'];

    public function refreshRegister(): void { $this->closeEditForm(); }
    use WithPagination;

    public string $search = '';
    public string $statusFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public int $perPage = 15;

    public bool $showAcceptanceForm = false;
    public bool $showEditForm = false;
    public ?int $editQuotationId = null;
    public ?int $acceptanceQuotationId = null;
    public string $acceptedByName = '';
    public ?string $acceptanceNotes = null;

    protected $queryString = [
        'search' => ['except' => ''],
        'statusFilter' => ['except' => ''],
    ];

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }
    public function updatingDateFrom(): void { $this->resetPage(); }
    public function updatingDateTo(): void { $this->resetPage(); }

    private function companyQuery()
    {
        $user = Auth::user();
        abort_unless($user && $user->company_id, 403);

        return Quotation::query()
            ->where('company_id', $user->company_id)
            ->with(['customer', 'creator', 'items', 'convertedSale']);
    }

    public function getRowsProperty()
    {
        $query = $this->companyQuery()
            ->when(trim($this->search) !== '', function ($query) {
                $term = '%' . trim($this->search) . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('quotation_number', 'like', $term)
                        ->orWhereHas('customer', function ($customer) use ($term) {
                            $customer->where('business_name', 'like', $term)
                                ->orWhere('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('customer_code', 'like', $term);
                        });
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->dateFrom !== '', fn ($q) => $q->whereDate('quotation_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($q) => $q->whereDate('quotation_date', '<=', $this->dateTo))
            ->latest('quotation_date')
            ->latest('id');

        return $query->paginate($this->perPage);
    }

    public function getSummaryProperty(): array
    {
        $base = $this->companyQuery();
        $today = now()->toDateString();

        return [
            'count' => (clone $base)->count(),
            'value' => (float) (clone $base)->sum('total'),
            'pending' => (clone $base)->where('status', 'pending_approval')->count(),
            'awaiting_customer' => (clone $base)->whereIn('status', ['approved', 'sent'])->count(),
            'accepted' => (clone $base)->where('status', 'accepted')->count(),
            'accepted_value' => (float) (clone $base)->where('status', 'accepted')->sum('total'),
        ];
    }


    public function editQuotation(int $quotationId): void
    {
        $quotation = $this->companyQuery()->findOrFail($quotationId);
        if (! in_array($quotation->status, ['draft', 'rejected'], true)) {
            throw ValidationException::withMessages(['quotation' => 'Only draft or rejected quotations can be edited.']);
        }
        $this->editQuotationId = $quotation->id;
        $this->showEditForm = true;
    }

    public function closeEditForm(): void
    {
        $this->showEditForm = false;
        $this->editQuotationId = null;
    }

    public function markAsSent(int $quotationId): void
    {
        $quotation = $this->companyQuery()->lockForUpdate()->findOrFail($quotationId);

        if (! in_array($quotation->status, ['approved', 'sent'], true)) {
            throw ValidationException::withMessages([
                'quotation' => 'Only an approved quotation can be marked as sent.',
            ]);
        }

        if ($quotation->status === 'approved') {
            $quotation->update([
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        }

        $this->dispatch('quotation-register-updated');
        session()->flash('success', 'Quotation marked as sent.');
    }

    public function openAcceptanceForm(int $quotationId): void
    {
        $quotation = $this->companyQuery()->findOrFail($quotationId);

        if (! in_array($quotation->status, ['approved', 'sent'], true)) {
            throw ValidationException::withMessages([
                'quotation' => 'Only an approved or sent quotation can be accepted.',
            ]);
        }

        $this->acceptanceQuotationId = $quotation->id;
        $this->acceptedByName = '';
        $this->acceptanceNotes = null;
        $this->showAcceptanceForm = true;
    }

    public function confirmAcceptance(): void
    {
        $this->validate([
            'acceptanceQuotationId' => ['required', 'integer'],
            'acceptedByName' => ['required', 'string', 'max:255'],
            'acceptanceNotes' => ['nullable', 'string', 'max:5000'],
        ]);

        $quotation = $this->companyQuery()->findOrFail($this->acceptanceQuotationId);

        if (! in_array($quotation->status, ['approved', 'sent'], true)) {
            throw ValidationException::withMessages([
                'quotation' => 'This quotation is no longer awaiting customer acceptance.',
            ]);
        }

        $quotation->update([
            'status' => 'accepted',
            'accepted_at' => now(),
            'accepted_by_name' => trim($this->acceptedByName),
            'acceptance_notes' => $this->acceptanceNotes,
        ]);

        $this->showAcceptanceForm = false;
        $this->acceptanceQuotationId = null;
        session()->flash('success', 'Quotation marked as accepted. It is now ready for the sales conversion step.');
    }

    public function convertAcceptedQuotation(int $quotationId): void
    {
        $quotation = $this->companyQuery()->findOrFail($quotationId);

        if ($quotation->status === 'converted' && $quotation->converted_sale_id) {
            session()->flash('success', 'This quotation has already been converted to sale ' . $quotation->convertedSale?->sale_number . '.');
            return;
        }

        if ($quotation->status !== 'accepted') {
            throw ValidationException::withMessages([
                'quotation' => 'Only accepted quotations can be converted into sales.',
            ]);
        }

        $sale = app(QuotationConversionService::class)->convert($quotation, Auth::user());

        $this->dispatch('quotation-register-updated');
        session()->flash('success', 'Quotation converted successfully. Sale number: ' . $sale->sale_number . '. No stock was deducted and no payment or Lekuka receipt was created.');
    }

    public function cancelAcceptance(): void
    {
        $this->showAcceptanceForm = false;
        $this->acceptanceQuotationId = null;
    }

    public function render()
    {
        return view('livewire.quotations.quotation-register', [
            'quotations' => $this->rows,
            'summary' => $this->summary,
        ]);
    }
}
