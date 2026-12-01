<?php

namespace App\Services;

use App\Models\TicketMessage;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

class TicketAttachmentService
{
    public function __construct(private readonly ProtectedStorageService $protectedStorageService) {}

    public function store(UploadedFile $file, int $ticketId): string
    {
        return $this->protectedStorageService->store($file, "tickets/{$ticketId}");
    }

    public function downloadResponse(TicketMessage $message): Response
    {
        abort_if(!$message->attachment_path, 404, 'Pièce jointe introuvable.');

        return $this->protectedStorageService->downloadResponse($message->attachment_path);
    }
}
