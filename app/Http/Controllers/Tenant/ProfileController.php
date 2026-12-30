<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Support\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        $user = $request->user()->load('tenantProfile');
        $profile = $user->tenantProfile;

        return Inertia::render('tenant/profile', [
            'profile' => [
                'id' => $profile?->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'email' => $user->email ?? '',
                'nik' => $profile?->nik ?? '',
                'address' => $profile?->address ?? '',
                'occupation' => $profile?->occupation ?? '',
                'emergency_contact_name' => $profile?->emergency_contact_name ?? '',
                'emergency_contact_phone' => $profile?->emergency_contact_phone ?? '',
                'has_ktp' => $profile?->ktp_path !== null && $profile->ktp_path !== '',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email,'.$request->user()->id],
            'nik' => ['nullable', 'digits:16'],
            'address' => ['nullable', 'string', 'max:1000'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:25'],
            'ktp_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
        ]);

        $profile = $user->tenantProfile()->firstOrCreate(['user_id' => $user->id]);
        $ktpPath = $profile->ktp_path;

        if ($request->hasFile('ktp_photo')) {
            if ($ktpPath && Storage::disk('private')->exists($ktpPath)) {
                Storage::disk('private')->delete($ktpPath);
            }

            $ktpPath = $request->file('ktp_photo')->store("ktp/{$user->id}", 'private');
        }

        $profile->update([
            'nik' => $validated['nik'] ?? null,
            'ktp_path' => $ktpPath,
            'address' => $validated['address'] ?? null,
            'occupation' => $validated['occupation'] ?? null,
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => ! empty($validated['emergency_contact_phone'])
                ? PhoneNormalizer::normalize($validated['emergency_contact_phone'])
                : null,
        ]);

        return back()->with('success', 'Profil & dokumen berhasil diperbarui.');
    }
}