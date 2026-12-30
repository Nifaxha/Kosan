<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreSurveyBookingRequest;
use App\Models\Room;
use App\Models\SurveyBooking;
use App\Services\Booking\SurveyBookingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SurveyBookingController extends Controller
{
    public function store(
        StoreSurveyBookingRequest $request,
        Room $room,
        SurveyBookingService $bookingService,
    ): RedirectResponse {
        abort_unless($room->is_published && $room->status->isPubliclyVisible(), 404);

        $booking = $bookingService->create($room, $request->validated());

        return redirect()
            ->route('survey.status', $booking->booking_code)
            ->with('success', 'Pengajuan survei berhasil dikirim! Cek nomor WhatsApp Anda untuk info selanjutnya.');
    }

    public function show(string $bookingCode): Response
    {
        $booking = SurveyBooking::query()
            ->with(['room.coverPhoto'])
            ->where('booking_code', $bookingCode)
            ->firstOrFail();

        return Inertia::render('public/survey/status', [
            'booking' => [
                'booking_code' => $booking->booking_code,
                'visitor_name' => $booking->visitor_name,
                'visitor_phone_masked' => substr($booking->visitor_phone, 0, 5).'****'.substr($booking->visitor_phone, -3),
                'scheduled_date' => $booking->scheduled_date->format('Y-m-d'),
                'time_label' => $booking->time_label,
                'status' => $booking->status->value,
                'status_label' => $booking->status_label,
                'notes' => $booking->notes,
                'admin_notes' => $booking->admin_notes,
                'room' => [
                    'name' => $booking->room->name,
                    'code' => $booking->room->code,
                    'slug' => $booking->room->slug,
                    'monthly_price' => $booking->room->monthly_price,
                    'cover_url' => $booking->room->coverPhoto?->url,
                ],
            ],
        ]);
    }
}