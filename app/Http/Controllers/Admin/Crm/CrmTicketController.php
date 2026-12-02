<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmTicket;
use App\Models\User;
use App\Services\Crm\CrmAutomationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CrmTicketController extends Controller
{
    public function __construct(private readonly CrmAutomationService $automation) {}

    public function index(Request $request): View
    {
        $status = CrmTicketStatus::tryFrom((string) $request->query('status', ''));
        $priority = CrmPriority::tryFrom((string) $request->query('priority', ''));

        $tickets = CrmTicket::query()
            ->with(['company', 'contact', 'project', 'assignee'])
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->when($priority !== null, fn ($q) => $q->where('priority', $priority->value))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.crm.tickets.index', [
            'tickets' => $tickets,
            'statuses' => CrmTicketStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'status' => $status,
            'priority' => $priority,
        ]);
    }

    public function create(): View
    {
        return view('admin.crm.tickets.form', [
            'ticket' => new CrmTicket(['status' => CrmTicketStatus::New, 'priority' => CrmPriority::Medium, 'category' => 'general_inquiry']),
            'statuses' => CrmTicketStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'projects' => CrmProject::query()->orderByDesc('id')->get(['id', 'name', 'project_code']),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'company_id' => ['nullable', 'exists:crm_companies,id'],
            'contact_id' => ['nullable', 'exists:crm_contacts,id'],
            'project_id' => ['nullable', 'exists:crm_projects,id'],
            'category' => ['required', 'string', 'max:60'],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'status' => ['required', Rule::enum(CrmTicketStatus::class)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'sla_due_at' => ['nullable', 'date'],
        ]);

        $ticket = CrmTicket::query()->create($validated);
        $this->automation->handleTicketCreated($ticket);

        return redirect()
            ->route('admin.crm.tickets.show', $ticket)
            ->with('status', 'Support ticket created.');
    }

    public function show(CrmTicket $ticket): View
    {
        $ticket->load(['company', 'contact', 'project', 'user', 'assignee', 'replies.user']);

        return view('admin.crm.tickets.show', [
            'ticket' => $ticket,
            'statuses' => CrmTicketStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CrmTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(CrmTicketStatus::class)],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        if ($validated['status'] === CrmTicketStatus::Resolved->value && $ticket->resolved_at === null) {
            $validated['resolved_at'] = now();
        }

        $ticket->update($validated);

        return back()->with('status', 'Ticket updated.');
    }

    public function reply(Request $request, CrmTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string'],
            'is_internal' => ['nullable', 'boolean'],
        ]);

        $ticket->replies()->create([
            'user_id' => auth()->id(),
            'body' => $validated['body'],
            'is_internal' => $request->boolean('is_internal'),
        ]);

        if (! $request->boolean('is_internal') && $ticket->status === CrmTicketStatus::New) {
            $ticket->update(['status' => CrmTicketStatus::InProgress]);
        }

        return back()->with('status', 'Reply posted.');
    }

    public function destroy(CrmTicket $ticket): RedirectResponse
    {
        $ticket->delete();

        return redirect()
            ->route('admin.crm.tickets.index')
            ->with('status', 'Ticket deleted.');
    }
}
