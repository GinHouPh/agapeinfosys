@extends('layouts.admin')

@section('title', 'HelpDesk Settings')
@section('heading', 'HelpDesk Settings, Types & Templates')

@section('content')
    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.helpdesk.settings.update') }}" class="admin-card space-y-4">
            @csrf @method('PUT')
            <h2 class="text-base text-white">General &amp; Portal Settings</h2>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Brand Name</label>
                <input type="text" name="brand_name" required value="{{ $settings['brand_name'] }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Auto-Close After (Days)</label>
                <input type="number" name="auto_close_after_days" required value="{{ $settings['auto_close_after_days'] }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">KB Hero Title</label>
                <input type="text" name="kb_banner_title" required value="{{ $settings['kb_banner_title'] }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">KB Hero Subtitle</label>
                <input type="text" name="kb_banner_subtitle" required value="{{ $settings['kb_banner_subtitle'] }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Outside Working Hours Message</label>
                <textarea name="outside_working_hours_message" rows="2" required class="input">{{ $settings['outside_working_hours_message'] }}</textarea>
            </div>
            <div class="grid gap-2 sm:grid-cols-2 text-xs text-body">
                <label class="flex items-center gap-2"><input type="checkbox" name="public_knowledge_base" value="1" @checked($settings['public_knowledge_base'])> Public Knowledge Base</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="prefer_knowledge_base" value="1" @checked($settings['prefer_knowledge_base'])> Suggest KB on New Ticket</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="allow_anonymous_article_voting" value="1" @checked($settings['allow_anonymous_article_voting'])> Anonymous Article Voting</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="auto_close_tickets" value="1" @checked($settings['auto_close_tickets'])> Auto-Close Stale Tickets</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="is_feedback_mandatory" value="1" @checked($settings['is_feedback_mandatory'])> Mandatory CSAT on Close</label>
                <label class="flex items-center gap-2"><input type="checkbox" name="enable_outside_hours_banner" value="1" @checked($settings['enable_outside_hours_banner'])> Show Outside-Hours Banner</label>
            </div>
            <button type="submit" class="btn">Save Settings<span class="btn__strip"></span></button>
        </form>

        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.helpdesk.settings.types.store') }}" class="admin-card space-y-3">
                @csrf
                <h2 class="text-base text-white">Ticket Types</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($ticketTypes as $type)
                        <span class="badge badge--on">{{ $type->name }} ({{ $type->default_priority->label() }})</span>
                    @endforeach
                </div>
                <div class="grid gap-2 sm:grid-cols-2 pt-2 border-t border-line">
                    <input type="text" name="name" required placeholder="New ticket type *" class="input">
                    <select name="default_priority" class="input">
                        @foreach ($priorities as $pr)
                            <option value="{{ $pr->value }}">{{ $pr->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="tag border-accent text-accent">Add Ticket Type</button>
            </form>

            <form method="POST" action="{{ route('admin.helpdesk.settings.templates.store') }}" class="admin-card space-y-3">
                @csrf
                <h2 class="text-base text-white">Ticket Templates</h2>
                <div class="space-y-1 text-xs text-body">
                    @foreach ($templates as $tpl)
                        <div><strong class="text-white">{{ $tpl->name }}</strong> — {{ $tpl->fields->count() }} custom field(s)</div>
                    @endforeach
                </div>
                <div class="space-y-2 pt-2 border-t border-line">
                    <input type="text" name="name" required placeholder="Template name *" class="input">
                    <div class="grid gap-2 sm:grid-cols-2">
                        <select name="ticket_type_id" class="input">
                            <option value="">Ticket Type…</option>
                            @foreach ($ticketTypes as $type)
                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                            @endforeach
                        </select>
                        <select name="default_priority" class="input">
                            @foreach ($priorities as $pr)
                                <option value="{{ $pr->value }}">{{ $pr->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <textarea name="description_template" rows="2" placeholder="Default description prompt…" class="input"></textarea>
                </div>
                <button type="submit" class="tag border-accent text-accent">Add Template</button>
            </form>
        </div>
    </div>
@endsection
