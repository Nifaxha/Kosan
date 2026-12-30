<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kontrak Sewa {{ $contract->contract_number }}</title>
    <style>
        @page {
            margin: 22mm 18mm 20mm 18mm;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10.5px;
            line-height: 1.55;
            color: #1f2937;
        }
        .header {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 16px;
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
        .doc-title {
            text-align: center;
            margin: 12px 0 14px 0;
        }
        .doc-title h1 {
            font-size: 14px;
            text-transform: uppercase;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .doc-title p {
            font-size: 10px;
            margin: 3px 0 0 0;
            color: #475569;
        }
        .content p {
            margin: 0 0 8px 0;
            text-align: justify;
        }
        .content h2 {
            font-size: 11px;
            margin: 12px 0 5px 0;
            color: #0f172a;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2px;
        }
        .content ol {
            margin: 4px 0 10px 18px;
            padding: 0;
        }
        .content li {
            margin-bottom: 4px;
        }
        table.info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0 12px 0;
        }
        table.info-table td {
            padding: 4px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
            font-size: 10px;
        }
        table.info-table td.label {
            width: 34%;
            background-color: #f8fafc;
            font-weight: bold;
        }
        table.signatures {
            width: 100%;
            margin-top: 24px;
            border-collapse: collapse;
        }
        table.signatures td {
            width: 50%;
            vertical-align: top;
            text-align: center;
            padding: 6px 10px;
        }
        .sig-box {
            height: 78px;
            margin: 8px auto;
            text-align: center;
        }
        .sig-box img {
            max-height: 72px;
            max-width: 190px;
        }
        .sig-line {
            border-top: 1px solid #334155;
            width: 78%;
            margin: 0 auto 4px auto;
        }
        .audit-box {
            margin-top: 18px;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 8px 10px;
            font-size: 8.8px;
            color: #334155;
        }
        .audit-box table {
            width: 100%;
            border-collapse: collapse;
        }
        .audit-box td {
            padding: 2px 4px;
            vertical-align: top;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">{{ $kosName }}</p>
        <p class="subtitle">{{ $kosAddress }}</p>
    </div>

    <div class="doc-title">
        <h1>Perjanjian Sewa Kamar Kos</h1>
        <p>Nomor: {{ $contract->contract_number }} · Versi Template {{ $contract->template_version }}</p>
    </div>

    <div class="content">
        {!! $contract->rendered_content !!}
    </div>

    <table class="signatures">
        <tr>
            <td>
                <div><strong>PIHAK PERTAMA</strong></div>
                <div>Pemilik / Pengelola {{ $kosName }}</div>
                <div class="sig-box" style="padding-top: 30px; color: #64748b; font-size: 9px;">
                    (Diterbitkan secara elektronik oleh sistem)
                </div>
                <div class="sig-line"></div>
                <div><strong>{{ $ownerName }}</strong></div>
            </td>
            <td>
                <div><strong>PIHAK KEDUA</strong></div>
                <div>Penyewa</div>
                <div class="sig-box">
                    @if($signatureDataUri)
                        <img src="{{ $signatureDataUri }}" alt="Tanda Tangan Penyewa">
                    @endif
                </div>
                <div class="sig-line"></div>
                <div><strong>{{ $contract->tenant->name }}</strong></div>
            </td>
        </tr>
    </table>

    <div class="audit-box">
        <strong>Catatan Verifikasi Tanda Tangan Elektronik</strong>
        <table>
            <tr>
                <td style="width: 28%;">Nomor Kontrak</td>
                <td>: {{ $contract->contract_number }}</td>
            </tr>
            <tr>
                <td>Ditandatangani Oleh</td>
                <td>: {{ $contract->tenant->name }} (WA: {{ $contract->tenant->phone }})</td>
            </tr>
            <tr>
                <td>Waktu Tanda Tangan</td>
                <td>: {{ $signedAtFormatted }}</td>
            </tr>
            <tr>
                <td>Alamat IP</td>
                <td>: {{ $signedIp }}</td>
            </tr>
            <tr>
                <td>Perangkat / Browser</td>
                <td>: {{ $signedUserAgent }}</td>
            </tr>
            <tr>
                <td>Integritas Dokumen</td>
                <td>: Hash SHA-256 file PDF final tercatat secara aman pada server {{ $kosName }}.</td>
            </tr>
        </table>
    </div>
</body>
</html>