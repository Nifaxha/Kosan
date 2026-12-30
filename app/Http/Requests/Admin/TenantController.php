<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTenantRequest;
use App\Http\Requests\Admin\UpdateTenantRequest;
use App\Models\TenantProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('q')->toString());

        $tenants = User::query()
            ->where('role', UserRole::Tenant)
            ->with([
                'tenantProfile',
                'contracts' => fn ($q) => $q->with('room:id,code,name')->latest('id'),
            ])
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (User $tenant): array {
                $latestContract = $tenant->contracts->first();
                $profile = $tenant->tenantProfile;

                return [
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'phone' => $tenant->phone,
                    'email' => $tenant->email,
                    'is_active' => $tenant->is_active,
                    'has_ktp' => $profile?->ktp_path !== null && $profile->ktp_path !== '',
                    'profile_id' => $profile?->id,
                    'occupation' => $profile?->occupation,
                    'latest_contract' => $latestContract ? [
                        'id' => $latestContract->id,
                        'contract_number' => $latestContract->contract_number,
                        'status' => $latestContract->status->value,
                        'status_label' => $latestContract->status_label,
                        'room_code' => $latestContract->room->code,
                        'room_name' => $latestContract->room->name,
                    ] : null,
                ];
            });

        return Inertia::render('admin/tenants/index', [
            'tenants' => $tenants,
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/tenants/form', [
            'tenant' => null,
        ]);
    }

    public function store(StoreTenantRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $tenant = DB::transaction(function () use ($request, $data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'password' => $data['password'],
                'role' => UserRole::Tenant,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $ktpPath = null;
            if ($request->hasFile('ktp_photo')) {
                $ktpPath = $request->file('ktp_photo')->store("ktp/{$user->id}", 'private');
            }

            TenantProfile::query()->create([
                'user_id' => $user->id,
                'nik' => $data['nik'] ?? null,
                'ktp_path' => $ktpPath,
                'address' => $data['address'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
            ]);

            return $user;
        });

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "Akun penyewa {$tenant->name} berhasil dibuat.");
    }

    public function edit(User $tenant): Response
    {
        abort_unless($tenant->isTenant(), 404);
        $tenant->load('tenantProfile');
        $profile = $tenant->tenantProfile;

        return Inertia::render('admin/tenants/form', [
            'tenant' => [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'phone' => $tenant->phone,
                'email' => $tenant->email ?? '',
                'is_active' => $tenant->is_active,
                'profile_id' => $profile?->id,
                'nik' => $profile?->nik ?? '',
                'address' => $profile?->address ?? '',
                'occupation' => $profile?->occupation ?? '',
                'emergency_contact_name' => $profile?->emergency_contact_name ?? '',
                'emergency_contact_phone' => $profile?->emergency_contact_phone ?? '',
                'has_ktp' => $profile?->ktp_path !== null && $profile->ktp_path !== '',
            ],
        ]);
    }

    public function update(UpdateTenantRequest $request, User $tenant): RedirectResponse
    {
        abort_unless($tenant->isTenant(), 404);
        $data = $request->validated();

        DB::transaction(function () use ($request, $tenant, $data): void {
            $userPayload = [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ];

            if (! empty($data['password'])) {
                $userPayload['password'] = $data['password'];
            }

            $tenant->update($userPayload);

            $profile = $tenant->tenantProfile()->firstOrCreate(['user_id' => $tenant->id]);
            $ktpPath = $profile->ktp_path;

            if ($request->hasFile('ktp_photo')) {
                if ($ktpPath && Storage::disk('private')->exists($ktpPath)) {
                    Storage::disk('private')->delete($ktpPath);
                }

                $ktpPath = $request->file('ktp_photo')->store("ktp/{$tenant->id}", 'private');
            }

            $profile->update([
                'nik' => $data['nik'] ?? null,
                'ktp_path' => $ktpPath,
                'address' => $data['address'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'emergency_contact_name' => $data['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $data['emergency_contact_phone'] ?? null,
            ]);
        });

        return redirect()
            ->route('admin.tenants.index')
            ->with('success', "Data penyewa {$tenant->name} berhasil diperbarui.");
    }
}