<div id="crm-cmd-modal" class="fixed inset-0 z-50 hidden items-start justify-center bg-black/70 p-4 pt-20 backdrop-blur-sm" role="dialog" aria-modal="true" aria-label="CRM Command Palette">
    <div class="w-full max-w-xl rounded-lg border border-line bg-surface shadow-2xl">
        <div class="flex items-center gap-3 border-b border-line px-4 py-3">
            <input type="search" id="crm-cmd-input" placeholder="Search leads, deals, contacts, companies, tickets, invoices…" class="w-full bg-transparent text-sm text-white placeholder:text-muted focus:outline-none">
            <button type="button" id="crm-cmd-close" class="tag text-xs">ESC</button>
        </div>
        <div id="crm-cmd-results" class="max-h-96 overflow-y-auto p-3 text-sm">
            <p class="px-2 py-4 text-center text-muted">Type at least 2 characters to search CRM records…</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('crm-cmd-modal');
    const input = document.getElementById('crm-cmd-input');
    const results = document.getElementById('crm-cmd-results');
    const trigger = document.getElementById('crm-cmd-trigger');
    const closeBtn = document.getElementById('crm-cmd-close');
    if (!modal || !input || !results) return;

    const searchUrl = @json(route('admin.crm.search'));
    let timer = null;

    const openModal = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        input.focus();
        runSearch(input.value);
    };

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    const renderList = (items, heading) => {
        if (!items || items.length === 0) return '';
        return `<p class="px-2 pt-2 pb-1 text-[11px] tracking-[0.18em] text-muted uppercase">${heading}</p>` +
            items.map(item => `
                <a href="${item.url}" class="flex items-center justify-between rounded px-3 py-2 hover:bg-ink">
                    <div>
                        <span class="block text-white">${item.title}</span>
                        <span class="block text-xs text-muted">${item.subtitle || ''}</span>
                    </div>
                    <span class="tag text-[10px]">${item.type}</span>
                </a>
            `).join('');
    };

    const runSearch = async (query) => {
        try {
            const res = await fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            const html = renderList(data.matches, 'Matches') + renderList(data.upcoming, 'Upcoming Tasks');
            results.innerHTML = html || '<p class="px-2 py-6 text-center text-muted">No matching CRM records.</p>';
        } catch (e) {
            results.innerHTML = '<p class="px-2 py-6 text-center text-muted">Search unavailable.</p>';
        }
    };

    trigger?.addEventListener('click', openModal);
    closeBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });

    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            modal.classList.contains('hidden') ? openModal() : closeModal();
        } else if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => runSearch(input.value), 180);
    });
});
</script>
