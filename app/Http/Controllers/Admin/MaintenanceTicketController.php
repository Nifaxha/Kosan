<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\MaintenanceTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MaintenanceTicketController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->toString();
        $priorityFilter = $request->string('priority')->toString();

        $tickets = MaintenanceTicket::query()
            ->with(['tenant:id,name,phone', 'room:id,code,name'])
            ->withCount('photos')
            ->when(
                in_array($statusFilter, array_column(TicketStatus::cases(), 'value'), true),
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->when(
                in_array($priorityFilter, array_column(TicketPriority::cases(), 'value'), true),
                fn ($q) => $q->where('priority', $priorityFilter),
            )
            ->orderByRaw("CASE status WHEN 'open' THEN 1 WHEN 'in_progress' THEN 2 WHEN 'resolved' THEN 3 ELSE 4 END")
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'open' => MaintenanceTicket::query()->where('status', TicketStatus::Open)->count(),
            'in_progress' => MaintenanceTicket::query()->where('status', TicketStatus::InProgress)->count(),
            'resolved' => MaintenanceTicket::query()->where('status', TicketStatus::Resolved)->count(),
            'closed' => MaintenanceTicket::query()->where('status', TicketStatus::Closed)->count(),
        ];

        return Inertia::render('admin/tickets/index', [
            'tickets' => $tickets,
            'summary' => $summary,
            'statusFilter' => $statusFilter,
            'priorityFilter' => $priorityFilter,
            'statusOptions' => array_map(
                static fn (TicketStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                TicketStatus::cases(),
            ),
            'priorityOptions' => array_map(
                static fn (TicketPriority $p): array => ['value' => $p->value, 'label' => $p->label()],
                TicketPriority::cases(),
            ),
        ]);
    }

    public function show(MaintenanceTicket $ticket): Response
    {
        $ticket->load([
            'tenant:id,name,phone',
            'room:id,code,name',
            'handler:id,name',
            'photos:id,maintenance_ticket_id,path,original_name',
        ]);

        return Inertia::render('admin/tickets/show', [
            'ticket' => $ticket,
            'statusOptions' => array_map(
                static fn (TicketStatus $s): array => ['value' => $s->value, 'label' => $s->label()],
                TicketStatus::cases(),
            ),
            'priorityOptions' => array_map(
                static fn (TicketPriority $p): array => ['value' => $p->value, 'label' => $p->label()],
                TicketPriority::cases(),
            ),
        ]);
    }

    public function update(Request $request, MaintenanceTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'notify_tenant' => ['nullable', 'boolean'],
        ]);

        $oldStatus = $ticket->status instanceof TicketStatus
            ? $ticket->status->value
            : (string) $ticket->status;
        $newStatus = TicketStatus::from($validated['status']);

        $resolvedAt = match ($newStatus) {
            TicketStatus::Resolved, TicketStatus::Closed => $ticket->resolved_at ?? now(),
            default => null,
        };

        $ticket->update([
            'status' => $newStatus,
            'priority' => TicketPriority::from($validated['priority']),
            'admin_notes' => $validated['admin_notes'] ?? null,
            'handled_by' => $request->user()->id,
            'resolved_at' => $resolvedAt,
        ]);

        $ticket->loadMissing(['tenant:id,name,phone', 'room:id,code,name']);

        if (
            $oldStatus !== $newStatus->value
            && $request->boolean('notify_tenant', true)
            && ! empty($ticket->tenant?->phone)
        ) {
            $url = route('tenant.tickets.show', $ticket->id);
            $notesLine = $ticket->admin_notes ? "\nCatatan pengelola: {$ticket->admin_notes}" : '';

            SendWhatsAppMessageJob::dispatch(
                $ticket->tenant->phone,
                "Halo {$ticket->tenant->name}, status keluhan *{$ticket->ticket_number}* ({$ticket->title}) diperbarui menjadi *{$newStatus->label()}*.{$notesLine}\nLihat detail: {$url}",
                'ticket_status_updated',
                MaintenanceTicket::class,
                $ticket->id,
            );
        }

        return back()->with('success', "Tiket {$ticket->ticket_number} diperbarui.");
    }
}