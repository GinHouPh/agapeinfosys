<?php

namespace App\Http\Controllers\HelpDesk;

use App\Http\Controllers\Controller;
use App\Models\Crm\CrmTicket;
use App\Services\HelpDesk\HdTicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicFeedbackController extends Controller
{
    public function __construct(private readonly HdTicketService $tickets) {}

    public function show(string $token): View
    {
        $ticket = CrmTicket::query()->where('feedback_token', $token)->firstOrFail();

        return view('help.feedback', [
            'ticket' => $ticket,
        ]);
    }

    public function submit(Request $request, string $token): RedirectResponse
    {
        $ticket = CrmTicket::query()->where('feedback_token', $token)->firstOrFail();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'option' => ['nullable', 'string', 'max:60'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->tickets->submitFeedback(
            $ticket,
            (int) $validated['rating'],
            $validated['option'] ?? null,
            $validated['comment'] ?? null,
        );

        return back()->with('status', 'Thank you! Your support feedback has been recorded.');
    }
}
