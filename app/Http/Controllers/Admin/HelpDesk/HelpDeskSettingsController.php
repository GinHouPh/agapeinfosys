<?php

namespace App\Http\Controllers\Admin\HelpDesk;

use App\Enums\Crm\CrmPriority;
use App\Http\Controllers\Controller;
use App\Models\HelpDesk\HdSetting;
use App\Models\HelpDesk\HdTicketTemplate;
use App\Models\HelpDesk\HdTicketType;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HelpDeskSettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.helpdesk.settings.index', [
            'settings' => HdSetting::allSettings(),
            'ticketTypes' => HdTicketType::query()->orderBy('name')->get(),
            'templates' => HdTicketTemplate::query()->with(['ticketType', 'fields'])->orderBy('name')->get(),
            'priorities' => CrmPriority::cases(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'max:120'],
            'auto_close_after_days' => ['required', 'integer', 'min:1', 'max:365'],
            'kb_banner_title' => ['required', 'string', 'max:200'],
            'kb_banner_subtitle' => ['required', 'string', 'max:300'],
            'outside_working_hours_message' => ['required', 'string', 'max:500'],
        ]);

        $booleans = [
            'public_knowledge_base',
            'prefer_knowledge_base',
            'allow_anonymous_article_voting',
            'auto_close_tickets',
            'is_feedback_mandatory',
            'enable_comment_reactions',
            'enable_outside_hours_banner',
        ];

        foreach ($validated as $key => $value) {
            HdSetting::setValue($key, $value);
        }

        foreach ($booleans as $key) {
            HdSetting::setValue($key, $request->boolean($key));
        }

        return back()->with('status', 'HelpDesk settings saved.');
    }

    public function storeTicketType(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'unique:hd_ticket_types,name'],
            'default_priority' => ['required', Rule::enum(CrmPriority::class)],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        HdTicketType::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'default_priority' => $validated['default_priority'],
            'description' => $validated['description'] ?? null,
        ]);

        return back()->with('status', 'Ticket type created.');
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:hd_ticket_templates,name'],
            'about' => ['nullable', 'string', 'max:300'],
            'description_template' => ['nullable', 'string'],
            'ticket_type_id' => ['nullable', 'exists:hd_ticket_types,id'],
            'default_priority' => ['required', Rule::enum(CrmPriority::class)],
        ]);

        HdTicketTemplate::query()->create([
            ...$validated,
            'slug' => Str::slug($validated['name']),
        ]);

        return back()->with('status', 'Ticket template created.');
    }
}
