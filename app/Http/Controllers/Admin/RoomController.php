<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\RoomStatus;
use App\Enums\SurveyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoomRequest;
use App\Http\Requests\Admin\UpdateRoomRequest;
use App\Models\Facility;
use App\Models\Room;
use App\Models\RoomPhoto;
use App\Services\Room\RoomStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function index(): Response
    {
        $rooms = Room::query()
            ->with(['coverPhoto', 'facilities'])
            ->withCount([
                'surveyBookings as active_surveys_count' => fn ($q) => $q->whereIn('status', [
                    SurveyStatus::Pending->value,
                    SurveyStatus::Approved->value,
                    SurveyStatus::Rescheduled->value,
                ]),
            ])
            ->orderBy('floor')
            ->orderBy('code')
            ->get();

        return Inertia::render('admin/rooms/index', [
            'rooms' => $rooms,
            'statusOptions' => array_map(
                static fn (RoomStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                RoomStatus::cases(),
            ),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/rooms/form', [
            'room' => null,
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'statusOptions' => array_map(
                static fn (RoomStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                RoomStatus::cases(),
            ),
        ]);
    }

    public function store(StoreRoomRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $room = Room::query()->create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name'], $data['code']),
            'floor' => $data['floor'],
            'dimensions' => $data['dimensions'],
            'size_m2' => $data['size_m2'] ?? null,
            'monthly_price' => $data['monthly_price'],
            'deposit_amount' => $data['deposit_amount'] ?? 0,
            'status' => $data['status'],
            'description' => $data['description'] ?? null,
            'is_published' => $data['is_published'] ?? true,
        ]);

        $room->facilities()->sync($data['facility_ids'] ?? []);
        $this->storeUploadedPhotos($room, $request->file('photos', []));

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', "Kamar {$room->name} berhasil ditambahkan.");
    }

    public function edit(Room $room): Response
    {
        $room->load(['photos', 'facilities:id']);

        return Inertia::render('admin/rooms/form', [
            'room' => [
                ...$room->toArray(),
                'facility_ids' => $room->facilities->pluck('id')->all(),
            ],
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'statusOptions' => array_map(
                static fn (RoomStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                RoomStatus::cases(),
            ),
        ]);
    }

    public function update(
        UpdateRoomRequest $request,
        Room $room,
        RoomStatusService $roomStatusService,
    ): RedirectResponse {
        $data = $request->validated();
        $newStatus = RoomStatus::from($data['status']);

        $room->update([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'slug' => $this->uniqueSlug($data['name'], $data['code'], $room->id),
            'floor' => $data['floor'],
            'dimensions' => $data['dimensions'],
            'size_m2' => $data['size_m2'] ?? null,
            'monthly_price' => $data['monthly_price'],
            'deposit_amount' => $data['deposit_amount'] ?? 0,
            'description' => $data['description'] ?? null,
            'is_published' => $data['is_published'] ?? true,
        ]);

        $room->facilities()->sync($data['facility_ids'] ?? []);
        $this->storeUploadedPhotos($room, $request->file('photos', []));

        $cancelled = 0;
        if ($room->status !== $newStatus) {
            $result = $roomStatusService->changeStatus($room, $newStatus, $request->user());
            $cancelled = $result['cancelled_bookings'];
        }

        $message = $cancelled > 0
            ? "Kamar diperbarui menjadi Terisi. {$cancelled} jadwal survei dibatalkan otomatis & notifikasi WA masuk antrean."
            : "Kamar {$room->name} berhasil diperbarui.";

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', $message);
    }

    public function updateStatus(
        Request $request,
        Room $room,
        RoomStatusService $roomStatusService,
    ): RedirectResponse {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(RoomStatus::class)],
        ]);

        $newStatus = RoomStatus::from($validated['status']);
        $result = $roomStatusService->changeStatus($room, $newStatus, $request->user());

        $message = $result['cancelled_bookings'] > 0
            ? "Status kamar diubah menjadi {$newStatus->label()}. {$result['cancelled_bookings']} jadwal survei dibatalkan otomatis & WA rekomendasi kamar kosong masuk antrean."
            : "Status kamar {$room->name} diubah menjadi {$newStatus->label()}.";

        return back()->with('success', $message);
    }

    public function destroy(Room $room): RedirectResponse
    {
        $room->delete();

        return redirect()
            ->route('admin.rooms.index')
            ->with('success', "Kamar {$room->name} berhasil dihapus.");
    }

    public function setCoverPhoto(Room $room, RoomPhoto $photo): RedirectResponse
    {
        abort_unless($photo->room_id === $room->id, 404);

        $room->photos()->update(['is_cover' => false]);
        $photo->update(['is_cover' => true]);

        return back()->with('success', 'Foto sampul berhasil diperbarui.');
    }

    public function destroyPhoto(Room $room, RoomPhoto $photo): RedirectResponse
    {
        abort_unless($photo->room_id === $room->id, 404);

        $wasCover = $photo->is_cover;
        Storage::disk('public')->delete($photo->path);
        $photo->delete();

        if ($wasCover) {
            $room->photos()->orderBy('sort_order')->orderBy('id')->first()?->update(['is_cover' => true]);
        }

        return back()->with('success', 'Foto kamar berhasil dihapus.');
    }

    /**
     * @param array<int, UploadedFile> $files
     */
    private function storeUploadedPhotos(Room $room, array $files): void
    {
        $hasCover = $room->photos()->where('is_cover', true)->exists();
        $nextOrder = (int) $room->photos()->max('sort_order') + 1;

        foreach ($files as $file) {
            $path = $file->store("rooms/{$room->id}", 'public');

            $room->photos()->create([
                'path' => $path,
                'is_cover' => ! $hasCover,
                'sort_order' => $nextOrder++,
            ]);

            $hasCover = true;
        }
    }

    private function uniqueSlug(string $name, string $code, ?int $ignoreId = null): string
    {
        $base = Str::slug("{$name} {$code}");
        $slug = $base;
        $counter = 2;

        while (
            Room::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}