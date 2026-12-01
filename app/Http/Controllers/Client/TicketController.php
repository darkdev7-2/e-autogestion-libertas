<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketMessageRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\TicketAttachmentService;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketAttachmentService $ticketAttachmentService,
        private readonly TicketService $ticketService,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Ticket::class);

        $tickets = Auth::user()->tickets()->latest()->paginate(10);

        return view('client.tickets.index', compact('tickets'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        return view('client.tickets.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $this->authorize('create', Ticket::class);
        $validated = $request->validated();

        $ticket = $this->ticketService->createTicket(
            $request->user(),
            $validated['subject'],
            $validated['priority'],
            $validated['message'],
            $request->file('attachment'),
        );

        return redirect()->route('tickets.show', $ticket)
            ->with('success', __('Votre demande a été créée avec succès.'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->loadMissing(['messages.user', 'user']);

        return view('client.tickets.show', compact('ticket'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        // Not used
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(\Illuminate\Http\Request $request, string $id)
    {
        // Not used (reply uses a separate route or store method if customized)
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // Not implemented for client
    }

    public function reply(StoreTicketMessageRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('reply', $ticket);

        try {
            $this->ticketService->replyToTicket(
                $ticket,
                $request->user(),
                $request->validated()['message'],
                $request->file('attachment'),
            );
        } catch (\LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __('Message envoyé.'));
    }

    public function downloadAttachment(TicketMessage $message): Response
    {
        $this->authorize('view', $message->ticket);

        return $this->ticketAttachmentService->downloadResponse($message);
    }
}
