@extends('layouts.admin')

@section('title', 'Sales Pipeline')
@section('heading', 'Sales Pipeline — Kanban')

@section('content')
    <div class="mb-6 flex items-center justify-between gap-4">
        <p class="text-sm text-muted">Drag and drop deals between stages to update pipeline progress.</p>
        <div class="flex gap-2">
            <a href="{{ route('admin.crm.deals.index') }}" class="tag">List View</a>
            <a href="{{ route('admin.crm.deals.create') }}" class="tag border-accent text-accent">+ New Deal</a>
        </div>
    </div>

    <div class="flex gap-4 overflow-x-auto pb-6" id="kanban-board">
        @foreach ($stages as $stage)
            @php $stageDeals = $dealsByStage->get($stage->value, collect()); @endphp
            <div class="w-72 shrink-0 rounded-lg border border-line bg-surface p-3" data-stage="{{ $stage->value }}">
                <div class="mb-3 flex items-center justify-between border-b border-line pb-2">
                    <h2 class="text-xs font-semibold tracking-[0.16em] text-white uppercase">{{ $stage->label() }}</h2>
                    <span class="tag text-xs">{{ $stageDeals->count() }}</span>
                </div>
                <div class="kanban-column min-h-[260px] space-y-3" data-stage="{{ $stage->value }}">
                    @foreach ($stageDeals as $deal)
                        <div draggable="true"
                             data-deal-id="{{ $deal->id }}"
                             data-stage-url="{{ route('admin.crm.deals.stage', $deal) }}"
                             class="kanban-card cursor-grab rounded border border-line bg-ink p-3 hover:border-accent">
                            <a href="{{ route('admin.crm.deals.show', $deal) }}" class="block text-sm font-medium text-white hover:text-accent">
                                {{ $deal->title }}
                            </a>
                            <p class="mt-1 text-xs text-muted">{{ $deal->company?->name ?? 'No company' }}</p>
                            <div class="mt-3 flex items-center justify-between text-xs">
                                <span class="text-white">{{ $deal->currency }} {{ number_format((float) $deal->value, 0) }}</span>
                                <span class="text-muted">{{ $deal->probability }}%</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    let draggedCard = null;
    const csrf = '{{ csrf_token() }}';

    document.querySelectorAll('.kanban-card').forEach(card => {
        card.addEventListener('dragstart', () => {
            draggedCard = card;
            card.classList.add('opacity-50');
        });
        card.addEventListener('dragend', () => {
            card.classList.remove('opacity-50');
            draggedCard = null;
        });
    });

    document.querySelectorAll('.kanban-column').forEach(col => {
        col.addEventListener('dragover', e => {
            e.preventDefault();
            col.classList.add('ring-1', 'ring-accent');
        });
        col.addEventListener('dragleave', () => {
            col.classList.remove('ring-1', 'ring-accent');
        });
        col.addEventListener('drop', async e => {
            e.preventDefault();
            col.classList.remove('ring-1', 'ring-accent');
            if (!draggedCard) return;

            const newStage = col.dataset.stage;
            const url = draggedCard.dataset.stageUrl;
            const prevCol = draggedCard.parentElement;
            if (!prevCol || prevCol === col) return;

            const updateBadge = column => {
                const badge = column.closest('[data-stage]')?.querySelector('.tag');
                if (badge) badge.textContent = String(column.querySelectorAll('.kanban-card').length);
            };

            col.appendChild(draggedCard);
            updateBadge(prevCol);
            updateBadge(col);

            try {
                const res = await fetch(url, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ stage: newStage }),
                });

                if (!res.ok) {
                    prevCol.appendChild(draggedCard);
                    updateBadge(prevCol);
                    updateBadge(col);
                }
            } catch (err) {
                prevCol.appendChild(draggedCard);
                updateBadge(prevCol);
                updateBadge(col);
                console.error(err);
            }
        });
    });
});
</script>
@endpush
