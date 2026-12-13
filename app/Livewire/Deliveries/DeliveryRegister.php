<?php

namespace App\Livewire\Deliveries;

use App\Models\DeliveryNote;
use App\Models\Sale;
use App\Services\DeliveryNoteService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class DeliveryRegister extends Component
{
    public bool $showCreate = false;
    public ?int $saleId = null;
    public array $quantities = [];
    public string $deliveryDate = '';
    public string $deliveryAddress = '';
    public string $recipientName = '';
    public string $recipientPhone = '';
    public string $deliveryNotesRemarks = '';
    public string $search = '';
    public string $statusFilter = '';

    public function mount(): void { $this->deliveryDate = today()->format('Y-m-d'); }

    public function getDeliveryNotesProperty()
    {
        $user = Auth::user();
        return DeliveryNote::query()->with(['sale.customer', 'creator', 'items'])
            ->where('company_id', $user->company_id)
            ->when($this->search, fn ($q) => $q->where(function ($w) {
                $w->where('delivery_note_number', 'like', '%' . $this->search . '%')
                  ->orWhereHas('sale', fn ($s) => $s->where('sale_number', 'like', '%' . $this->search . '%'));
            }))
            ->when($this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->latest()->limit(100)->get();
    }

    public function getEligibleSalesProperty()
    {
        $user = Auth::user();
        return Sale::query()->with('customer')->where('company_id', $user->company_id)
            ->whereIn('status', ['draft', 'completed'])->where('remarks', 'like', 'Converted from quotation %')->whereHas('items')
            ->latest()->limit(200)->get();
    }

    public function startCreate(): void
    {
        $this->reset(['saleId', 'quantities', 'deliveryAddress', 'recipientName', 'recipientPhone', 'deliveryNotesRemarks']);
        $this->deliveryDate = today()->format('Y-m-d');
        $this->showCreate = true;
    }

    public function updatedSaleId($value): void
    {
        $this->quantities = [];
        if (! $value) return;
        $sale = Sale::query()->where('company_id', Auth::user()->company_id)->with('items.product', 'items.unit')->findOrFail($value);
        foreach ($sale->items as $item) {
            $delivered = (float) \App\Models\DeliveryNoteItem::query()->where('sale_item_id', $item->id)
                ->whereHas('deliveryNote', fn ($q) => $q->where('status', 'confirmed'))->sum('quantity');
            $this->quantities[$item->id] = max(0, round((float) $item->quantity - $delivered, 3));
        }
    }

    public function createDraft(): void
    {
        $this->validate([
            'saleId' => ['required', 'integer'],
            'deliveryDate' => ['required', 'date'],
            'recipientName' => ['nullable', 'string', 'max:255'],
            'recipientPhone' => ['nullable', 'string', 'max:50'],
            'deliveryAddress' => ['nullable', 'string', 'max:5000'],
            'deliveryNotesRemarks' => ['nullable', 'string', 'max:5000'],
        ]);
        $sale = Sale::query()->where('company_id', Auth::user()->company_id)->findOrFail($this->saleId);
        app(DeliveryNoteService::class)->createDraft($sale, [
            'delivery_date' => $this->deliveryDate,
            'delivery_address' => $this->deliveryAddress,
            'recipient_name' => $this->recipientName,
            'recipient_phone' => $this->recipientPhone,
            'notes' => $this->deliveryNotesRemarks,
        ], $this->quantities, Auth::user());
        $this->showCreate = false;
        $this->dispatch('notify', message: 'Draft delivery note created.');
        $this->reset(['saleId', 'quantities', 'deliveryAddress', 'recipientName', 'recipientPhone', 'deliveryNotesRemarks']);
    }

    public function confirmDelivery(int $id): void
    {
        $note = DeliveryNote::query()->where('company_id', Auth::user()->company_id)->findOrFail($id);
        app(DeliveryNoteService::class)->confirm($note, Auth::user());
        $this->dispatch('notify', message: 'Delivery confirmed and applicable stock deducted.');
    }

    public function render()
    {
        return view('livewire.deliveries.delivery-register', [
            'deliveryNotes' => $this->deliveryNotes,
            'eligibleSales' => $this->eligibleSales,
            'selectedSale' => $this->saleId ? Sale::with('items.product', 'items.unit')->find($this->saleId) : null,
        ]);
    }
}
