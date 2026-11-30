<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class InvoiceDocumentController extends Controller
{
    public function show(Invoice $invoice): Response
    {
        $invoice->load(['items', 'attendant']);
        $business = config('quotation');
        $business['payment_account'] = $invoice->vat_percent > 0 ? '3204575' : '713026';
        return Pdf::loadView('invoices.document', ['invoice' => $invoice, 'business' => $business])
            ->setPaper('a4')
            ->download($invoice->invoice_number.'.pdf');
    }
}
