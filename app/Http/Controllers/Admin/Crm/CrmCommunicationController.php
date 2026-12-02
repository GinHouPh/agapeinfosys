<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCommunication;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmEmailTemplate;
use App\Models\Crm\CrmLead;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class CrmCommunicationController extends Controller
{
    public function index(Request $request): View
    {
        $channel = trim((string) $request->query('channel', ''));

        $communications = CrmCommunication::query()
            ->with(['sender', 'subjectRecord'])
            ->when($channel !== '', fn ($q) => $q->where('channel', $channel))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $templates = CrmEmailTemplate::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.crm.communications.index', compact('communications', 'templates', 'channel'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:email,call,whatsapp,meeting'],
            'direction' => ['required', 'in:outbound,inbound'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'recipient_phone' => ['nullable', 'string', 'max:40'],
            'send_email_now' => ['nullable', 'boolean'],
            'subject_kind' => ['nullable', 'in:lead,contact,company,deal'],
            'subject_id' => ['nullable', 'integer'],
        ]);

        $subjectType = match ($validated['subject_kind'] ?? null) {
            'lead' => CrmLead::class,
            'contact' => CrmContact::class,
            'company' => CrmCompany::class,
            'deal' => CrmDeal::class,
            default => null,
        };

        if ($validated['channel'] === 'email' && $request->boolean('send_email_now') && ! empty($validated['recipient_email'])) {
            Mail::raw($validated['body'], function ($message) use ($validated): void {
                $message->to($validated['recipient_email'])
                    ->subject($validated['subject'] ?: 'Message from Agape Infosys');
            });
        }

        CrmCommunication::query()->create([
            'channel' => $validated['channel'],
            'direction' => $validated['direction'],
            'subject' => $validated['subject'] ?? null,
            'body' => $validated['body'],
            'recipient_email' => $validated['recipient_email'] ?? null,
            'recipient_phone' => $validated['recipient_phone'] ?? null,
            'subject_type' => $subjectType,
            'subject_id' => $subjectType ? ($validated['subject_id'] ?? null) : null,
            'sent_by' => auth()->id(),
            'sent_at' => now(),
        ]);

        return back()->with('status', 'Communication logged.');
    }
}
