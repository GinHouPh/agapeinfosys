<?php

namespace App\Http\Controllers\Admin\HelpDesk;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmTicketStatus;
use App\Enums\HelpDesk\HdAgreementStatus;
use App\Enums\HelpDesk\HdSavedReplyScope;
use App\Enums\HelpDesk\HdTicketSource;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmTicket;
use App\Models\Crm\CrmTicketReply;
use App\Models\HelpDesk\HdReplyReaction;
use App\Models\HelpDesk\HdSavedReply;
use App\Models\HelpDesk\HdTeam;
use App\Models\HelpDesk\HdTicketTemplate;
use App\Models\HelpDesk\HdTicketType;
use App\Models\HelpDesk\HdTicketView;
use App\Models\User;
use App\Services\HelpDesk\HdTicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HelpDeskTicketController extends Controller
{
    public function __construct(private readonly HdTicketService $tickets) {}

    public function index(Request $request): View
    {
        $viewSlug = (string) $request->query('view', '');
        $activeView = $viewSlug !== ''
            ? HdTicketView::query()->where('slug', $viewSlug)->first()
            : null;

        $filters = $activeView?->filters ?? [];

        $search = trim((string) $request->query('q', ''));
        $status = CrmTicketStatus::tryFrom((string) $request->query('status', $filters['status'] ?? ''));
        $priority = CrmPriority::tryFrom((string) $request->query('priority', $filters['priority'] ?? ''));
        $agreement = HdAgreementStatus::tryFrom((string) $request->query('agreement_status', $filters['agreement_status'] ?? ''));
        $teamId = $request->query('team_id') ? (int) $request->query('team_id') : ($filters['team_id'] ?? null);
        $assigneeId = $request->query('assigned_to');
        $openOnly = $request->boolean('open_only', (bool) ($filters['open_only'] ?? false));

        $query = CrmTicket::query()
            ->with(['company', 'contact', 'project', 'assignee', 'team', 'ticketType', 'slaPolicy'])
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.$search.'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('ticket_number', 'like', $like)
                        ->orWhere('subject', 'like', $like)
                        ->orWhere('raised_by', 'like', $like);
                });
            })
            ->when($status !== null, fn ($q) => $q->where('status', $status->value))
            ->when($openOnly && $status === null, fn ($q) => $q->whereNotIn('status', [
                CrmTicketStatus::Resolved->value,
                CrmTicketStatus::Closed->value,
            ]))
            ->when($priority !== null, fn ($q) => $q->where('priority', $priority->value))
            ->when($agreement !== null, fn ($q) => $q->where('agreement_status', $agreement->value))
            ->when($teamId !== null, fn ($q) => $q->where('team_id', $teamId))
            ->when($assigneeId === 'unassigned', fn ($q) => $q->whereNull('assigned_to'))
            ->when($assigneeId === 'me', fn ($q) => $q->where('assigned_to', auth()->id()))
            ->when(is_numeric($assigneeId), fn ($q) => $q->where('assigned_to', (int) $assigneeId));

        $orderBy = $activeView?->order_by ?? 'id:desc';
        if ($orderBy === 'resolution_by:asc') {
            $query->orderByRaw('CASE WHEN resolution_by IS NULL THEN 1 ELSE 0 END')->orderBy('resolution_by');
        } else {
            $query->latest('id');
        }

        $tickets = $query->paginate(20)->withQueryString();

        $views = HdTicketView::query()
            ->where(function ($q): void {
                $q->where('is_public', true)->orWhere('user_id', auth()->id());
            })
            ->orderByDesc('is_pinned')
            ->orderBy('label')
            ->get();

        return view('admin.helpdesk.tickets.index', [
            'tickets' => $tickets,
            'views' => $views,
            'activeView' => $activeView,
            'statuses' => CrmTicketStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'agreements' => HdAgreementStatus::cases(),
            'teams' => HdTeam::query()->where('is_active', true)->orderBy('name')->get(),
            'agents' => User::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'q' => $search,
                'status' => $status?->value,
                'priority' => $priority?->value,
                'agreement_status' => $agreement?->value,
                'team_id' => $teamId,
                'assigned_to' => $assigneeId,
                'open_only' => $openOnly,
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $templates = HdTicketTemplate::query()->with('fields')->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
        $selectedTemplate = $request->query('template_id')
            ? $templates->firstWhere('id', (int) $request->query('template_id'))
            : $templates->firstWhere('is_default', true);

        return view('admin.helpdesk.tickets.create', [
            'templates' => $templates,
            'selectedTemplate' => $selectedTemplate,
            'ticketTypes' => HdTicketType::query()->where('is_active', true)->orderBy('name')->get(),
            'teams' => HdTeam::query()->where('is_active', true)->orderBy('name')->get(),
            'statuses' => CrmTicketStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'companies' => CrmCompany::query()->orderBy('name')->get(['id', 'name']),
            'contacts' => CrmContact::query()->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'email']),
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
            'ticket_type_id' => ['nullable', 'exists:hd_ticket_types,id'],
            'template_id' => ['nullable', 'exists:hd_ticket_templates,id'],
            'team_id' => ['nullable', 'exists:hd_teams,id'],
            'category' => ['required', 'string', 'max:60'],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'status' => ['required', Rule::enum(CrmTicketStatus::class)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'raised_by' => ['nullable', 'email', 'max:255'],
            'custom_fields' => ['nullable', 'array'],
            'tags' => ['nullable', 'string', 'max:500'],
        ]);

        $tags = collect(explode(',', (string) ($validated['tags'] ?? '')))
            ->map(fn (string $t): string => trim($t))
            ->filter()
            ->values()
            ->all();

        $ticket = $this->tickets->createTicket([
            ...$validated,
            'tags' => $tags,
            'source' => HdTicketSource::Portal,
        ], $request->user());

        return redirect()
            ->route('admin.helpdesk.tickets.show', $ticket)
            ->with('status', "Ticket {$ticket->ticket_number} created.");
    }

    public function show(CrmTicket $ticket): View
    {
        $ticket->load([
            'company',
            'contact',
            'project',
            'user',
            'assignee',
            'team',
            'ticketType',
            'template.fields',
            'slaPolicy',
            'sourceArticle',
            'mergedWith',
            'splitFrom',
            'replies.user',
            'replies.pinnedBy',
            'replies.reactions.user',
            'statusLogs.actor',
        ]);

        $userTeamIds = HdTeam::query()
            ->whereHas('members', fn ($q) => $q->where('users.id', auth()->id()))
            ->pluck('id')
            ->all();

        $savedReplies = HdSavedReply::query()
            ->where('is_active', true)
            ->where(function ($q) use ($userTeamIds): void {
                $q->where('scope', HdSavedReplyScope::Global->value)
                    ->orWhere(fn ($sub) => $sub->where('scope', HdSavedReplyScope::Team->value)->whereIn('team_id', $userTeamIds))
                    ->orWhere(fn ($sub) => $sub->where('scope', HdSavedReplyScope::Personal->value)->where('user_id', auth()->id()));
            })
            ->orderBy('title')
            ->get();

        $similarTickets = CrmTicket::query()
            ->where('id', '!=', $ticket->id)
            ->where(function ($q) use ($ticket): void {
                if ($ticket->company_id) {
                    $q->where('company_id', $ticket->company_id);
                }
                if ($ticket->contact_id) {
                    $q->orWhere('contact_id', $ticket->contact_id);
                }
                if ($ticket->user_id) {
                    $q->orWhere('user_id', $ticket->user_id);
                }
            })
            ->latest('id')
            ->limit(5)
            ->get();

        $mergeCandidates = CrmTicket::query()
            ->where('id', '!=', $ticket->id)
            ->where('is_merged', false)
            ->whereNotIn('status', [CrmTicketStatus::Closed->value])
            ->latest('id')
            ->limit(25)
            ->get(['id', 'ticket_number', 'subject']);

        return view('admin.helpdesk.tickets.show', [
            'ticket' => $ticket,
            'statuses' => CrmTicketStatus::cases(),
            'priorities' => CrmPriority::cases(),
            'ticketTypes' => HdTicketType::query()->where('is_active', true)->orderBy('name')->get(),
            'teams' => HdTeam::query()->where('is_active', true)->orderBy('name')->get(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'savedReplies' => $savedReplies,
            'presetEmojis' => HdReplyReaction::PRESET_EMOJIS,
            'similarTickets' => $similarTickets,
            'mergeCandidates' => $mergeCandidates,
        ]);
    }

    public function update(Request $request, CrmTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(CrmTicketStatus::class)],
            'priority' => ['required', Rule::enum(CrmPriority::class)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'team_id' => ['nullable', 'exists:hd_teams,id'],
            'ticket_type_id' => ['nullable', 'exists:hd_ticket_types,id'],
            'resolution_details' => ['nullable', 'string'],
            'tags' => ['nullable', 'string', 'max:500'],
            'custom_fields' => ['nullable', 'array'],
        ]);

        $newStatus = CrmTicketStatus::from($validated['status']);
        $tags = isset($validated['tags'])
            ? collect(explode(',', (string) $validated['tags']))->map(fn (string $t): string => trim($t))->filter()->values()->all()
            : $ticket->tags;

        $ticket->update([
            'priority' => $validated['priority'],
            'assigned_to' => $validated['assigned_to'] ?? null,
            'team_id' => $validated['team_id'] ?? null,
            'ticket_type_id' => $validated['ticket_type_id'] ?? null,
            'tags' => $tags,
            'custom_fields' => $validated['custom_fields'] ?? $ticket->custom_fields,
        ]);

        $this->tickets->changeStatus($ticket, $newStatus, $validated['resolution_details'] ?? null);

        return back()->with('status', 'Ticket updated.');
    }

    public function reply(Request $request, CrmTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string'],
            'is_internal' => ['nullable', 'boolean'],
            'saved_reply_id' => ['nullable', 'exists:hd_saved_replies,id'],
        ]);

        $this->tickets->postReply(
            $ticket,
            $request->user(),
            $validated['body'],
            $request->boolean('is_internal'),
            [],
            true,
        );

        if (! empty($validated['saved_reply_id'])) {
            $savedReply = HdSavedReply::query()->find($validated['saved_reply_id']);
            if ($savedReply) {
                $this->tickets->applySavedReplyActions($savedReply, $ticket, $request->user());
            }
        }

        return back()->with('status', 'Reply posted.');
    }

    public function togglePinReply(CrmTicket $ticket, CrmTicketReply $reply): RedirectResponse
    {
        abort_unless($reply->ticket_id === $ticket->id, 404);

        $isPinned = ! $reply->is_pinned;
        $reply->update([
            'is_pinned' => $isPinned,
            'pinned_by' => $isPinned ? auth()->id() : null,
            'pinned_at' => $isPinned ? now() : null,
        ]);

        return back()->with('status', $isPinned ? 'Comment pinned.' : 'Comment unpinned.');
    }

    public function toggleReaction(Request $request, CrmTicket $ticket, CrmTicketReply $reply): RedirectResponse
    {
        abort_unless($reply->ticket_id === $ticket->id, 404);

        $validated = $request->validate([
            'emoji' => ['required', 'string', Rule::in(HdReplyReaction::PRESET_EMOJIS)],
        ]);

        $existing = HdReplyReaction::query()
            ->where('reply_id', $reply->id)
            ->where('user_id', auth()->id())
            ->where('emoji', $validated['emoji'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            HdReplyReaction::query()->create([
                'reply_id' => $reply->id,
                'user_id' => auth()->id(),
                'emoji' => $validated['emoji'],
            ]);
        }

        return back();
    }

    public function merge(Request $request, CrmTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'target_ticket_id' => ['required', 'exists:crm_tickets,id', 'different:id'],
        ]);

        $target = CrmTicket::query()->findOrFail($validated['target_ticket_id']);
        $this->tickets->mergeTickets($ticket, $target, $request->user());

        return redirect()
            ->route('admin.helpdesk.tickets.show', $target)
            ->with('status', "Merged {$ticket->ticket_number} into {$target->ticket_number}.");
    }

    public function split(Request $request, CrmTicket $ticket, CrmTicketReply $reply): RedirectResponse
    {
        abort_unless($reply->ticket_id === $ticket->id, 404);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
        ]);

        $newTicket = $this->tickets->splitTicket($ticket, $reply, $validated['subject'], $request->user());

        return redirect()
            ->route('admin.helpdesk.tickets.show', $newTicket)
            ->with('status', "Split into new ticket {$newTicket->ticket_number}.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ticket_ids' => ['required', 'array', 'min:1'],
            'ticket_ids.*' => ['integer', 'exists:crm_tickets,id'],
            'action' => ['required', 'in:assign,status,priority,team,reply'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'status' => ['nullable', Rule::enum(CrmTicketStatus::class)],
            'priority' => ['nullable', Rule::enum(CrmPriority::class)],
            'team_id' => ['nullable', 'exists:hd_teams,id'],
            'reply_body' => ['nullable', 'string'],
        ]);

        $tickets = CrmTicket::query()->whereIn('id', $validated['ticket_ids'])->get();

        foreach ($tickets as $ticket) {
            match ($validated['action']) {
                'assign' => $ticket->update(['assigned_to' => $validated['assigned_to'] ?? null]),
                'status' => ! empty($validated['status']) ? $this->tickets->changeStatus($ticket, CrmTicketStatus::from($validated['status'])) : null,
                'priority' => ! empty($validated['priority']) ? $ticket->update(['priority' => $validated['priority']]) : null,
                'team' => $ticket->update(['team_id' => $validated['team_id'] ?? null]),
                'reply' => ! empty($validated['reply_body']) ? $this->tickets->postReply($ticket, $request->user(), $validated['reply_body']) : null,
            };
        }

        return back()->with('status', "Updated {$tickets->count()} ticket(s).");
    }

    public function saveView(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'status' => ['nullable', 'string'],
            'priority' => ['nullable', 'string'],
            'agreement_status' => ['nullable', 'string'],
            'team_id' => ['nullable', 'integer'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $slug = Str::slug($validated['label']).'-'.Str::lower(Str::random(4));

        HdTicketView::query()->create([
            'label' => $validated['label'],
            'slug' => $slug,
            'user_id' => auth()->id(),
            'is_pinned' => true,
            'is_public' => $request->boolean('is_public'),
            'filters' => array_filter([
                'status' => $validated['status'] ?? null,
                'priority' => $validated['priority'] ?? null,
                'agreement_status' => $validated['agreement_status'] ?? null,
                'team_id' => $validated['team_id'] ?? null,
            ]),
        ]);

        return redirect()->route('admin.helpdesk.tickets.index', ['view' => $slug])
            ->with('status', 'Saved view created.');
    }

    public function destroy(CrmTicket $ticket): RedirectResponse
    {
        $ticket->delete();

        return redirect()
            ->route('admin.helpdesk.tickets.index')
            ->with('status', 'Ticket deleted.');
    }
}
