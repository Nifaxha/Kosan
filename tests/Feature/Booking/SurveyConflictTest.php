<?php

declare(strict_types=1);

namespace Tests\Feature\Booking;

use App\Enums\RoomStatus;
use App\Enums\SurveyStatus;
use App\Enums\UserRole;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Facility;
use App\Models\Room;
use App\Models\SurveyBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SurveyConflictTest extends TestCase
{
    use RefreshDatabase;

    private function createRoom(string $code, int $price, RoomStatus $status = RoomStatus::Available): Room
    {
        return Room::query()->create([
            'code' => $code,
            'name' => "Kamar {$code}",
            'slug' => strtolower("kamar-{$code}"),
            'floor' => 1,
            'dimensions' => '3x4 m',
            'monthly_price' => $price,
            'deposit_amount' => 0,
            'status' => $status,
            'is_published' => true,
        ]);
    }

    public function test_public_listing_filters_by_price_and_facility(): void
    {
        $this->withoutVite();

        $ac = Facility::query()->create(['name' => 'AC', 'slug' => 'ac']);
        $cheap = $this->createRoom('A-01', 700000);
        $expensiveAc = $this->createRoom('A-02', 1400000);
        $expensiveAc->facilities()->sync([$ac->id]);

        $this->get('/?min_price=1000000&facilities[]=ac')
            ->assertOk()
            ->assertSee('A-02')
            ->assertDontSee($cheap->code);
    }

    public function test_duplicate_slot_on_same_room_is_blocked_but_different_room_allowed(): void
    {
        Queue::fake();

        $roomA = $this->createRoom('A-01', 1000000);
        $roomB = $this->createRoom('B-01', 1100000);
        $date = Carbon::now('Asia/Jakarta')->addDays(2)->format('Y-m-d');

        $this->post("/kamar/{$roomA->slug}/survei", [
            'visitor_name' => 'Pengunjung 1',
            'visitor_phone' => '081234567890',
            'scheduled_date' => $date,
            'scheduled_time' => '09:00',
        ])->assertRedirect();

        // Slot sama pada kamar yang sama harus ditolak
        $this->post("/kamar/{$roomA->slug}/survei", [
            'visitor_name' => 'Pengunjung 2',
            'visitor_phone' => '081234567891',
            'scheduled_date' => $date,
            'scheduled_time' => '09:00',
        ])->assertSessionHasErrors('scheduled_time');

        // Slot sama pada kamar berbeda harus diizinkan
        $this->post("/kamar/{$roomB->slug}/survei", [
            'visitor_name' => 'Pengunjung 3',
            'visitor_phone' => '081234567892',
            'scheduled_date' => $date,
            'scheduled_time' => '09:00',
        ])->assertRedirect();

        $this->assertDatabaseCount('survey_bookings', 2);
    }

    public function test_approving_survey_locks_that_day_sets_room_booked_and_allows_other_days(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $room = $this->createRoom('A-01', 1000000);
        $dayOne = Carbon::now('Asia/Jakarta')->addDays(2)->format('Y-m-d');
        $dayTwo = Carbon::now('Asia/Jakarta')->addDays(3)->format('Y-m-d');

        $first = SurveyBooking::query()->create([
            'booking_code' => 'SRV-TEST-1',
            'room_id' => $room->id,
            'visitor_name' => 'Satu',
            'visitor_phone' => '081200000001',
            'scheduled_date' => $dayOne,
            'scheduled_time' => '09:00',
            'status' => SurveyStatus::Pending,
        ]);

        $sameDayOther = SurveyBooking::query()->create([
            'booking_code' => 'SRV-TEST-2',
            'room_id' => $room->id,
            'visitor_name' => 'Dua',
            'visitor_phone' => '081200000002',
            'scheduled_date' => $dayOne,
            'scheduled_time' => '13:00',
            'status' => SurveyStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->patch("/admin/survei/{$first->id}/setujui")
            ->assertRedirect();

        $this->assertSame(RoomStatus::Booked, $room->fresh()->status);
        $this->assertSame(SurveyStatus::Approved, $first->fresh()->status);
        $this->assertSame(SurveyStatus::Rejected, $sameDayOther->fresh()->status);

        // Pengunjung baru tidak bisa booking di hari yang sudah terkunci
        $this->post("/kamar/{$room->slug}/survei", [
            'visitor_name' => 'Tiga',
            'visitor_phone' => '081200000003',
            'scheduled_date' => $dayOne,
            'scheduled_time' => '15:00',
        ])->assertSessionHasErrors('scheduled_date');

        // Pengunjung baru masih bisa booking di hari berbeda
        $this->post("/kamar/{$room->slug}/survei", [
            'visitor_name' => 'Empat',
            'visitor_phone' => '081200000004',
            'scheduled_date' => $dayTwo,
            'scheduled_time' => '11:00',
        ])->assertRedirect();

        Queue::assertPushed(SendWhatsAppMessageJob::class, 3);
    }

    public function test_marking_room_occupied_cancels_upcoming_surveys_and_sends_alternatives_wa(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin, 'phone' => '6281111111111']);
        $room = $this->createRoom('A-01', 1000000, RoomStatus::Booked);
        $alternative = $this->createRoom('A-02', 950000, RoomStatus::Available);
        $tomorrow = Carbon::now('Asia/Jakarta')->addDay()->format('Y-m-d');

        $booking = SurveyBooking::query()->create([
            'booking_code' => 'SRV-TEST-9',
            'room_id' => $room->id,
            'visitor_name' => 'Calon Penyewa',
            'visitor_phone' => '081299999999',
            'scheduled_date' => $tomorrow,
            'scheduled_time' => '11:00',
            'status' => SurveyStatus::Approved,
        ]);

        $this->actingAs($admin)
            ->patch("/admin/kamar/{$room->slug}/status", ['status' => 'occupied'])
            ->assertRedirect();

        $this->assertSame(RoomStatus::Occupied, $room->fresh()->status);
        $this->assertSame(SurveyStatus::Cancelled, $booking->fresh()->status);

        Queue::assertPushed(
            SendWhatsAppMessageJob::class,
            static fn (SendWhatsAppMessageJob $job): bool => $job->phone === '6281299999999'
                && $job->templateName === 'survey_cancelled_room_occupied'
                && str_contains($job->message, $alternative->name),
        );
    }
}