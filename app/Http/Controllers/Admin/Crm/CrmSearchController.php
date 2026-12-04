<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Enums\Crm\CrmActivityStatus;
use App\Http\Controllers\Controller;
use App\Models\Crm\CrmActivity;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmInvoice;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmProject;
use App\Models\Crm\CrmTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CrmSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $user = $request->user();

        if (mb_strlen($q) < 2) {
            $upcoming = CrmActivity::query()
                ->where('assigned_to', $user->id)
                ->whereNotIn('status', [CrmActivityStatus::Completed->value, CrmActivityStatus::Cancelled->value])
                ->orderBy('due_at')
                ->limit(5)
                ->get(['id', 'subject', 'type', 'due_at'])
                ->map(fn (CrmActivity $a): array => [
                    'type' => 'Activity',
                    'title' => $a->subject,
                    'subtitle' => $a->type->label().($a->due_at ? ' · Due '.$a->due_at->format('d M, H:i') : ''),
                    'url' => route('admin.crm.activities.index'),
                ]);

            return response()->json(['matches' => [], 'upcoming' => $upcoming]);
        }

        $matches = collect();

        if ($user->hasPermission('crm.leads.manage')) {
            $matches = $matches->merge(
                CrmLead::query()
                    ->where(fn ($w) => $w->where('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('lead_code', 'like', "%{$q}%"))
                    ->limit(5)
                    ->get()
                    ->map(fn (CrmLead $l): array => [
                        'type' => 'Lead',
                        'title' => $l->full_name,
                        'subtitle' => trim(($l->lead_code ?? '').' · '.($l->company_name ?: $l->email)),
                        'url' => route('admin.crm.leads.show', $l),
                    ])
            );
        }

        if ($user->hasPermission('crm.contacts.manage')) {
            $matches = $matches->merge(
                CrmCompany::query()
                    ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('company_code', 'like', "%{$q}%"))
                    ->limit(4)
                    ->get()
                    ->map(fn (CrmCompany $c): array => [
                        'type' => 'Company',
                        'title' => $c->name,
                        'subtitle' => $c->company_code,
                        'url' => route('admin.crm.companies.show', $c),
                    ])
            );

            $matches = $matches->merge(
                CrmContact::query()
                    ->where(fn ($w) => $w->where('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                    ->limit(4)
                    ->get()
                    ->map(fn (CrmContact $c): array => [
                        'type' => 'Contact',
                        'title' => $c->full_name,
                        'subtitle' => $c->email ?: $c->contact_code,
                        'url' => route('admin.crm.contacts.show', $c),
                    ])
            );
        }

        if ($user->hasPermission('crm.deals.manage')) {
            $matches = $matches->merge(
                CrmDeal::query()
                    ->where(fn ($w) => $w->where('title', 'like', "%{$q}%")->orWhere('deal_code', 'like', "%{$q}%"))
                    ->limit(4)
                    ->get()
                    ->map(fn (CrmDeal $d): array => [
                        'type' => 'Deal',
                        'title' => $d->title,
                        'subtitle' => "{$d->deal_code} · {$d->stage->label()}",
                        'url' => route('admin.crm.deals.show', $d),
                    ])
            );
        }

        if ($user->hasPermission('crm.projects.manage')) {
            $matches = $matches->merge(
                CrmProject::query()
                    ->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('project_code', 'like', "%{$q}%"))
                    ->limit(3)
                    ->get()
                    ->map(fn (CrmProject $p): array => [
                        'type' => 'Project',
                        'title' => $p->name,
                        'subtitle' => "{$p->project_code} · {$p->progress}%",
                        'url' => route('admin.crm.projects.show', $p),
                    ])
            );
        }

        if ($user->hasPermission('crm.tickets.manage')) {
            $matches = $matches->merge(
                CrmTicket::query()
                    ->where(fn ($w) => $w->where('subject', 'like', "%{$q}%")->orWhere('ticket_number', 'like', "%{$q}%"))
                    ->limit(3)
                    ->get()
                    ->map(fn (CrmTicket $t): array => [
                        'type' => 'Ticket',
                        'title' => $t->subject,
                        'subtitle' => "{$t->ticket_number} · {$t->status->label()}",
                        'url' => route('admin.crm.tickets.show', $t),
                    ])
            );
        }

        if ($user->hasPermission('crm.invoices.manage')) {
            $matches = $matches->merge(
                CrmInvoice::query()
                    ->where('invoice_number', 'like', "%{$q}%")
                    ->limit(3)
                    ->get()
                    ->map(fn (CrmInvoice $i): array => [
                        'type' => 'Invoice',
                        'title' => $i->invoice_number,
                        'subtitle' => "{$i->currency} ".number_format((float) $i->total, 2)." · {$i->status->label()}",
                        'url' => route('admin.crm.invoices.show', $i),
                    ])
            );
        }

        return response()->json([
            'matches' => $matches->values()->take(15),
            'upcoming' => [],
        ]);
    }
}
