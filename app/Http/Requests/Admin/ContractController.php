<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\BillingDayMode;
use App\Enums\ContractStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreContractRequest;
use App\Models\Contract;
use App\Models\Room;
use App\Models\User;
use App\Services\Contract\ContractService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ContractController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();

        $contracts = Contract::query()
            ->with(['room:id,code,name', 'tenant:id,name,phone'])
            ->when(
                in_array($statusFilter, array_column(ContractStatus::cases(), 'value'), true),
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/contracts/index', [
            'contracts' => $contracts,
            'statusFilter' => $statusFilter,
            'statusOptions' => array_map(
                static fn (ContractStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                ContractStatus::cases(),
            ),
        ]);
    }

    public function create(): Response
    {
        $today = Carbon::now(config('kos.timezone', 'Asia/Jakarta'));

        return Inertia::render('admin/contracts/create', [
            'rooms' => Room::query()
                ->orderBy('code')
                ->get(['id', 'code', 'name', 'monthly_price', 'deposit_amount', 'status']),
            'tenants' => User::query()
                ->where('role', UserRole::Tenant)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone']),
            'billingModes' => array_map(
                static fn (BillingDayMode $mode): array => ['value' => $mode->value, 'label' => $mode->label()],
                BillingDayMode::cases(),
            ),
            'defaults' => [
                'start_date' => $today->format('Y-m-d'),
                'end_date' => $today->copy()->addYear()->subDay()->format('Y-m-d'),
            ],
        ]);
    }

    public function store(StoreContractRequest $request, ContractService $contractService): RedirectResponse
    {
        $contract = $contractService->create($request->validated(), $request->user());

        return redirect()
            ->route('admin.contracts.show', $contract->id)
            ->with('success', "Kontrak {$contract->contract_number} berhasil dibuat.");
    }

    public function show(Contract $contract): Response
    {
        $contract->load(['room:id,code,name,slug,floor,dimensions,status', 'tenant.tenantProfile']);

        return Inertia::render('admin/contracts/show', [
            'contract' => $contract,
            'has_signature' => $contract->signature_image_path !== null && $contract->signature_image_path !== '',
            'tenant_profile_id' => $contract->tenant->tenantProfile?->id,
            'tenant_has_ktp' => $contract->tenant->tenantProfile?->ktp_path !== null && $contract->tenant->tenantProfile->ktp_path !== '',
        ]);
    }

    public function send(Contract $contract, ContractService $contractService): RedirectResponse
    {
        $contractService->sendForSignature($contract);

        return back()->with('success', 'Kontrak dikirim ke penyewa untuk ditandatangani & notifikasi WA masuk antrean.');
    }

    public function terminate(Request $request, Contract $contract, ContractService $contractService): RedirectResponse
    {
        $validated = $request->validate([
            'termination_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $contractService->terminate($contract, $request->user(), $validated['termination_notes'] ?? null);

        return back()->with('success', 'Kontrak berhasil diakhiri.');
    }
}