<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Facades\Validator;

class TicketController extends BaseController
{
    /**
     * List tickets.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Ticket::query();

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        $tickets = $query->with('user:id,name', 'messages')->latest()->paginate(20);

        return $this->sendResponse($tickets, 'Tickets retrieved successfully.');
    }

    /**
     * Create a ticket.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|max:255',
            'priority' => 'required|in:low,medium,high',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors()->toArray(), 422);
        }

        $ticket = Ticket::create([
            'user_id' => $request->user()->id,
            'subject' => $request->subject,
            'status' => 'open',
            'priority' => $request->priority,
        ]);

        // Create first message
        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $request->message,
        ]);

        return $this->sendResponse($ticket->load('messages'), 'Ticket created successfully.');
    }

    /**
     * Add message to ticket.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function message(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->sendError('Validation Error.', $validator->errors()->toArray(), 422);
        }

        $ticket = Ticket::find($id);

        if (!$ticket) {
            return $this->sendError('Ticket not found.');
        }

        // Auth check
        if ($request->user()->role !== 'admin' && $ticket->user_id !== $request->user()->id) {
            return $this->sendError('Unauthorized.', [], 403);
        }

        $message = TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $request->message,
        ]);

        return $this->sendResponse($message, 'Message added successfully.');
    }
}
