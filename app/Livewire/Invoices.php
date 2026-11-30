<?php

namespace App\Livewire;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\Quotation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class Invoices extends Component
{
    use WithPagination;

    public string $search = '';
    public bool $formOpen = false;
    public ?int $editingId = null;
    public ?int $quotationId = null;
    public string $invoiceNumber = '';
    public string $billTo = '';
    public string $issuedAt = '';
    public bool $includeVat = false;
    public string $discount = '0';
    public string $terms = '';
    public string $productSearch = '';
    public ?int $productSearchIndex = null;
    public array $items = [];

    public function mount(): void
    {
        $this->resetForm();
        if ($quotationId = request()->integer('quotation')) $this->fromQuotation($quotationId);
        elseif ($invoiceId = request()->integer('edit')) $this->edit($invoiceId);
    }

    public function create(): void
    {
        $this->resetForm();
        $this->formOpen = true;
    }

    public function fromQuotation(int $id): void
    {
        $quotation = Quotation::with('items')->findOrFail($id);
        if ($invoice = Invoice::where('quotation_id', $quotation->id)->first()) {
            $this->edit($invoice->id);
            return;
        }
        $this->resetForm();
        $this->quotationId = $quotation->id;
        $this->billTo = $quotation->bill_to;
        $this->issuedAt = today()->toDateString();
        $this->includeVat = $quotation->vat_percent > 0;
        $this->discount = (string) $quotation->discount;
        $this->terms = $quotation->terms ?? '';
        $this->items = $quotation->items->map(fn ($item) => ['product_id' => $item->product_id, 'name' => $item->name, 'unit_price' => (string) $item->unit_price, 'quantity' => (string) $item->quantity])->all();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $invoice = Invoice::with('items')->findOrFail($id);
        $this->editingId = $invoice->id;
        $this->quotationId = $invoice->quotation_id;
        $this->invoiceNumber = $invoice->invoice_number;
        $this->billTo = $invoice->bill_to;
        $this->issuedAt = $invoice->issued_at->toDateString();
        $this->includeVat = $invoice->vat_percent > 0;
        $this->discount = (string) $invoice->discount;
        $this->terms = $invoice->terms ?? '';
        $this->items = $invoice->items->map(fn ($item) => ['product_id' => $item->product_id, 'name' => $item->name, 'unit_price' => (string) $item->unit_price, 'quantity' => (string) $item->quantity])->all();
        $this->formOpen = true;
    }

    public function addItem(): void { $this->items[] = ['product_id' => null, 'name' => '', 'unit_price' => '0', 'quantity' => '1']; }
    public function removeItem(int $index): void { unset($this->items[$index]); $this->items = array_values($this->items); }

    public function selectProduct(int $index, int $productId): void
    {
        $product = Product::findOrFail($productId);
        $this->items[$index] = ['product_id' => $product->id, 'name' => $product->name, 'unit_price' => (string) $product->selling_price, 'quantity' => $this->items[$index]['quantity'] ?? '1'];
        $this->productSearch = '';
        $this->productSearchIndex = null;
    }

    public function updatedItems($value, string $key): void
    {
        if (str_ends_with($key, '.name')) {
            $this->productSearchIndex = (int) explode('.', $key)[0];
            $this->productSearch = (string) $value;
            $this->items[$this->productSearchIndex]['product_id'] = null;
        }
    }

    public function useCustomProduct(int $index): void
    {
        $this->items[$index]['product_id'] = null;
        $this->productSearch = '';
        $this->productSearchIndex = null;
    }

    public function save(): void
    {
        $data = $this->validate([
            'invoiceNumber' => ['required', 'string', 'max:255', Rule::unique('invoices', 'invoice_number')->ignore($this->editingId)],
            'quotationId' => ['nullable', 'integer', 'exists:quotations,id', Rule::unique('invoices', 'quotation_id')->ignore($this->editingId)],
            'billTo' => ['required', 'string', 'max:255'], 'issuedAt' => ['required', 'date'], 'includeVat' => ['boolean'],
            'discount' => ['required', 'numeric', 'min:0', 'max:9999999999'], 'terms' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1', 'max:500'], 'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.name' => ['required', 'string', 'max:255'], 'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        $lines = collect($data['items'])->map(fn ($item) => [...$item, 'quantity' => (int) $item['quantity'], 'unit_price' => round((float) $item['unit_price'], 2), 'amount' => round((float) $item['unit_price'] * (int) $item['quantity'], 2)]);
        $subtotal = round($lines->sum('amount'), 2);
        $discount = round((float) $data['discount'], 2);
        if ($discount > $subtotal) { $this->addError('discount', 'Discount cannot be greater than the subtotal.'); return; }

        DB::transaction(function () use ($data, $lines, $subtotal, $discount) {
            $vatPercent = $data['includeVat'] ? 16 : 0;
            $vat = round(($subtotal - $discount) * $vatPercent / 100, 2);
            $invoice = $this->editingId ? Invoice::lockForUpdate()->findOrFail($this->editingId) : new Invoice();
            if ($this->editingId) $invoice->items()->delete();
            $invoice->fill([
                'invoice_number' => $this->invoiceNumber ?: null, 'quotation_id' => $data['quotationId'], 'bill_to' => trim($data['billTo']),
                'issued_at' => $data['issuedAt'], 'served_by' => auth()->id(), 'subtotal' => $subtotal, 'discount' => $discount,
                'vat_percent' => $vatPercent, 'vat_amount' => $vat, 'total' => $subtotal - $discount + $vat,
                'terms' => filled($data['terms']) ? $data['terms'] : null,
            ])->save();
            foreach ($lines as $line) $invoice->items()->create(['product_id' => $line['product_id'] ?: null, 'name' => trim($line['name']), 'unit_price' => $line['unit_price'], 'quantity' => $line['quantity'], 'amount' => $line['amount']]);
        });
        $this->formOpen = false;
        $this->resetForm();
        session()->flash('status', 'Invoice saved.');
    }

    public function totals(): array
    {
        $subtotal = round(collect($this->items)->sum(fn ($item) => (float) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 0)), 2);
        $discount = round((float) $this->discount, 2);
        $vat = $this->includeVat ? round(max(0, $subtotal - $discount) * .16, 2) : 0;
        return ['subtotal' => $subtotal, 'discount' => $discount, 'vat' => $vat, 'total' => max(0, $subtotal - $discount) + $vat];
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'quotationId', 'invoiceNumber', 'billTo', 'items', 'productSearch', 'discount']);
        $this->productSearchIndex = null;
        $this->issuedAt = today()->toDateString();
        $this->invoiceNumber = 'INV-'.now()->format('ymd').'-'.strtoupper(substr((string) \Illuminate\Support\Str::ulid(), -6));
        $this->includeVat = false;
        $this->terms = config('quotation.terms') ?? '';
        $this->resetValidation();
    }

    public function render()
    {
        $products = Product::query()->where('is_active', true)->when($this->productSearch, fn ($q) => $q->where('name', 'like', '%'.$this->productSearch.'%'))->orderBy('name')->limit(10)->get(['id','name','selling_price']);
        $invoices = Invoice::with('quotation')->withSum('items', 'amount')->when($this->search, fn ($q) => $q->where(fn ($x) => $x->where('invoice_number','like','%'.$this->search.'%')->orWhere('bill_to','like','%'.$this->search.'%')))->latest()->paginate(15);
        return view('livewire.invoices', ['invoices' => $invoices, 'products' => $products, 'totals' => $this->totals()])->layout('layouts.app', ['title' => 'Invoices']);
    }
}
