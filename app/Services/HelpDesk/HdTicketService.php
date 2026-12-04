<?php

namespace App\Services\HelpDesk;

use App\Enums\Crm\CrmPriority;
use App\Enums\Crm\CrmTicketStatus;
use App\Models\Crm\CrmNotification;
use App\Models\Crm\CrmTicket;
use App\Models\Crm\CrmTicketReply;
use App\Models\HelpDesk\HdSavedReply;
use App\Models\HelpDesk\HdSetting;
use App\Models\User;
use Illuminate\Support\Str;

class HdTicketService
{
    public function __construct(
        private readonly HdSlaService $sla,
        private readonly HdAssignmentService $assignment,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTicket(array $data, ?User $actor = null): CrmTicket
    {
        $data['feedback_token'] = $data['feedback_token'] ?? Str::random(40);
        if ($actor && empty($data['raised_by'])) {
            $data['raised_by'] = $actor->email;
        }

        $ticket = CrmTicket::query()->create($data);

        $this->sla->applyPolicy($ticket);
        $this->assignment->assignTicket($ticket);

        if ($ticket->assigned_to) {
            CrmNotification::query()->create([
                'user_id' => $ticket->assigned_to,
                'category' => 'ticket',
                'title' => "Assigned Ticket: {$ticket->ticket_number}",
                'body' => $ticket->subject,
                'action_url' => route('admin.helpdesk.tickets.show', $ticket),
            ]);
        }

        return $ticket->fresh();
    }

    /**
     * @param  list<array{name: string, path: string}>  $attachments
     */
    public function postReply(
        CrmTicket $ticket,
        User $author,
        string $body,
        bool $isInternal = false,
        array $attachments = [],
        bool $isAgent = true,
    ): CrmTicketReply {
        $reply = $ticket->replies()->create([
            'user_id' => $author->id,
            'body' => $body,
            'is_internal' => $isInternal,
            'reply_type' => $isInternal ? 'internal_note' : 'reply',
            'attachments' => $attachments !== [] ? $attachments : null,
        ]);

        if (! $isInternal) {
            if ($isAgent) {
                $this->sla->recordFirstAgentReply($ticket);

                if ($ticket->status === CrmTicketStatus::New) {
                    $this->changeStatus($ticket, CrmTicketStatus::InProgress);
                }
            } else {
                $ticket->forceFill(['last_customer_reply_at' => now()])->saveQuietly();

                if (in_array($ticket->status, [CrmTicketStatus::WaitingCustomer, CrmTicketStatus::Resolved], true)) {
                    $reopenStatus = CrmTicketStatus::tryFrom((string) HdSetting::getValue('ticket_reopen_status', 'open'))
                        ?? CrmTicketStatus::Open;
                    $this->changeStatus($ticket, $reopenStatus);
                }
            }
        }

        return $reply;
    }

    public function changeStatus(CrmTicket $ticket, CrmTicketStatus $newStatus, ?string $resolutionDetails = null): void
    {
        $oldStatus = $ticket->status instanceof CrmTicketStatus
            ? $ticket->status
            : CrmTicketStatus::from((string) $ticket->status);

        $updates = ['status' => $newStatus];
        if ($resolutionDetails !== null) {
            $updates['resolution_details'] = $resolutionDetails;
        }
        if (in_array($newStatus, [CrmTicketStatus::Resolved, CrmTicketStatus::Closed], true) && $ticket->resolved_at === null) {
            $updates['resolved_at'] = now();
        }

        $ticket->update($updates);
        $this->sla->handleStatusTransition($ticket, $oldStatus, $newStatus);
    }

    public function mergeTickets(CrmTicket $source, CrmTicket $target, User $actor): void
    {
        if ($source->id === $target->id) {
            return;
        }

        foreach ($source->replies as $reply) {
            $target->replies()->create([
                'user_id' => $reply->user_id,
                'body' => "[Merged from {$source->ticket_number}] {$reply->body}",
                'is_internal' => $reply->is_internal,
                'reply_type' => $reply->reply_type ?? 'reply',
                'attachments' => $reply->attachments,
            ]);
        }

        $target->replies()->create([
            'user_id' => $actor->id,
            'body' => "Merged ticket {$source->ticket_number} ({$source->subject}) into this ticket.",
            'is_internal' => true,
            'reply_type' => 'system',
        ]);

        $source->replies()->create([
            'user_id' => $actor->id,
            'body' => "This ticket was merged into {$target->ticket_number}.",
            'is_internal' => true,
            'reply_type' => 'system',
        ]);

        $source->forceFill([
            'is_merged' => true,
            'merged_with_id' => $target->id,
        ])->saveQuietly();

        $this->changeStatus($source, CrmTicketStatus::Closed, "Merged into {$target->ticket_number}");
    }

    public function splitTicket(CrmTicket $source, CrmTicketReply $reply, string $subject, User $actor): CrmTicket
    {
        $newTicket = $this->createTicket([
            'subject' => $subject,
            'description' => $reply->body,
            'company_id' => $source->company_id,
            'contact_id' => $source->contact_id,
            'project_id' => $source->project_id,
            'user_id' => $source->user_id,
            'raised_by' => $source->raised_by,
            'category' => $source->category,
            'ticket_type_id' => $source->ticket_type_id,
            'priority' => $source->priority ?? CrmPriority::Medium,
            'status' => CrmTicketStatus::Open,
            'team_id' => $source->team_id,
            'assigned_to' => $source->assigned_to,
            'ticket_split_from_id' => $source->id,
            'source' => $source->source ?? 'portal',
        ], $actor);

        $source->replies()->create([
            'user_id' => $actor->id,
            'body' => "Split message into new ticket {$newTicket->ticket_number} ({$newTicket->subject}).",
            'is_internal' => true,
            'reply_type' => 'system',
        ]);

        return $newTicket;
    }

    public function renderSavedReply(HdSavedReply $savedReply, CrmTicket $ticket, User $agent): string
    {
        $customerName = $ticket->contact?->full_name ?? $ticket->user?->name ?? 'Customer';
        $replacements = [
            '{{ticket.number}}' => $ticket->ticket_number,
            '{{ticket.subject}}' => $ticket->subject,
            '{{ticket.status}}' => $ticket->status->label(),
            '{{ticket.priority}}' => $ticket->priority->label(),
            '{{customer.name}}' => $customerName,
            '{{agent.name}}' => $agent->name,
        ];

        return strtr($savedReply->message, $replacements);
    }

    public function applySavedReplyActions(HdSavedReply $savedReply, CrmTicket $ticket, User $agent): void
    {
        foreach ($savedReply->actions ?? [] as $action) {
            $type = $action['action_type'] ?? '';
            $value = $action['value'] ?? null;

            match ($type) {
                'set_status' => ($status = CrmTicketStatus::tryFrom((string) $value)) ? $this->changeStatus($ticket, $status) : null,
                'set_priority' => ($priority = CrmPriority::tryFrom((string) $value)) ? $ticket->update(['priority' => $priority]) : null,
                'set_team' => $ticket->update(['team_id' => $value ? (int) $value : null]),
                'assign_to_me' => $ticket->update(['assigned_to' => $agent->id]),
                'assign_agent' => $ticket->update(['assigned_to' => $value ? (int) $value : null]),
                'add_tag' => $value ? $ticket->update(['tags' => array_values(array_unique(array_merge($ticket->tags ?? [], [(string) $value])))]) : null,
                'remove_tag' => $value ? $ticket->update(['tags' => array_values(array_diff($ticket->tags ?? [], [(string) $value]))]) : null,
                default => null,
            };
        }
    }

    public function submitFeedback(CrmTicket $ticket, int $rating, ?string $option = null, ?string $comment = null): void
    {
        $ticket->forceFill([
            'feedback_rating' => max(1, min(5, $rating)),
            'feedback_option' => $option,
            'feedback_comment' => $comment,
        ])->saveQuietly();
    }

    public function autoCloseStaleTickets(): int
    {
        if (! (bool) HdSetting::getValue('auto_close_tickets', true)) {
            return 0;
        }

        $days = max(1, (int) HdSetting::getValue('auto_close_after_days', 7));
        $cutoff = now()->subDays($days);

        $tickets = CrmTicket::query()
            ->whereIn('status', [CrmTicketStatus::Resolved->value, CrmTicketStatus::WaitingCustomer->value])
            ->where('updated_at', '<=', $cutoff)
            ->get();

        $count = 0;
        foreach ($tickets as $ticket) {
            $this->changeStatus($ticket, CrmTicketStatus::Closed, "Auto-closed after {$days} days of inactivity.");
            $count++;
        }

        return $count;
    }
}
