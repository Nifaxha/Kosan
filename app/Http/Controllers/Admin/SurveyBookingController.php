<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\SurveyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RescheduleSurveyRequest;
use App\Models\SurveyBooking;
use App\Services\Booking\SurveyBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SurveyBookingController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();

        $bookings = SurveyBooking::query()
            ->with(['room:id,name,code,slug,status'])
            ->when(
                in_array($statusFilter, array_column(SurveyStatus::cases(), 'value'), true),
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'rescheduled' THEN 1 WHEN 'approved' THEN 2 ELSE 3 END")
            ->orderBy('scheduled_date')
            ->orderBy('scheduled_time')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/surveys/index', [
            'bookings' => $bookings,
            'statusFilter' => $statusFilter,
            'slots' => (array) config('kos.survey.slots', ['09:00', '11:00', '13:00', '15:00', '17:00']),
            'statusOptions' => array_map(
                static fn (SurveyStatus $status): array => ['value' => $status->value, 'label' => $status->label()],
                SurveyStatus::cases(),
            ),
        ]);
    }

    public function approve(
        Request $request,
        SurveyBooking $surveyBooking,
        SurveyBookingService $bookingService,
    ): RedirectResponse {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $bookingService->approve($surveyBooking, $request->user(), $validated['admin_notes'] ?? null);

        return back()->with('success', 'Survei disetujui. Status kamar menjadi Dipesan & notifikasi WA masuk antrean.');
    }

    public function reject(
        Request $request,
        SurveyBooking $surveyBooking,
        SurveyBookingService $bookingService,
    ): RedirectResponse {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $bookingService->reject($surveyBooking, $request->user(), $validated['admin_notes'] ?? null);

        return back()->with('success', 'Survei ditolak & notifikasi WA masuk antrean.');
    }

    public function reschedule(
        RescheduleSurveyRequest $request,
        SurveyBooking $surveyBooking,
        SurveyBookingService $bookingService,
    ): RedirectResponse {
        $data = $request->validated();

        $bookingService->reschedule(
            $surveyBooking,
            $request->user(),
            $data['scheduled_date'],
            $data['scheduled_time'],
            $data['admin_notes'] ?? null,
        );

        return back()->with('success', 'Survei berhasil dijadwalkan ulang & notifikasi WA masuk antrean.');
    }

    public function complete(
        Request $request,
        SurveyBooking $surveyBooking,
        SurveyBookingService $bookingService,
    ): RedirectResponse {
        $validated = $request->validate([
            'admin_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $bookingService->complete($surveyBooking, $request->user(), $validated['admin_notes'] ?? null);

        return back()->with('success', 'Survei ditandai selesai.');
    }
}