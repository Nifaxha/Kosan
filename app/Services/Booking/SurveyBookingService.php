<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Enums\RoomStatus;
use App\Enums\SurveyStatus;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Room;
use App\Models\SurveyBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SurveyBookingService
{
    /**
     * Kembalikan status ketersediaan slot jam per kamar pada tanggal tertentu.
     *
     * @return array{
     *     date: string,
     *     room_allows_survey: bool,
     *     day_locked: bool,
     *     lock_reason: ?string,
     *     slots: array<int, array{time: string, available: bool, reason: ?string}>
     * }
     */
    public function availabilityForDate(Room $room, string $date, ?int $ignoreBookingId = null): array
    {
        $configuredSlots = (array) config('kos.survey.slots', ['09:00', '11:00', '13:00', '15:00', '17:00']);

        if (! $room->status->allowsSurvey()) {
            return [
                'date' => $date,
                'room_allows_survey' => false,
                'day_locked' => true,
                'lock_reason' => $room->status === RoomStatus::Occupied
                    ? 'Kamar ini sudah terisi penuh.'
                    : 'Kamar sedang dalam perawatan.',
                'slots' => array_map(
                    static fn (string $slot): array => ['time' => $slot, 'available' => false, 'reason' => 'Kamar tidak tersedia'],
                    $configuredSlots,
                ),
            ];
        }

        $approvedQuery = SurveyBooking::query()
            ->where('room_id', $room->id)
            ->whereDate('scheduled_date', $date)
            ->where('status', SurveyStatus::Approved);

        if ($ignoreBookingId !== null) {
            $approvedQuery->where('id', '!=', $ignoreBookingId);
        }

        if ($approvedQuery->exists()) {
            return [
                'date' => $date,
                'room_allows_survey' => true,
                'day_locked' => true,
                'lock_reason' => 'Sudah ada survei yang disetujui pada tanggal ini. Silakan pilih hari berbeda.',
                'slots' => array_map(
                    static fn (string $slot): array => ['time' => $slot, 'available' => false, 'reason' => 'Hari sudah terkunci'],
                    $configuredSlots,
                ),
            ];
        }

        $takenTimesQuery = SurveyBooking::query()
            ->where('room_id', $room->id)
            ->whereDate('scheduled_date', $date)
            ->whereIn('status', [SurveyStatus::Pending, SurveyStatus::Rescheduled]);

        if ($ignoreBookingId !== null) {
            $takenTimesQuery->where('id', '!=', $ignoreBookingId);
        }

        $takenTimes = $takenTimesQuery
            ->pluck('scheduled_time')
            ->map(static fn (string $t): string => substr($t, 0, 5))
            ->all();

        $now = Carbon::now(config('kos.timezone', 'Asia/Jakarta'));
        $isToday = $date === $now->format('Y-m-d');

        $slots = [];
        foreach ($configuredSlots as $slot) {
            $slotTime = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$slot}", $now->timezone);
            $isPast = $isToday && $slotTime->lessThanOrEqualTo($now);
            $isTaken = in_array($slot, $takenTimes, true);

            $slots[] = [
                'time' => $slot,
                'available' => ! $isPast && ! $isTaken,
                'reason' => $isPast ? 'Jam sudah lewat' : ($isTaken ? 'Sudah dipesan' : null),
            ];
        }

        return [
            'date' => $date,
            'room_allows_survey' => true,
            'day_locked' => false,
            'lock_reason' => null,
            'slots' => $slots,
        ];
    }

    /**
     * @param array{visitor_name: string, visitor_phone: string, scheduled_date: string, scheduled_time: string, notes?: ?string} $data
     */
    public function create(Room $room, array $data): SurveyBooking
    {
        try {
            $booking = DB::transaction(function () use ($room, $data): SurveyBooking {
                $lockedRoom = Room::query()->lockForUpdate()->findOrFail($room->id);
                $availability = $this->availabilityForDate($lockedRoom, $data['scheduled_date']);

                if (! $availability['room_allows_survey'] || $availability['day_locked']) {
                    throw ValidationException::withMessages([
                        'scheduled_date' => $availability['lock_reason'] ?? 'Tanggal survei tidak tersedia.',
                    ]);
                }

                $targetSlot = collect($availability['slots'])->firstWhere('time', $data['scheduled_time']);
                if (! $targetSlot || ! $targetSlot['available']) {
                    throw ValidationException::withMessages([
                        'scheduled_time' => $targetSlot['reason'] ?? 'Jam survei sudah tidak tersedia.',
                    ]);
                }

                return SurveyBooking::query()->create([
                    'booking_code' => $this->generateBookingCode(),
                    'room_id' => $lockedRoom->id,
                    'visitor_name' => $data['visitor_name'],
                    'visitor_phone' => $data['visitor_phone'],
                    'scheduled_date' => $data['scheduled_date'],
                    'scheduled_time' => $data['scheduled_time'],
                    'status' => SurveyStatus::Pending,
                    'notes' => $data['notes'] ?? null,
                ]);
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateConstraintError($e)) {
                throw ValidationException::withMessages([
                    'scheduled_time' => 'Jadwal tersebut baru saja diambil pengunjung lain. Silakan pilih jam/tanggal berbeda.',
                ]);
            }

            throw $e;
        }

        $booking->load('room');
        $dateLabel = $this->formatDateId($booking->scheduled_date->format('Y-m-d'));
        $statusUrl = route('survey.status', $booking->booking_code);

        SendWhatsAppMessageJob::dispatch(
            $booking->visitor_phone,
            "Halo {$booking->visitor_name}, pengajuan survei kamar *{$booking->room->name}* ({$booking->room->code}) berhasil diterima.\n"
            ."Kode Booking: *{$booking->booking_code}*\n"
            ."Jadwal: {$dateLabel} pukul {$booking->time_label} WIB\n"
            ."Status saat ini: Menunggu persetujuan pemilik kos.\n"
            ."Cek status: {$statusUrl}",
            'survey_created',
            SurveyBooking::class,
            $booking->id,
        );

        return $booking;
    }

    public function approve(SurveyBooking $booking, User $admin, ?string $adminNotes = null): SurveyBooking
    {
        $rejectedOthers = [];

        $booking = DB::transaction(function () use ($booking, $admin, $adminNotes, &$rejectedOthers): SurveyBooking {
            $lockedBooking = SurveyBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $room = Room::query()->lockForUpdate()->findOrFail($lockedBooking->room_id);

            if (! $room->status->allowsSurvey()) {
                throw ValidationException::withMessages([
                    'status' => 'Kamar sedang terisi atau dalam perawatan sehingga survei tidak dapat disetujui.',
                ]);
            }

            $date = $lockedBooking->scheduled_date->format('Y-m-d');

            $hasOtherApproved = SurveyBooking::query()
                ->where('room_id', $room->id)
                ->whereDate('scheduled_date', $date)
                ->where('status', SurveyStatus::Approved)
                ->where('id', '!=', $lockedBooking->id)
                ->exists();

            if ($hasOtherApproved) {
                throw ValidationException::withMessages([
                    'status' => 'Sudah ada survei lain yang disetujui pada kamar dan tanggal tersebut.',
                ]);
            }

            // Tolak otomatis survei pending/rescheduled lain pada kamar & tanggal yang sama
            $otherBookings = SurveyBooking::query()
                ->where('room_id', $room->id)
                ->whereDate('scheduled_date', $date)
                ->where('id', '!=', $lockedBooking->id)
                ->whereIn('status', [SurveyStatus::Pending, SurveyStatus::Rescheduled])
                ->lockForUpdate()
                ->get();

            foreach ($otherBookings as $other) {
                $other->update([
                    'status' => SurveyStatus::Rejected,
                    'admin_notes' => 'Tanggal ini sudah dipesan untuk survei calon penyewa lain. Silakan pilih hari berbeda.',
                    'handled_by' => $admin->id,
                    'handled_at' => now(),
                ]);
                $rejectedOthers[] = $other;
            }

            $lockedBooking->update([
                'status' => SurveyStatus::Approved,
                'admin_notes' => $adminNotes,
                'handled_by' => $admin->id,
                'handled_at' => now(),
            ]);

            // Ubah status kamar menjadi Sedang Dipesan
            if ($room->status === RoomStatus::Available) {
                $room->update(['status' => RoomStatus::Booked]);
            }

            return $lockedBooking->load('room');
        });

        $dateLabel = $this->formatDateId($booking->scheduled_date->format('Y-m-d'));
        $noteLine = $adminNotes ? "\nCatatan: {$adminNotes}" : '';

        SendWhatsAppMessageJob::dispatch(
            $booking->visitor_phone,
            "Halo {$booking->visitor_name}, survei Anda untuk kamar *{$booking->room->name}* ({$booking->room->code}) telah *DISETUJUI*.\n"
            ."Jadwal: {$dateLabel} pukul {$booking->time_label} WIB\n"
            ."Kode Booking: {$booking->booking_code}{$noteLine}\n"
            .'Mohon hadir tepat waktu. Terima kasih!',
            'survey_approved',
            SurveyBooking::class,
            $booking->id,
        );

        $roomUrl = route('rooms.show', $booking->room->slug);
        foreach ($rejectedOthers as $other) {
            SendWhatsAppMessageJob::dispatch(
                $other->visitor_phone,
                "Halo {$other->visitor_name}, mohon maaf survei kamar *{$booking->room->name}* pada {$dateLabel} pukul {$other->time_label} WIB belum dapat diproses karena jadwal hari tersebut sudah terisi.\n"
                ."Anda masih bisa memilih tanggal survei lain di: {$roomUrl}",
                'survey_auto_rejected_same_day',
                SurveyBooking::class,
                $other->id,
            );
        }

        return $booking;
    }

    public function reject(SurveyBooking $booking, User $admin, ?string $adminNotes = null): SurveyBooking
    {
        $booking = DB::transaction(function () use ($booking, $admin, $adminNotes): SurveyBooking {
            $lockedBooking = SurveyBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $room = Room::query()->lockForUpdate()->findOrFail($lockedBooking->room_id);

            $lockedBooking->update([
                'status' => SurveyStatus::Rejected,
                'admin_notes' => $adminNotes,
                'handled_by' => $admin->id,
                'handled_at' => now(),
            ]);

            $this->releaseRoomIfNoApprovedSurvey($room);

            return $lockedBooking->load('room');
        });

        $dateLabel = $this->formatDateId($booking->scheduled_date->format('Y-m-d'));
        $reason = $adminNotes ? "\nAlasan: {$adminNotes}" : '';

        SendWhatsAppMessageJob::dispatch(
            $booking->visitor_phone,
            "Halo {$booking->visitor_name}, mohon maaf pengajuan survei kamar *{$booking->room->name}* pada {$dateLabel} pukul {$booking->time_label} WIB *DITOLAK*.{$reason}\n"
            .'Silakan ajukan jadwal lain jika masih berminat.',
            'survey_rejected',
            SurveyBooking::class,
            $booking->id,
        );

        return $booking;
    }

    public function reschedule(
        SurveyBooking $booking,
        User $admin,
        string $newDate,
        string $newTime,
        ?string $adminNotes = null,
    ): SurveyBooking {
        try {
            $booking = DB::transaction(function () use ($booking, $admin, $newDate, $newTime, $adminNotes): SurveyBooking {
                $lockedBooking = SurveyBooking::query()->lockForUpdate()->findOrFail($booking->id);
                $room = Room::query()->lockForUpdate()->findOrFail($lockedBooking->room_id);

                $availability = $this->availabilityForDate($room, $newDate, $lockedBooking->id);
                if (! $availability['room_allows_survey'] || $availability['day_locked']) {
                    throw ValidationException::withMessages([
                        'scheduled_date' => $availability['lock_reason'] ?? 'Tanggal baru tidak tersedia.',
                    ]);
                }

                $targetSlot = collect($availability['slots'])->firstWhere('time', $newTime);
                if (! $targetSlot || ! $targetSlot['available']) {
                    throw ValidationException::withMessages([
                        'scheduled_time' => $targetSlot['reason'] ?? 'Jam baru sudah tidak tersedia.',
                    ]);
                }

                $lockedBooking->update([
                    'scheduled_date' => $newDate,
                    'scheduled_time' => $newTime,
                    'status' => SurveyStatus::Rescheduled,
                    'admin_notes' => $adminNotes,
                    'handled_by' => $admin->id,
                    'handled_at' => now(),
                ]);

                $this->releaseRoomIfNoApprovedSurvey($room);

                return $lockedBooking->load('room');
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateConstraintError($e)) {
                throw ValidationException::withMessages([
                    'scheduled_time' => 'Slot jadwal baru sudah diambil orang lain.',
                ]);
            }

            throw $e;
        }

        $dateLabel = $this->formatDateId($booking->scheduled_date->format('Y-m-d'));
        $noteLine = $adminNotes ? "\nCatatan: {$adminNotes}" : '';
        $statusUrl = route('survey.status', $booking->booking_code);

        SendWhatsAppMessageJob::dispatch(
            $booking->visitor_phone,
            "Halo {$booking->visitor_name}, jadwal survei kamar *{$booking->room->name}* ({$booking->booking_code}) *DIJADWALKAN ULANG* oleh pemilik kos.\n"
            ."Jadwal Baru: {$dateLabel} pukul {$booking->time_label} WIB{$noteLine}\n"
            ."Detail: {$statusUrl}",
            'survey_rescheduled',
            SurveyBooking::class,
            $booking->id,
        );

        return $booking;
    }

    public function complete(SurveyBooking $booking, User $admin, ?string $adminNotes = null): SurveyBooking
    {
        return DB::transaction(function () use ($booking, $admin, $adminNotes): SurveyBooking {
            $lockedBooking = SurveyBooking::query()->lockForUpdate()->findOrFail($booking->id);
            $room = Room::query()->lockForUpdate()->findOrFail($lockedBooking->room_id);

            $lockedBooking->update([
                'status' => SurveyStatus::Completed,
                'admin_notes' => $adminNotes ?? $lockedBooking->admin_notes,
                'handled_by' => $admin->id,
                'handled_at' => now(),
            ]);

            $this->releaseRoomIfNoApprovedSurvey($room);

            return $lockedBooking->load('room');
        });
    }

    private function releaseRoomIfNoApprovedSurvey(Room $room): void
    {
        if ($room->status !== RoomStatus::Booked) {
            return;
        }

        $hasOtherApproved = SurveyBooking::query()
            ->where('room_id', $room->id)
            ->where('status', SurveyStatus::Approved)
            ->exists();

        if (! $hasOtherApproved) {
            $room->update(['status' => RoomStatus::Available]);
        }
    }

    private function generateBookingCode(): string
    {
        $datePart = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->format('Ymd');

        do {
            $code = 'SRV-'.$datePart.'-'.Str::upper(Str::random(4));
        } while (SurveyBooking::query()->where('booking_code', $code)->exists());

        return $code;
    }

    private function formatDateId(string $date): string
    {
        return Carbon::parse($date)->locale('id')->translatedFormat('l, d F Y');
    }

    private function isDuplicateConstraintError(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = $e->errorInfo[1] ?? null;

        return $sqlState === '23000' && in_array($driverCode, [1062, 19], true);
    }
}