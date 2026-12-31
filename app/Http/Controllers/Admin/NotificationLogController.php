<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationLogController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $logs = NotificationLog::query()
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('recipient', 'like', "%{$search}%")
                        ->orWhere('template', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $summary = [
            'total' => NotificationLog::query()->count(),
            'sent' => NotificationLog::query()->where('status', 'sent')->count(),
            'failed' => NotificationLog::query()->where('status', 'failed')->count(),
            'pending' => NotificationLog::query()->where('status', 'pending')->count(),
        ];

        return Inertia::render('admin/notifications/index', [
            'logs' => $logs,
            'summary' => $summary,
            'statusFilter' => $statusFilter,
            'search' => $search,
        ]);
    }
}