<?php

declare(strict_types=1);

namespace App\Services\Room;

use App\Enums\RoomStatus;
use App\Enums\SurveyStatus;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Room;
use App\Models\SurveyBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoomStatusService
{
    /**
     * Ubah status kamar. Jika diubah menjadi "occupied" (Terisi), seluruh survei
     * aktif/mendatang otomatis dibatalkan dan dikirim WA rekomendasi kamar kosong lain.
     *
     * @return array{room: Room, cancelled_bookings: int}
     */
    public function changeStatus(Room $room, RoomStatus $newStatus, ?User $actor = null): array
    {
        $toNotify = [];
        $today = Carbon::now(config('kos.timezone', 'Asia/Jakarta'))->format('Y-m-d');

        $updatedRoom = DB::transaction(function () use ($room, $newStatus, $actor, $today, &$toNotify): Room {
            $lockedRoom = Room::query()->lockForUpdate()->findOrFail($room->id);
            $previousStatus = $lockedRoom->status;

            $lockedRoom->update(['status' => $newStatus]);

            if ($newStatus === RoomStatus::Occupied && $previousStatus !== RoomStatus::Occupied) {
                $activeBookings = SurveyBooking::query()
                    ->where('room_id', $lockedRoom->id)
                    ->whereIn('status', [
                        SurveyStatus::Pending,
                        SurveyStatus::Approved,
                        SurveyStatus::Rescheduled,
                    ])
                    ->lockForUpdate()
                    ->get();

                foreach ($activeBookings as $booking) {
                    $booking->update([
                        'status' => SurveyStatus::Cancelled,
                        'admin_notes' => 'Dibatalkan otomatis karena kamar sudah penuh / disewa.',
                        'handled_by' => $actor?->id,
                        'handled_at' => now(),
                    ]);

                    if ($booking->scheduled_date->format('Y-m-d') >= $today) {
                        $toNotify[] = $booking;
                    }
                }
            }

            return $lockedRoom;
        });

        if (count($toNotify) > 0) {
            $alternatives = Room::query()
                ->published()
                ->where('status', RoomStatus::Available)
                ->where('id', '!=', $updatedRoom->id)
                ->orderBy('monthly_price')
                ->limit(3)
                ->get(['id', 'name', 'code', 'slug', 'monthly_price']);

            $recommendationText = $this->buildRecommendationText($alternatives);

            foreach ($toNotify as $booking) {
                $dateLabel = Carbon::parse($booking->scheduled_date->format('Y-m-d'))
                    ->locale('id')
                    ->translatedFormat('l, d F Y');

                SendWhatsAppMessageJob::dispatch(
                    $booking->visitor_phone,
                    "Halo {$booking->visitor_name}, mohon maaf jadwal survei Anda untuk kamar *{$updatedRoom->name}* ({$updatedRoom->code}) pada {$dateLabel} pukul {$booking->time_label} WIB tidak dapat dilanjutkan karena *kamar tersebut sudah terisi penuh*.\n\n"
                    .$recommendationText,
                    'survey_cancelled_room_occupied',
                    SurveyBooking::class,
                    $booking->id,
                );
            }
        }

        return [
            'room' => $updatedRoom,
            'cancelled_bookings' => count($toNotify),
        ];
    }

    /**
     * @param Collection<int, Room> $alternatives
     */
    private function buildRecommendationText(Collection $alternatives): string
    {
        if ($alternatives->isEmpty()) {
            return 'Saat ini belum ada kamar kosong lain yang tersedia. Kami akan mengabari kembali jika sudah ada unit yang kosong. Terima kasih!';
        }

        $lines = ["Namun kami masih memiliki kamar kosong lain yang bisa Anda survei:"];
        foreach ($alternatives as $room) {
            $price = 'Rp '.number_format($room->monthly_price, 0, ',', '.');
            $url = route('rooms.show', $room->slug);
            $lines[] = "- *{$room->name}* ({$room->code}) — {$price}/bulan\n  {$url}";
        }
        $lines[] = "\nLihat semua kamar: ".route('home');

        return implode("\n", $lines);
    }
}