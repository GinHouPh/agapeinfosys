@extends('layouts.app')

@section('title', 'Support Tickets')

@section('content')
    @include('dashboard.partials.nav', [
        'title' => 'Support Tickets',
        'lead' => 'Submit a support request or track existing tickets with our engineering team.',
    ])

    @if ($outsideHours && $outsideHoursMessage !== '')
        <div class="admin-card mb-6 border-accent/40 text-sm text-body">
            {{ $outsideHoursMessage }}
        </div>
    @endif

    <form action="{{ route('dashboard.crm.tickets.store') }}" method="POST" class="admin-card mb-8 space-y-4">
        @csrf
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg text-white">Open a New Support Ticket</h2>
            <a href="{{ route('help.index') }}" class="text-xs text-accent uppercase">Browse Knowledge Base →</a>
        </div>

        <div class="grid gap-4 sm:grid-cols-4">
            <input type="text" name="subject" id="portal-ticket-subject" required placeholder="Subject *" class="input sm:col-span-2" oninput="suggestKbArticles(this.value)">
            <select name="category" class="input">
                <option value="website_issues">Website Issue</option>
                <option value="application_issues">Application Issue</option>
                <option value="server_issues">Server / Hosting</option>
                <option value="cloud_services">Cloud Services</option>
                <option value="general_inquiry">General Inquiry</option>
            </select>
            <select name="priority" class="input">
                <option value="low">Low</option>
                <option value="medium" selected>Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
            </select>
        </div>

        <div id="kb-suggestions" class="hidden rounded border border-line bg-ink/80 p-3 space-y-1 text-xs">
            <p class="text-accent uppercase">Suggested Knowledge Base Articles</p>
            <div id="kb-suggestions-list" class="space-y-1"></div>
        </div>

        @if ($templates->isNotEmpty())
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs text-muted uppercase">Ticket Template</label>
                    <select name="template_id" class="input">
                        @foreach ($templates as $tpl)
                            <option value="{{ $tpl->id }}" @selected($tpl->is_default)>{{ $tpl->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @endif

        <textarea name="description" rows="3" required placeholder="Describe the issue or request…" class="input"></textarea>
        <button type="submit" class="btn">Submit Ticket<span class="btn__strip"></span></button>
    </form>

    <div class="admin-card !p-0">
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Ticket #</th>
                        <th>Subject</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>SLA Due</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr>
                            <td class="font-mono text-white">{{ $ticket->ticket_number }}</td>
                            <td class="text-body">{{ $ticket->subject }}</td>
                            <td><span class="badge {{ $ticket->priority->badgeClass() }}">{{ $ticket->priority->label() }}</span></td>
                            <td><span class="badge {{ $ticket->status->badgeClass() }}">{{ $ticket->status->label() }}</span></td>
                            <td class="font-mono text-xs text-muted">{{ $ticket->resolution_by?->format('d M, H:i') ?? '—' }}</td>
                            <td class="text-right"><a href="{{ route('dashboard.crm.tickets.show', $ticket) }}" class="text-xs text-accent uppercase">Open</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-muted">No support tickets yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $tickets->links('partials.pagination') }}
    </div>

    <script>
        let kbTimer = null;
        function suggestKbArticles(q) {
            clearTimeout(kbTimer);
            const box = document.getElementById('kb-suggestions');
            const list = document.getElementById('kb-suggestions-list');
            if (!q || q.trim().length < 3) {
                box.classList.add('hidden');
                return;
            }
            kbTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`{{ route('help.search') }}?q=${encodeURIComponent(q.trim())}`);
                    const data = await res.json();
                    if (!data.articles || data.articles.length === 0) {
                        box.classList.add('hidden');
                        return;
                    }
                    list.innerHTML = data.articles.map(a =>
                        `<a href="${a.url}" target="_blank" class="block text-body hover:text-accent">${a.title}</a>`
                    ).join('');
                    box.classList.remove('hidden');
                } catch (_) {}
            }, 250);
        }
    </script>
@endsection
