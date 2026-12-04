<?php

namespace App\Http\Controllers\Admin\HelpDesk;

use App\Enums\HelpDesk\HdSavedReplyScope;
use App\Http\Controllers\Controller;
use App\Models\HelpDesk\HdSavedReply;
use App\Models\HelpDesk\HdTeam;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HelpDeskSavedReplyController extends Controller
{
    public function index(): View
    {
        return view('admin.helpdesk.saved-replies.index', [
            'savedReplies' => HdSavedReply::query()->with(['team', 'user'])->latest('id')->get(),
            'teams' => HdTeam::query()->orderBy('name')->get(),
            'scopes' => HdSavedReplyScope::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string'],
            'scope' => ['required', Rule::enum(HdSavedReplyScope::class)],
            'team_id' => ['nullable', 'exists:hd_teams,id'],
            'action_status' => ['nullable', 'string'],
            'action_priority' => ['nullable', 'string'],
            'action_assign_to_me' => ['nullable', 'boolean'],
        ]);

        $actions = [];
        if (! empty($validated['action_status'])) {
            $actions[] = ['action_type' => 'set_status', 'value' => $validated['action_status']];
        }
        if (! empty($validated['action_priority'])) {
            $actions[] = ['action_type' => 'set_priority', 'value' => $validated['action_priority']];
        }
        if ($request->boolean('action_assign_to_me')) {
            $actions[] = ['action_type' => 'assign_to_me', 'value' => null];
        }

        HdSavedReply::query()->create([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'scope' => $validated['scope'],
            'team_id' => $validated['scope'] === HdSavedReplyScope::Team->value ? ($validated['team_id'] ?? null) : null,
            'user_id' => $validated['scope'] === HdSavedReplyScope::Personal->value ? auth()->id() : null,
            'actions' => $actions !== [] ? $actions : null,
            'is_active' => true,
        ]);

        return back()->with('status', 'Saved reply created.');
    }

    public function destroy(HdSavedReply $savedReply): RedirectResponse
    {
        $savedReply->delete();

        return back()->with('status', 'Saved reply deleted.');
    }
}
