<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/settings/edit', [
            'settings' => [
                'kos_name' => (string) Setting::getValue('kos_name', config('kos.name', 'KosKu')),
                'kos_address' => (string) Setting::getValue('kos_address', ''),
                'owner_name' => (string) Setting::getValue('owner_name', ''),
                'owner_phone' => (string) Setting::getValue('owner_phone', ''),
                'contract_template' => (string) Setting::getValue('contract_template', ''),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kos_name' => ['required', 'string', 'max:120'],
            'kos_address' => ['required', 'string', 'max:500'],
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_phone' => ['nullable', 'string', 'max:20'],
            'contract_template' => ['nullable', 'string', 'max:20000'],
        ]);

        $rawPhone = preg_replace('/\D+/', '', (string) ($validated['owner_phone'] ?? '')) ?? '';
        if (str_starts_with($rawPhone, '0')) {
            $rawPhone = '62'.substr($rawPhone, 1);
        }

        $pairs = [
            'kos_name' => $validated['kos_name'],
            'kos_address' => $validated['kos_address'],
            'owner_name' => $validated['owner_name'],
            'owner_phone' => $rawPhone,
            'contract_template' => (string) ($validated['contract_template'] ?? ''),
        ];

        foreach ($pairs as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value],
            );
        }

        return back()->with('success', 'Pengaturan kos dan template kontrak berhasil disimpan.');
    }
}