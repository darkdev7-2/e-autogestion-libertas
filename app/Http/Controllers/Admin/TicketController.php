<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketMessageRequest;
use App\Http\Requests\UpdateTicketStatusRequest;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Services\TicketAttachmentService;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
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
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Ticket::class);

        $query = Ticket::with('user')->latest();

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $tickets = $query->orderByDesc('id')->paginate(config('libertas.admin_list_per_page'));

        return view('admin.tickets.index', compact('tickets'));
    }

    /**
     * Display the specified resource.
     */
    public function show(Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->loadMissing([
            'messages' => fn ($messages) => $messages->with('user')->oldest()->orderBy('id'),
            'user',
        ]);

        return view('admin.tickets.show', compact('ticket'));
    }

    public function reply(StoreTicketMessageRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('reply', $ticket);

        try {
            $message = $this->ticketService->replyToTicket(
                $ticket,
                $request->user(),
                $request->validated()['message'],
                $request->file('attachment'),
            );
        } catch (\LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->to(route('admin.tickets.show', $ticket).'#message-'.$message->id)
            ->with('success', __('Réponse envoyée.'));
    }

    public function updateStatus(UpdateTicketStatusRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('update', $ticket);

        $this->ticketService->updateStatus($ticket, $request->validated()['status']);

        return back()->with('success', __('Statut du ticket mis à jour.'));
    }

    public function downloadAttachment(TicketMessage $message): Response
    {
        $this->authorize('view', $message->ticket);

        return $this->ticketAttachmentService->downloadResponse($message);
    }

    // Unused methods
    public function create(): void
    {
    }
    public function store(Request $request): void
    {
    }
    public function edit(string $id): void
    {
    }
    public function update(Request $request, string $id): void
    {
    }
    public function destroy(string $id): void
    {
    }
}
