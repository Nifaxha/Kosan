<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Enums\ContractStatus;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\MaintenanceTicket;
use App\Models\MaintenanceTicketPhoto;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MaintenanceTicketController extends Controller
{
    public function index(Request $request): Response
    {
        $tickets = $request->user()
            ->maintenanceTickets()
            ->with('room:id,code,name')
            ->withCount('photos')
            ->latest('id')
            ->get();

        return Inertia::render('tenant/tickets/index', [
            'tickets' => $tickets,
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', MaintenanceTicket::class);

        $activeContract = $request->user()
            ->contracts()
            ->with('room:id,code,name')
            ->where('status', ContractStatus::Active)
            ->latest('end_date')
            ->first();

        return Inertia::render('tenant/tickets/create', [
            'activeRoom' => $activeContract?->room,
            'categoryOptions' => array_map(
                static fn (TicketCategory $c): array => ['value' => $c->value, 'label' => $c->label()],
                TicketCategory::cases(),
            ),
            'priorityOptions' => array_map(
                static fn (TicketPriority $p): array => ['value' => $p->value, 'label' => $p->label()],
                TicketPriority::cases(),
            ),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', MaintenanceTicket::class);

        $validated = $request->validate([
            'category' => ['required', Rule::enum(TicketCategory::class)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $user = $request->user();
        $activeContract = $user->contracts()
            ->where('status', ContractStatus::Active)
            ->latest('end_date')
            ->first();

        $writtenPaths = [];

        try {
            $ticket = DB::transaction(function () use ($request, $validated, $user, $activeContract, &$writtenPaths): MaintenanceTicket {
                $now = Carbon::now(config('kos.timezone', 'Asia/Jakarta'));
                $prefix = 'TKT/'.$now->format('Y/m').'/';

                $last = MaintenanceTicket::query()
                    ->where('ticket_number', 'like', $prefix.'%')
                    ->orderByDesc('ticket_number')
                    ->lockForUpdate()
                    ->value('ticket_number');

                $seq = is_string($last) ? ((int) substr($last, strlen($prefix))) + 1 : 1;
                $ticketNumber = $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

                $ticket = MaintenanceTicket::query()->create([
                    'ticket_number' => $ticketNumber,
                    'tenant_id' => $user->id,
                    'room_id' => $activeContract?->room_id,
                    'category' => $validated['category'],
                    'priority' => $validated['priority'],
                    'status' => TicketStatus::Open,
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                ]);

                $files = $request->file('photos', []);
                foreach ($files as $file) {
                    $path = $file->store("tickets/{$ticket->id}", 'private');
                    $writtenPaths[] = $path;

                    MaintenanceTicketPhoto::query()->create([
                        'maintenance_ticket_id' => $ticket->id,
                        'path' => $path,
                        'original_name' => mb_substr($file->getClientOriginalName(), 0, 150),
                    ]);
                }

                return $ticket;
            });
        } catch (Throwable $e) {
            if ($writtenPaths !== []) {
                Storage::disk('private')->delete($writtenPaths);
            }

            throw $e;
        }

        $ticket->loadMissing('room:id,code,name');
        $adminPhone = (string) (Setting::getValue('owner_phone', '') ?: User::query()
            ->where('role', UserRole::Admin)
            ->where('is_active', true)
            ->value('phone') ?? '');

        if ($adminPhone !== '') {
            $roomLabel = $ticket->room ? "{$ticket->room->code} ({$ticket->room->name})" : 'Area Umum';
            $url = route('admin.tickets.show', $ticket->id);

            SendWhatsAppMessageJob::dispatch(
                $adminPhone,
                "Keluhan baru *{$ticket->ticket_number}* ({$ticket->priority_label})\n"
                ."Penyewa: {$user->name} · Lokasi: {$roomLabel}\n"
                ."Kategori: {$ticket->category_label}\n"
                ."Judul: *{$ticket->title}*\n"
                ."Kelola di: {$url}",
                'ticket_created_admin',
                MaintenanceTicket::class,
                $ticket->id,
            );
        }

        return redirect()
            ->route('tenant.tickets.show', $ticket->id)
            ->with('success', "Keluhan {$ticket->ticket_number} berhasil dikirim ke pengelola.");
    }

    public function show(MaintenanceTicket $ticket): Response
    {
        Gate::authorize('view', $ticket);
        $ticket->load([
            'room:id,code,name',
            'handler:id,name',
            'photos:id,maintenance_ticket_id,path,original_name',
        ]);

        return Inertia::render('tenant/tickets/show', [
            'ticket' => $ticket,
        ]);
    }
}