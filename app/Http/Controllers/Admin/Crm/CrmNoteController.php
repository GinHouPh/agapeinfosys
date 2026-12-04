<?php

namespace App\Http\Controllers\Admin\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmCompany;
use App\Models\Crm\CrmContact;
use App\Models\Crm\CrmDeal;
use App\Models\Crm\CrmLead;
use App\Models\Crm\CrmNote;
use App\Models\Crm\CrmProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CrmNoteController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject_kind' => ['required', 'in:lead,contact,company,deal,project'],
            'subject_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $subjectType = match ($validated['subject_kind']) {
            'lead' => CrmLead::class,
            'contact' => CrmContact::class,
            'company' => CrmCompany::class,
            'deal' => CrmDeal::class,
            'project' => CrmProject::class,
        };

        $pinned = $request->boolean('is_pinned');

        CrmNote::query()->create([
            'subject_type' => $subjectType,
            'subject_id' => $validated['subject_id'],
            'title' => $validated['title'],
            'content' => $validated['content'] ?? null,
            'is_pinned' => $pinned,
            'pinned_by' => $pinned ? auth()->id() : null,
            'pinned_at' => $pinned ? now() : null,
            'created_by' => auth()->id(),
        ]);

        return back()->with('status', 'Note added.');
    }

    public function togglePin(CrmNote $note): RedirectResponse
    {
        $next = ! $note->is_pinned;

        $note->update([
            'is_pinned' => $next,
            'pinned_by' => $next ? auth()->id() : null,
            'pinned_at' => $next ? now() : null,
        ]);

        return back()->with('status', $next ? 'Note pinned.' : 'Note unpinned.');
    }

    public function destroy(CrmNote $note): RedirectResponse
    {
        $note->delete();

        return back()->with('status', 'Note deleted.');
    }
}
