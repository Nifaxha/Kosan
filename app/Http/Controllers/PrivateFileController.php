<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Invoice;
use App\Models\TenantProfile;
use App\Models\MaintenanceTicketPhoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    public function ktp(TenantProfile $tenantProfile): BinaryFileResponse
    {
        Gate::authorize('viewKtp', $tenantProfile);

        $disk = Storage::disk('private');
        abort_unless($disk->exists((string) $tenantProfile->ktp_path), 404);

        return response()->file($disk->path((string) $tenantProfile->ktp_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function contractPdf(Request $request, Contract $contract): StreamedResponse
    {
        Gate::authorize('downloadPdf', $contract);

        $disk = Storage::disk('private');
        $path = (string) $contract->signed_pdf_path;
        abort_unless($disk->exists($path), 404);

        $fileName = 'kontrak-'.str_replace(['/', '\\', ' '], '-', $contract->contract_number).'.pdf';
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return $disk->response($path, $fileName, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ], $disposition);
    }

    public function contractSignature(Contract $contract): BinaryFileResponse
    {
        Gate::authorize('view', $contract);

        $disk = Storage::disk('private');
        $path = (string) $contract->signature_image_path;
        abort_unless($path !== '' && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function invoiceReceipt(Request $request, Invoice $invoice): StreamedResponse
    {
        Gate::authorize('downloadReceipt', $invoice);

        $disk = Storage::disk('private');
        $path = (string) $invoice->receipt_pdf_path;
        abort_unless($disk->exists($path), 404);

        $fileName = 'kuitansi-'.str_replace(['/', '\\', ' '], '-', (string) ($invoice->receipt_number ?? $invoice->invoice_number)).'.pdf';
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return $disk->response($path, $fileName, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ], $disposition);
    }

    public function ticketPhoto(MaintenanceTicketPhoto $photo): BinaryFileResponse
    {
        $photo->loadMissing('ticket');
        Gate::authorize('view', $photo->ticket);

        $disk = Storage::disk('private');
        $path = (string) $photo->path;
        abort_unless($path !== '' && $disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }
}