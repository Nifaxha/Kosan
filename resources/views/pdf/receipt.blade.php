<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kuitansi {{ $invoice->receipt_number }}</title>
    <style>
        @page {
            margin: 18mm 18mm 18mm 18mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.5;
        }
        .header {
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 18px;
        }
        .brand {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
        }
        .subtitle {
            font-size: 10px;
            color: #475569;
            margin: 2px 0 0 0;
        }
        .badge-paid {
            display: inline-block;
            border: 2px solid #059669;
            color: #059669;
            font-weight: bold;
            font-size: 12px;
            padding: 3px 10px;
            letter-spacing: 1px;
        }
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.meta td {
            padding: 4px 6px;
            vertical-align: top;
            font-size: 10.5px;
        }
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin: 14px 0 18px 0;
        }
        table.items th, table.items td {
            border: 1px solid #cbd5e1;
            padding: 7px 9px;
            font-size: 10.5px;
        }
        table.items th {
            background-color: #f8fafc;
            text-align: left;
            color: #0f172a;
        }
        table.items td.right, table.items th.right {
            text-align: right;
        }
        .total-row td {
            font-weight: bold;
            background-color: #f0fdf4;
            color: #065f46;
            font-size: 12px;
        }
        .footer {
            margin-top: 26px;
            border-top: 1px dashed #cbd5e1;
            padding-top: 10px;
            font-size: 9.5px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <table style="width: 100%; border-collapse: collapse;" class="header">
        <tr>
            <td>
                <p class="brand">{{ $kosName }}</p>
                <p class="subtitle">{{ $kosAddress }}</p>
            </td>
            <td style="text-align: right; vertical-align: middle;">
                <span class="badge-paid">LUNAS</span>
            </td>
        </tr>
    </table>

    <h1 style="font-size: 15px; margin: 0 0 12px 0; text-transform: uppercase;">
        Kuitansi Pembayaran Sewa Kos
    </h1>

    <table class="meta">
        <tr>
            <td style="width: 24%; color: #64748b;">Nomor Kuitansi</td>
            <td style="width: 26%;"><strong>{{ $invoice->receipt_number }}</strong></td>
            <td style="width: 24%; color: #64748b;">Nomor Tagihan</td>
            <td style="width: 26%;">{{ $invoice->invoice_number }}</td>
        </tr>
        <tr>
            <td style="color: #64748b;">Nama Penyewa</td>
            <td><strong>{{ $invoice->tenant->name }}</strong></td>
            <td style="color: #64748b;">Tanggal Bayar</td>
            <td>{{ $paidAtFormatted }}</td>
        </tr>
        <tr>
            <td style="color: #64748b;">Nomor WA</td>
            <td>{{ $invoice->tenant->phone }}</td>
            <td style="color: #64748b;">Metode Bayar</td>
            <td>{{ $payment->method_label }}</td>
        </tr>
        <tr>
            <td style="color: #64748b;">Kamar</td>
            <td>{{ $invoice->room->name }} ({{ $invoice->room->code }})</td>
            <td style="color: #64748b;">Referensi</td>
            <td>{{ $payment->midtrans_transaction_id ?: $payment->order_id }}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Keterangan</th>
                <th class="right" style="width: 30%;">Nominal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Sewa kamar {{ $invoice->room->code }} — Periode {{ $invoice->period_label }}</td>
                <td class="right">{{ $baseFormatted }}</td>
            </tr>
            @if($invoice->extra_amount > 0)
            <tr>
                <td>Biaya tambahan {{ $invoice->notes ? '('.$invoice->notes.')' : '' }}</td>
                <td class="right">{{ $extraFormatted }}</td>
            </tr>
            @endif
            @if($invoice->discount_amount > 0)
            <tr>
                <td>Potongan / Diskon</td>
                <td class="right">- {{ $discountFormatted }}</td>
            </tr>
            @endif
            <tr class="total-row">
                <td>Total Dibayar</td>
                <td class="right">{{ $totalFormatted }}</td>
            </tr>
        </tbody>
    </table>

    <p style="font-size: 10px; color: #334155;">
        Kuitansi ini diterbitkan secara elektronik oleh sistem {{ $kosName }} dan sah sebagai bukti pembayaran sewa tanpa memerlukan tanda tangan basah.
    </p>

    <div class="footer">
        Dicetak oleh sistem {{ $kosName }} · Kontrak: {{ $invoice->contract->contract_number }} · Pengelola: {{ $ownerName }}
    </div>
</body>
</html>