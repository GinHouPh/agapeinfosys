@extends('layouts.app')

@section('title', "Ticket Feedback — {$ticket->ticket_number}")

@section('content')
    <section class="pt-40 pb-10">
        <div class="shell max-w-2xl">
            <span class="eyebrow">Support Feedback</span>
            <h1 class="!text-3xl">{{ $ticket->ticket_number }} — {{ $ticket->subject }}</h1>
        </div>
    </section>

    <div class="shell max-w-2xl pb-24">
        @if (session('status'))
            <p class="form-status mb-6">{{ session('status') }}</p>
        @endif

        <form method="POST" action="{{ route('help.feedback.submit', $ticket->feedback_token) }}" class="admin-card space-y-4">
            @csrf
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">How would you rate our support? (1–5) *</label>
                <select name="rating" required class="input">
                    <option value="5" @selected($ticket->feedback_rating === 5)>5 — Excellent</option>
                    <option value="4" @selected($ticket->feedback_rating === 4)>4 — Good</option>
                    <option value="3" @selected($ticket->feedback_rating === 3)>3 — Okay</option>
                    <option value="2" @selected($ticket->feedback_rating === 2)>2 — Needs Improvement</option>
                    <option value="1" @selected($ticket->feedback_rating === 1)>1 — Poor</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Highlight</label>
                <select name="option" class="input">
                    <option value="">Optional…</option>
                    <option value="Fast response">Fast response</option>
                    <option value="Issue resolved clearly">Issue resolved clearly</option>
                    <option value="Helpful engineer">Helpful engineer</option>
                    <option value="Slow turnaround">Slow turnaround</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs text-muted uppercase">Additional Comments</label>
                <textarea name="comment" rows="4" class="input">{{ $ticket->feedback_comment }}</textarea>
            </div>
            <button type="submit" class="btn">Submit Feedback<span class="btn__strip"></span></button>
        </form>
    </div>
@endsection
