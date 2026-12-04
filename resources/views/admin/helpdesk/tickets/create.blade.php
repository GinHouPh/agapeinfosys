@extends('layouts.admin')

@section('title', 'New HelpDesk Ticket')
@section('heading', 'Create HelpDesk Ticket')

@section('content')
    @if ($templates->isNotEmpty())
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <span class="text-xs text-muted uppercase">Template:</span>
            @foreach ($templates as $tpl)
                <a href="{{ route('admin.helpdesk.tickets.create', ['template_id' => $tpl->id]) }}"
                   class="tag {{ $selectedTemplate?->id === $tpl->id ? 'border-accent text-accent' : '' }}">
                    {{ $tpl->name }}
                </a>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('admin.helpdesk.tickets.store') }}" class="admin-card space-y-5">
        @csrf
        <input type="hidden" name="template_id" value="{{ $selectedTemplate?->id }}">

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Subject *</label>
                <input type="text" name="subject" required value="{{ old('subject') }}" class="input">
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Category *</label>
                <input type="text" name="category" required value="{{ old('category', 'general_inquiry') }}" class="input">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Ticket Type</label>
                <select name="ticket_type_id" class="input">
                    <option value="">None</option>
                    @foreach ($ticketTypes as $type)
                        <option value="{{ $type->id }}" @selected(old('ticket_type_id', $selectedTemplate?->ticket_type_id) == $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Priority *</label>
                <select name="priority" class="input">
                    @foreach ($priorities as $pr)
                        <option value="{{ $pr->value }}" @selected(old('priority', $selectedTemplate?->default_priority?->value ?? 'medium') === $pr->value)>{{ $pr->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Status *</label>
                <select name="status" class="input">
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(old('status', 'new') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Team</label>
                <select name="team_id" class="input">
                    <option value="">Auto / None</option>
                    @foreach ($teams as $team)
                        <option value="{{ $team->id }}" @selected(old('team_id') == $team->id)>{{ $team->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Company</label>
                <select name="company_id" class="input">
                    <option value="">None</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id') == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Contact</label>
                <select name="contact_id" class="input">
                    <option value="">None</option>
                    @foreach ($contacts as $contact)
                        <option value="{{ $contact->id }}" @selected(old('contact_id') == $contact->id)>{{ $contact->first_name }} {{ $contact->last_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Project</label>
                <select name="project_id" class="input">
                    <option value="">None</option>
                    @foreach ($projects as $project)
                        <option value="{{ $project->id }}" @selected(old('project_id') == $project->id)>{{ $project->project_code }} — {{ $project->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Assign Agent</label>
                <select name="assigned_to" class="input">
                    <option value="">Auto-assign</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(old('assigned_to') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if ($selectedTemplate && $selectedTemplate->fields->isNotEmpty())
            <div class="border-t border-line pt-4">
                <h3 class="mb-3 text-xs text-muted uppercase">Template Fields ({{ $selectedTemplate->name }})</h3>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($selectedTemplate->fields as $field)
                        <div>
                            <label class="mb-1 block text-xs text-muted uppercase">{{ $field->label }} {{ $field->is_required ? '*' : '' }}</label>
                            @if ($field->field_type === 'select' && ! empty($field->options))
                                <select name="custom_fields[{{ $field->field_key }}]" class="input" @required($field->is_required)>
                                    <option value="">Select…</option>
                                    @foreach ($field->options as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="text" name="custom_fields[{{ $field->field_key }}]" placeholder="{{ $field->placeholder }}" class="input" @required($field->is_required)>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div>
            <label class="mb-1 block text-xs text-muted uppercase">Description *</label>
            <textarea name="description" rows="6" required class="input">{{ old('description', $selectedTemplate?->description_template) }}</textarea>
        </div>

        <div>
            <label class="mb-1 block text-xs text-muted uppercase">Tags (comma separated)</label>
            <input type="text" name="tags" value="{{ old('tags') }}" placeholder="billing, urgent, v2" class="input">
        </div>

        <button type="submit" class="btn">Create Ticket<span class="btn__strip"></span></button>
    </form>
@endsection
