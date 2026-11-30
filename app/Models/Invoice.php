<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Invoice extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['issued_at' => 'date', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'vat_amount' => 'decimal:2', 'total' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice) {
            $invoice->invoice_number ??= 'INV-'.now()->format('ymd').'-'.strtoupper(substr((string) Str::ulid(), -6));
        });
    }

    public function items() { return $this->hasMany(InvoiceItem::class); }
    public function quotation() { return $this->belongsTo(Quotation::class); }
    public function attendant() { return $this->belongsTo(User::class, 'served_by'); }
}
