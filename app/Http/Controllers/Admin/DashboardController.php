<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use App\Enums\SurveyStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Room;
use App\Models\SurveyBooking;
use App\Models\User;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $tz = config('kos.timezone', 'Asia/Jakarta');
        $today = Carbon::now($tz)->format('Y-m-d');
        $in30Days = Carbon::now($tz)->addDays(30)->format('Y-m-d');

        return Inertia::render('admin/dashboard', [
            'summary' => [
                'total_rooms' => Room::query()->count(),
                'available_rooms' => Room::query()->where('status', RoomStatus::Available)->count(),
                'booked_rooms' => Room::query()->where('status', RoomStatus::Booked)->count(),
                'occupied_rooms' => Room::query()->where('status', RoomStatus::Occupied)->count(),
                'pending_surveys' => SurveyBooking::query()->where('status', SurveyStatus::Pending)->count(),
                'active_tenants' => User::query()->where('role', UserRole::Tenant)->where('is_active', true)->count(),
                'pending_contracts' => Contract::query()->where('status', ContractStatus::PendingSignature)->count(),
                'expiring_contracts' => Contract::query()
                    ->where('status', ContractStatus::Active)
                    ->whereDate('end_date', '>=', $today)
                    ->whereDate('end_date', '<=', $in30Days)
                    ->count(),
            ],
        ]);
    }
}