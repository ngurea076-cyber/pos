<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 38px 50px; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #070754; font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        .top { height: 78px; position: relative; }
        .title { color: #c9000c; font-size: 36px; font-weight: 500; letter-spacing: 6px; line-height: 1; padding-top: 16px; }
        .logo { position: absolute; right: 0; top: 3px; height: 58px; width: 78px; text-align: center; }
        .logo img { max-height: 58px; max-width: 78px; }
        .logo-text { color: #070754; font-size: 12px; font-weight: bold; padding-top: 20px; }
        .strip { background: #070754; color: white; font-size: 11px; font-weight: bold; letter-spacing: .4px; padding: 9px 10px; }
        .right { float: right; }
        .info { margin-top: 25px; width: 100%; }
        .info td { padding-right: 20px; vertical-align: top; width: 50%; }
        .info td:last-child { padding-right: 0; }
        .section-title { color: #070754; font-size: 14px; font-weight: bold; margin-bottom: 8px; }
        .line { font-size: 12px; line-height: 1.8; }
        .items { border-collapse: collapse; margin-top: 28px; width: 100%; }
        .items th { background: #070754; color: white; font-size: 10px; padding: 9px 7px; text-align: left; text-transform: uppercase; }
        .items th.center, .items td.center { text-align: center; }
        .items th.money, .items td.money { text-align: right; white-space: nowrap; }
        .items td { border: 1px solid #d8dbe3; padding: 9px 7px; vertical-align: top; font-size: 11px; }
        .item-name { font-weight: bold; }
        .totals { border-collapse: collapse; margin: 20px 0 0 auto; width: 42%; }
        .totals td { color: #070754; font-size: 11px; padding: 6px 7px; text-align: right; }
        .totals td:first-child { text-align: left; }
        .total-row td { background: #ffe0e3; color: #c9000c; font-size: 14px; font-weight: bold; padding: 9px 7px; }
        .terms { color: #070754; font-size: 10px; line-height: 1.8; margin-top: 32px; }
        .terms-title { font-size: 13px; font-weight: bold; margin-bottom: 6px; }
    </style>
</head>
<body>
    <div class="top">
        <div class="title">INVOICE</div>
        <div class="logo">
            @if(extension_loaded('gd'))<img src="{{ public_path($business['logo']) }}" alt="{{ $business['business_name'] }} logo">@else<div class="logo-text">{{ strtoupper($business['business_name']) }}</div>@endif
        </div>
    </div>
    <div class="strip">INVOICE NO: {{ $invoice->invoice_number }}<span class="right">DATE: {{ $invoice->issued_at->format('d/m/Y') }}</span></div>
    <table class="info"><tr>
        <td><div class="section-title">BILLED TO</div><div class="line"><b>{{ $invoice->bill_to }}</b></div></td>
        <td><div class="section-title">PAYMENT DETAILS</div><div class="line"><b>Bank:</b> {{ $business['payment_method'] }}<br><b>Paybill:</b> {{ $business['paybill'] }}<br><b>Account:</b> {{ $business['payment_account'] }}<br><b>Account Name:</b> {{ $business['payment_account_name'] }}</div></td>
    </tr></table>
    <table class="items"><thead><tr><th class="center" style="width:8%">No.</th><th style="width:40%">Description</th><th class="center" style="width:13%">Quantity</th><th class="money" style="width:19%">Unit Price</th><th class="money" style="width:20%">Total</th></tr></thead><tbody>
        @foreach($invoice->items as $item)<tr><td class="center">{{ $loop->iteration }}</td><td class="item-name">{{ $item->name }}</td><td class="center">{{ $item->quantity }}</td><td class="money">KES {{ number_format($item->unit_price, 2) }}</td><td class="money">KES {{ number_format($item->amount, 2) }}</td></tr>@endforeach
    </tbody></table>
    <table class="totals"><tr><td>Subtotal</td><td>KES {{ number_format($invoice->subtotal, 2) }}</td></tr>
        @if($invoice->discount > 0)<tr><td>Discount</td><td>- KES {{ number_format($invoice->discount, 2) }}</td></tr>@endif
        @if($invoice->vat_percent > 0)<tr><td>VAT ({{ $invoice->vat_percent }}%)</td><td>KES {{ number_format($invoice->vat_amount, 2) }}</td></tr>@endif
        <tr class="total-row"><td>TOTAL</td><td>KES {{ number_format($invoice->total, 2) }}</td></tr>
    </table>
    <div class="terms"><div class="terms-title">TERMS &amp; CONDITIONS</div>This invoice is valid for 5 days from the date of issue.<br>Prices are stated in Kenyan Shillings (KES).<br>Thank you for considering our offer.</div>
</body>
</html>
