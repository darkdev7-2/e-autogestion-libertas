<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public function __construct(
        private readonly TicketAttachmentService $ticketAttachmentService,
        private readonly SubscriptionService $subscriptionService,
    ) {}

    public function createTicket(
        User $user,
        string $subject,
        string $priority,
        string $message,
        ?UploadedFile $attachment = null,
    ): Ticket {
        return DB::transaction(function () use ($user, $subject, $priority, $message, $attachment) {
            $effectivePriority = $this->subscriptionService->hasActiveSupportPriority($user)
                ? 'high'
                : $priority;

            $ticket = Ticket::create([
                'user_id' => $user->id,
                'subject' => $subject,
                'priority' => $effectivePriority,
                'status' => 'open',
            ]);

            $attachmentPath = $attachment
                ? $this->ticketAttachmentService->store($attachment, $ticket->id)
                : null;

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'message' => $message,
                'attachment_path' => $attachmentPath,
            ]);

            return $ticket->fresh(['messages.user', 'user']);
        });
    }

    public function replyToTicket(
        Ticket $ticket,
        User $user,
        string $message,
        ?UploadedFile $attachment = null,
    ): TicketMessage {
        if ($ticket->status === 'closed') {
            throw new \LogicException('Ce ticket est fermé.');
        }

        return DB::transaction(function () use ($ticket, $user, $message, $attachment) {
            $attachmentPath = $attachment
                ? $this->ticketAttachmentService->store($attachment, $ticket->id)
                : null;

            return TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'message' => $message,
                'attachment_path' => $attachmentPath,
            ]);
        });
    }

    public function updateStatus(Ticket $ticket, string $status): Ticket
    {
        $ticket->update([
            'status' => $status,
        ]);

        return $ticket->fresh();
    }
}
