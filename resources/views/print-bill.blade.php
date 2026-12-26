<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bill {{ $bill->number }}</title>
    <style>
        @page { size: 80mm auto; margin: 3mm; }
        body { width: 74mm; margin: 0 auto; font: 12px/1.4 "Courier New", monospace; color: #000; }
        h1 { font-size: 16px; margin: 0; }
        .center { text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 1px 0; vertical-align: top; text-align: left; }
        .n { text-align: right; white-space: nowrap; padding-left: 4px; }
        hr { border: 0; border-top: 1px dashed #000; }
        .total { font-size: 16px; font-weight: bold; }
        button { font: 16px system-ui; padding: 10px 20px; margin: 12px 0; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <div class="center">
        <button onclick="print()">Print</button>
        <h1>{{ $settings['restaurant_name'] }}</h1>
        @if ($settings['address']) <div>{{ $settings['address'] }}</div> @endif
        @if ($settings['phone']) <div>Phone: {{ $settings['phone'] }}</div> @endif
        @if ($settings['gstin']) <div>GSTIN: {{ $settings['gstin'] }}</div> @endif
        @if ($bill->status === 'void') <div class="total">CANCELLED BILL</div> @endif
    </div>
    <hr>
    <div>Bill: {{ $bill->number }}</div>
    <div>Date: {{ $bill->created_at->format('d-m-Y g:i a') }}</div>
    <div>Table: {{ $bill->order->table->number }} &nbsp; Waiter: {{ $bill->order->waiter->name }}</div>
    <hr>
    <table>
        <tr><th>Item</th><th class="n">Qty</th><th class="n">Rate</th><th class="n">Amount</th></tr>
        @foreach ($lines as $line)
            <tr><td>{{ $line['name'] }}</td><td class="n">{{ $line['quantity'] }}</td><td class="n">{{ \App\Support\Money::input($line['price']) }}</td><td class="n">{{ \App\Support\Money::input($line['total']) }}</td></tr>
        @endforeach
    </table>
    <hr>
    <table>
        <tr><td>Subtotal</td><td class="n">@money($bill->subtotal)</td></tr>
        @if ($bill->discount) <tr><td>Discount</td><td class="n">-@money($bill->discount)</td></tr> @endif
        @foreach ($taxLines as $percent => $tax)
            @continue(! $tax['half_tax'])
            <tr><td>CGST {{ (float) $percent / 2 }}% on @money($tax['taxable'])</td><td class="n">@money($tax['half_tax'])</td></tr>
            <tr><td>SGST {{ (float) $percent / 2 }}% on @money($tax['taxable'])</td><td class="n">@money($tax['half_tax'])</td></tr>
        @endforeach
        @if ($bill->round_off) <tr><td>Round off</td><td class="n">@money($bill->round_off)</td></tr> @endif
        <tr class="total"><td>TOTAL</td><td class="n">@money($bill->total)</td></tr>
        @foreach ($bill->payments as $payment)
            <tr><td>Paid by {{ \App\Actions\TakePayment::METHODS[$payment->method] }}</td><td class="n">@money($payment->amount)</td></tr>
        @endforeach
    </table>
    <hr>
    <div class="center">{{ $settings['bill_footer'] }}</div>
</body>
</html>
