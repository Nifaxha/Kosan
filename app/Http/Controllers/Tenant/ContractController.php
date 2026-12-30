<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Services\Contract\ContractService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ContractController extends Controller
{
    public function index(Request $request): Response
    {
        $contracts = $request->user()
            ->contracts()
            ->with('room:id,code,name,floor,dimensions')
            ->latest('id')
            ->get();

        return Inertia::render('tenant/contracts/index', [
            'contracts' => $contracts,
        ]);
    }

    public function show(Contract $contract): Response
    {
        Gate::authorize('view', $contract);
        $contract->load('room:id,code,name,floor,dimensions');

        return Inertia::render('tenant/contracts/show', [
            'contract' => $contract,
            'can_sign' => Gate::allows('sign', $contract),
            'has_signature' => $contract->signature_image_path !== null && $contract->signature_image_path !== '',
        ]);
    }

    public function sign(Request $request, Contract $contract, ContractService $contractService): RedirectResponse
    {
        Gate::authorize('sign', $contract);

        $validated = $request->validate([
            'signature' => ['required', 'string'],
            'agreed' => ['accepted'],
        ], [
            'signature.required' => 'Silakan buat tanda tangan pada kotak yang tersedia.',
            'agreed.accepted' => 'Anda wajib menyetujui seluruh isi kontrak sebelum menandatangani.',
        ]);

        $contractService->sign(
            $contract,
            $request->user(),
            $validated['signature'],
            (string) $request->ip(),
            $request->userAgent(),
        );

        return back()->with('success', 'Kontrak berhasil ditandatangani! PDF final telah disimpan secara aman.');
    }
}