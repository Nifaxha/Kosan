<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Enums\RoomStatus;
use App\Http\Controllers\Controller;
use App\Models\Facility;
use App\Models\Room;
use App\Services\Booking\SurveyBookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoomController extends Controller
{
    public function index(Request $request): Response
    {
        $minPrice = $request->filled('min_price') ? max(0, (int) $request->input('min_price')) : null;
        $maxPrice = $request->filled('max_price') ? max(0, (int) $request->input('max_price')) : null;
        $status = $request->string('status')->toString();
        $facilitySlugs = array_values(array_filter(
            (array) $request->input('facilities', []),
            static fn ($item): bool => is_string($item) && $item !== '',
        ));

        $query = Room::query()
            ->published()
            ->with(['coverPhoto', 'facilities'])
            ->when($minPrice !== null, fn ($q) => $q->where('monthly_price', '>=', $minPrice))
            ->when($maxPrice !== null && $maxPrice > 0, fn ($q) => $q->where('monthly_price', '<=', $maxPrice))
            ->when(
                in_array($status, [RoomStatus::Available->value, RoomStatus::Booked->value, RoomStatus::Occupied->value], true),
                fn ($q) => $q->where('status', $status),
            );

        foreach ($facilitySlugs as $slug) {
            $query->whereHas('facilities', fn ($q) => $q->where('slug', $slug));
        }

        $rooms = $query
            ->orderByRaw("CASE status WHEN 'available' THEN 0 WHEN 'booked' THEN 1 ELSE 2 END")
            ->orderBy('monthly_price')
            ->paginate(9)
            ->withQueryString();

        return Inertia::render('public/rooms/index', [
            'rooms' => $rooms,
            'facilities' => Facility::query()->orderBy('name')->get(['id', 'name', 'slug', 'icon']),
            'filters' => [
                'min_price' => $minPrice !== null ? (string) $minPrice : '',
                'max_price' => $maxPrice !== null ? (string) $maxPrice : '',
                'status' => $status,
                'facilities' => $facilitySlugs,
            ],
            'stats' => [
                'available' => Room::query()->published()->where('status', RoomStatus::Available)->count(),
                'booked' => Room::query()->published()->where('status', RoomStatus::Booked)->count(),
                'total' => Room::query()->published()->count(),
            ],
        ]);
    }

    public function show(Room $room, SurveyBookingService $bookingService): Response
    {
        abort_unless($room->is_published && $room->status->isPubliclyVisible(), 404);

        $room->load(['photos', 'facilities']);
        $today = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->format('Y-m-d');

        $alternatives = ! $room->status->allowsSurvey()
            ? Room::query()
                ->published()
                ->where('status', RoomStatus::Available)
                ->where('id', '!=', $room->id)
                ->with('coverPhoto')
                ->orderBy('monthly_price')
                ->limit(3)
                ->get()
            : collect();

        return Inertia::render('public/rooms/show', [
            'room' => $room,
            'initialDate' => $today,
            'initialAvailability' => $bookingService->availabilityForDate($room, $today),
            'alternatives' => $alternatives,
        ]);
    }

    public function slots(Request $request, Room $room, SurveyBookingService $bookingService): JsonResponse
    {
        abort_unless($room->is_published && $room->status->isPubliclyVisible(), 404);

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        return response()->json(
            $bookingService->availabilityForDate($room, $validated['date']),
        );
    }
}