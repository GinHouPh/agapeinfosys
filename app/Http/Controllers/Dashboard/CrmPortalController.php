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
use App\Services\Crm\CrmAutomationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmPortalController extends Controller
{
    public function __construct(private readonly CrmAutomationService $automation) {}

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
            ->with(['project', 'assignee'])
            ->where(function ($q) use ($contactIds, $companyIds): void {
                $q->where('user_id', auth()->id())
                    ->orWhereIn('contact_id', $contactIds)
                    ->orWhereIn('company_id', $companyIds);
            })
            ->latest('id')
            ->paginate(15);

        return view('dashboard.crm.tickets', compact('tickets'));
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:60'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'description' => ['required', 'string'],
        ]);

        $contact = $this->primaryContact();

        $ticket = CrmTicket::query()->create([
            'subject' => $validated['subject'],
            'category' => $validated['category'],
            'priority' => CrmPriority::from($validated['priority']),
            'status' => CrmTicketStatus::New,
            'description' => $validated['description'],
            'user_id' => auth()->id(),
            'contact_id' => $contact?->id,
            'company_id' => $contact?->company_id,
        ]);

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
            'replies' => fn ($q) => $q->where('is_internal', false)->with('user'),
        ]);

        return view('dashboard.crm.ticket-show', compact('ticket'));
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

        $ticket->replies()->create([
            'user_id' => auth()->id(),
            'body' => $validated['body'],
            'is_internal' => false,
        ]);

        return back()->with('status', 'Reply sent.');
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
