<?php

declare(strict_types=1);

namespace App\Services\Contract;

use App\Enums\BillingDayMode;
use App\Models\Room;
use App\Models\Setting;
use App\Models\User;
use App\Support\PhoneNormalizer;
use App\Support\Rupiah;
use Carbon\Carbon;

class ContractTemplateService
{
    public const VERSION = '1.0';

    public function defaultTemplate(): string
    {
        return <<<'HTML'
<p>Pada hari ini, dibuat dan disepakati Perjanjian Sewa Kamar Kos antara pihak-pihak di bawah ini:</p>

<h2>1. Identitas Para Pihak</h2>
<table class="info-table">
    <tr><td class="label">Pemilik / Pengelola</td><td>{{nama_pemilik}} ({{nama_kos}})</td></tr>
    <tr><td class="label">Alamat Kos</td><td>{{alamat_kos}}</td></tr>
    <tr><td class="label">Nama Penyewa</td><td>{{nama_penyewa}}</td></tr>
    <tr><td class="label">Nomor WhatsApp</td><td>{{no_wa_penyewa}}</td></tr>
    <tr><td class="label">NIK</td><td>{{nik_penyewa}}</td></tr>
    <tr><td class="label">Alamat Asal</td><td>{{alamat_penyewa}}</td></tr>
    <tr><td class="label">Pekerjaan</td><td>{{pekerjaan_penyewa}}</td></tr>
    <tr><td class="label">Kontak Darurat</td><td>{{kontak_darurat}}</td></tr>
</table>

<h2>2. Objek &amp; Masa Sewa</h2>
<table class="info-table">
    <tr><td class="label">Kamar</td><td>{{nama_kamar}} (Kode: {{kode_kamar}}, Lantai {{lantai}})</td></tr>
    <tr><td class="label">Ukuran</td><td>{{ukuran_kamar}}</td></tr>
    <tr><td class="label">Fasilitas</td><td>{{fasilitas_kamar}}</td></tr>
    <tr><td class="label">Periode Sewa</td><td>{{tanggal_mulai}} s.d. {{tanggal_selesai}}</td></tr>
    <tr><td class="label">Biaya Sewa / Bulan</td><td><strong>{{harga_sewa}}</strong></td></tr>
    <tr><td class="label">Deposit Awal</td><td>{{deposit}}</td></tr>
    <tr><td class="label">Jatuh Tempo Pembayaran</td><td>Setiap tanggal <strong>{{tanggal_jatuh_tempo}}</strong> ({{keterangan_jatuh_tempo}})</td></tr>
</table>

<h2>3. Ketentuan Umum</h2>
<ol>
    <li>Pembayaran sewa wajib dilakukan paling lambat pada tanggal jatuh tempo setiap bulannya melalui QRIS resmi sistem atau pembayaran tunai yang dicatat pengelola.</li>
    <li>Tagihan yang melewati tanggal jatuh tempo akan berubah status menjadi <strong>TERLAMBAT</strong> dan menerima pengingat melalui WhatsApp.</li>
    <li>Penyewa wajib menjaga kebersihan, keamanan, ketertiban lingkungan kos, serta tidak mengalihkan sewa kamar kepada pihak lain tanpa izin pemilik.</li>
    <li>Kerusakan akibat pemakaian normal dapat dilaporkan melalui fitur tiket keluhan pada portal penyewa. Kerusakan akibat kelalaian penyewa menjadi tanggung jawab penyewa.</li>
    <li>Pengakhiran sewa sebelum masa kontrak berakhir wajib diberitahukan kepada pemilik kos minimal 30 (tiga puluh) hari sebelumnya.</li>
</ol>

<p>Dengan menandatangani dokumen ini secara elektronik pada layar perangkat, Pihak Kedua menyatakan telah membaca, memahami, dan menyetujui seluruh isi perjanjian di atas.</p>
HTML;
    }

    public function render(
        string $contractNumber,
        Room $room,
        User $tenant,
        string $startDate,
        string $endDate,
        int $monthlyRent,
        int $depositAmount,
        BillingDayMode $billingDayMode,
        int $billingDay,
    ): string {
        $room->loadMissing('facilities');
        $tenant->loadMissing('tenantProfile');
        $profile = $tenant->tenantProfile;

        $template = Setting::getValue('contract_template', $this->defaultTemplate())
            ?: $this->defaultTemplate();

        $facilitiesText = $room->facilities->pluck('name')->implode(', ');
        if ($facilitiesText === '') {
            $facilitiesText = '-';
        }

        $emergencyContact = '-';
        if ($profile?->emergency_contact_name) {
            $phone = $profile->emergency_contact_phone
                ? ' ('.PhoneNormalizer::toDisplay($profile->emergency_contact_phone).')'
                : '';
            $emergencyContact = $profile->emergency_contact_name.$phone;
        }

        $replacements = [
            '{{nomor_kontrak}}' => e($contractNumber),
            '{{nama_kos}}' => e((string) Setting::getValue('kos_name', config('kos.name', 'KosKu'))),
            '{{alamat_kos}}' => e((string) Setting::getValue('kos_address', 'Alamat Kos belum diatur')),
            '{{nama_pemilik}}' => e((string) Setting::getValue('owner_name', 'Pemilik Kos')),
            '{{nama_penyewa}}' => e($tenant->name),
            '{{no_wa_penyewa}}' => e(PhoneNormalizer::toDisplay($tenant->phone)),
            '{{nik_penyewa}}' => e($profile?->nik ?: '-'),
            '{{alamat_penyewa}}' => e($profile?->address ?: '-'),
            '{{pekerjaan_penyewa}}' => e($profile?->occupation ?: '-'),
            '{{kontak_darurat}}' => e($emergencyContact),
            '{{kode_kamar}}' => e($room->code),
            '{{nama_kamar}}' => e($room->name),
            '{{lantai}}' => e((string) $room->floor),
            '{{ukuran_kamar}}' => e($room->dimensions),
            '{{fasilitas_kamar}}' => e($facilitiesText),
            '{{tanggal_mulai}}' => e(Carbon::parse($startDate)->locale('id')->translatedFormat('d F Y')),
            '{{tanggal_selesai}}' => e(Carbon::parse($endDate)->locale('id')->translatedFormat('d F Y')),
            '{{harga_sewa}}' => e(Rupiah::format($monthlyRent)),
            '{{deposit}}' => e(Rupiah::format($depositAmount)),
            '{{tanggal_jatuh_tempo}}' => e((string) $billingDay),
            '{{keterangan_jatuh_tempo}}' => e($billingDayMode->label()),
        ];

        return strtr($template, $replacements);
    }
}