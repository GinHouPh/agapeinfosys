<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmQuotationStatus;
use App\Enums\Crm\CrmTicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmQuotation;
use App\Models\Crm\CrmTicket;
use App\Models\HelpDesk\HdSetting;
use App\Models\HelpDesk\HdTicketTemplate;
use App\Services\Crm\CrmAutomationService;
use App\Services\HelpDesk\HdSlaService;
use App\Services\HelpDesk\HdTicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmPortalController extends Controller
{
    public function __construct(
        private readonly CrmAutomationService $automation,
        private readonly HdTicketService $helpdeskTickets,
        private readonly HdSlaService $sla,
    ) {}

    public function quotations(): View
    {
        [$contactIds, $companyIds] = $this->clientScopeIds();

        $quotations = CrmQuotation::query()
            ->with('company')
            ->where(function ($q) use ($contactIds, $companyIds): void {
                $q->whereIn('contact_id', $contactIds)
                    ->orWhereIn('company_id', $companyIds);
            })
            ->latest('id')
            ->paginate(15);

        return view('dashboard.crm.quotations', compact('quotations'));
    }

    public function showQuotation(CrmQuotation $quotation): View
    {
        $this->authorizeScope($quotation->contact_id, $quotation->company_id);

        if ($quotation->status === CrmQuotationStatus::Sent) {
            $quotation->update(['status' => CrmQuotationStatus::Viewed]);
        }

        $quotation->load(['company', 'contact', 'items']);

        return view('dashboard.crm.quotation-show', compact('quotation'));
    }

    public function respondQuotation(Request $request, CrmQuotation $quotation): RedirectResponse
    {
        $this->authorizeScope($quotation->contact_id, $quotation->company_id);

        if (! in_array($quotation->status, [CrmQuotationStatus::Sent, CrmQuotationStatus::Viewed], true)) {
            return back()->withErrors(['decision' => 'This quotation can no longer be modified.']);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:accepted,rejected'],
        ]);

        $quotation->update(['status' => CrmQuotationStatus::from($validated['decision'])]);

        return back()->with('status', 'Quotation response recorded.');
    }

    public function invoices(): View
    {
        [$contactIds, $companyIds] = $this->clientScopeIds();

        $invoices = CrmInvoice::query()
            ->with(['company', 'project'])
            ->where(function ($q) use ($contactIds, $companyIds): void {
                $q->whereIn('contact_id', $contactIds)
                    ->orWhereIn('company_id', $companyIds);
            })
            ->latest('id')
            ->paginate(15);

        return view('dashboard.crm.invoices', compact('invoices'));
    }

    public function showInvoice(CrmInvoice $invoice): View
    {
        $this->authorizeScope($invoice->contact_id, $invoice->company_id);
        $invoice->load(['company', 'contact', 'items', 'payments']);

        return view('dashboard.crm.invoice-show', compact('invoice'));
    }

    public function projects(): View
    {
        [$contactIds, $companyIds] = $this->clientScopeIds();

        $projects = CrmProject::query()
            ->with(['company', 'manager', 'milestones'])
            ->where(function ($q) use ($contactIds, $companyIds): void {
                $q->whereIn('contact_id', $contactIds)
                    ->orWhereIn('company_id', $companyIds);
            })
            ->latest('id')
            ->paginate(15);

        return view('dashboard.crm.projects', compact('projects'));
    }

    public function tickets(): View
    {
        [$contactIds, $companyIds] = $this->clientScopeIds();

        $tickets = CrmTicket::query()
            ->with(['project', 'assignee', 'team', 'slaPolicy'])
            ->where(function ($q) use ($contactIds, $companyIds): void {
                $q->where('user_id', auth()->id())
                    ->orWhereIn('contact_id', $contactIds)
                    ->orWhereIn('company_id', $companyIds);
            })
            ->latest('id')
            ->paginate(15);

        $templates = HdTicketTemplate::query()
            ->with('fields')
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $outsideHours = (bool) HdSetting::getValue('enable_outside_hours_banner', true)
            && $this->sla->isOutsideWorkingHours();

        return view('dashboard.crm.tickets', [
            'tickets' => $tickets,
            'templates' => $templates,
            'outsideHours' => $outsideHours,
            'outsideHoursMessage' => (string) HdSetting::getValue('outside_working_hours_message', ''),
        ]);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'description' => ['required', 'string'],
            'template_id' => ['nullable', 'exists:hd_ticket_templates,id'],
            'custom_fields' => ['nullable', 'array'],
        ]);

        $contact = $this->primaryContact();
        $template = ! empty($validated['template_id'])
            ? HdTicketTemplate::query()->find($validated['template_id'])
            : null;

        $ticket = $this->helpdeskTickets->createTicket([
            'subject' => $validated['subject'],
            'category' => $validated['category'],
            'priority' => CrmPriority::from($validated['priority']),
            'status' => CrmTicketStatus::New,
            'description' => $validated['description'],
            'template_id' => $template?->id,
            'ticket_type_id' => $template?->ticket_type_id,
            'custom_fields' => $validated['custom_fields'] ?? null,
            'user_id' => auth()->id(),
            'contact_id' => $contact?->id,
            'company_id' => $contact?->company_id,
        ], $request->user());

        $this->automation->handleTicketCreated($ticket);

        return redirect()
            ->route('dashboard.crm.tickets.show', $ticket)
            ->with('status', "Support ticket {$ticket->ticket_number} submitted.");
    }

    public function showTicket(CrmTicket $ticket): View
    {
        [$contactIds, $companyIds] = $this->clientScopeIds();
        $allowed = $ticket->user_id === auth()->id()
            || in_array($ticket->contact_id, $contactIds, true)
            || in_array($ticket->company_id, $companyIds, true);

        abort_unless($allowed, 403);

        $ticket->load([
            'project',
            'assignee',
            'team',
            'slaPolicy',
            'template.fields',
            'statusLogs',
            'replies' => fn ($q) => $q->where('is_internal', false)->with('user'),
        ]);

        return view('dashboard.crm.ticket-show', [
            'ticket' => $ticket,
            'isFeedbackMandatory' => (bool) HdSetting::getValue('is_feedback_mandatory', false),
            'hasAgentReplied' => $ticket->first_responded_at !== null,
        ]);
    }

    public function replyTicket(Request $request, CrmTicket $ticket): RedirectResponse
    {
        [$contactIds, $companyIds] = $this->clientScopeIds();
        $allowed = $ticket->user_id === auth()->id()
            || in_array($ticket->contact_id, $contactIds, true)
            || in_array($ticket->company_id, $companyIds, true);

        abort_unless($allowed, 403);

        $validated = $request->validate([
            'body' => ['required', 'string'],
        ]);

        $this->helpdeskTickets->postReply($ticket, $request->user(), $validated['body'], false, [], false);

        return back()->with('status', 'Reply sent.');
    }

    public function closeTicket(Request $request, CrmTicket $ticket): RedirectResponse
    {
        [$contactIds, $companyIds] = $this->clientScopeIds();
        $allowed = $ticket->user_id === auth()->id()
            || in_array($ticket->contact_id, $contactIds, true)
            || in_array($ticket->company_id, $companyIds, true);

        abort_unless($allowed, 403);

        $isMandatory = (bool) HdSetting::getValue('is_feedback_mandatory', false) && $ticket->first_responded_at !== null;

        $validated = $request->validate([
            'rating' => [$isMandatory ? 'required' : 'nullable', 'integer', 'min:1', 'max:5'],
            'option' => ['nullable', 'string', 'max:60'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! empty($validated['rating'])) {
            $this->helpdeskTickets->submitFeedback(
                $ticket,
                (int) $validated['rating'],
                $validated['option'] ?? null,
                $validated['comment'] ?? null,
            );
        }

        $this->helpdeskTickets->changeStatus($ticket, CrmTicketStatus::Closed);

        return back()->with('status', 'Ticket closed.');
    }

    /**
     * @return array{0: list<int>, 1: list<int>}
     */
    private function clientScopeIds(): array
    {
        $user = auth()->user();
        $contacts = CrmContact::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id);
                if ($user->hasVerifiedEmail()) {
                    $query->orWhere('email', $user->email);
                }
            })
            ->get(['id', 'company_id']);

        return [
            $contacts->pluck('id')->all(),
            $contacts->pluck('company_id')->filter()->unique()->values()->all(),
        ];
    }

    private function primaryContact(): ?CrmContact
    {
        $user = auth()->user();

        return CrmContact::query()
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id);
                if ($user->hasVerifiedEmail()) {
                    $query->orWhere('email', $user->email);
                }
            })
            ->first();
    }

    private function authorizeScope(?int $contactId, ?int $companyId): void
    {
        [$contactIds, $companyIds] = $this->clientScopeIds();

        $allowed = ($contactId !== null && in_array($contactId, $contactIds, true))
            || ($companyId !== null && in_array($companyId, $companyIds, true));

        abort_unless($allowed, 403);
    }
}
