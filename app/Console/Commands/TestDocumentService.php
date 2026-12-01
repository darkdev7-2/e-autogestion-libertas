<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\DocumentService;
use App\Models\Vehicle;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TestDocumentService extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test-documents';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Document Service Logic';

    /**
     * Execute the console command.
     */
    public function handle(DocumentService $service)
    {
        $this->info("Starting DocumentService Test...");

        // Ensure we have a vehicle
        $vehicle = Vehicle::first();
        if (!$vehicle) {
            $this->error("No vehicles found. Seed database first.");
            return 1;
        }

        $this->info("Using Vehicle: {$vehicle->immatriculation}");

        // Create Fake File
        Storage::fake('public');
        $file = UploadedFile::fake()->create('assurance.pdf', 100);

        // Test Create
        $data = [
            'vehicle_id' => $vehicle->id,
            'type' => 'assurance',
            'expiry_date' => now()->addDays(30)->format('Y-m-d'),
            'title' => 'Test Assurance'
        ];

        $this->info("Creating Document...");
        $document = $service->createDocument($data, $file, 1);

        if ($document) {
            $this->info("Document created ID: {$document->id}");
            $this->info("File path: {$document->file_path}");

            // Verify Reminders
            $reminders = $document->reminders;
            $this->info("Reminders generated: " . $reminders->count());

            if ($reminders->count() > 0) {
                foreach ($reminders as $r) {
                    $this->info("- Reminder Type: {$r->type} Due: {$r->due_date}");
                }
            } else {
                $this->warn("No reminders generated. Check scheduleReminders logic.");
            }

        } else {
            $this->error("Failed to create document.");
            return 1;
        }

        // Test Update (extend expiry)
        $this->info("Updating Document (extending expiry)...");
        $newData = $data;
        $newData['expiry_date'] = now()->addDays(60)->format('Y-m-d');

        $service->updateDocument($document, $newData);
        $document->refresh();

        $this->info("New Expiry: {$document->expiry_date->format('Y-m-d')}");

        // Check if reminders regenerated
        $newReminders = $document->reminders;
        $this->info("Reminders after update: " . $newReminders->count());

        // Test Archive
        $this->info("Archiving Document...");
        $service->archiveDocument($document);
        $document->refresh();

        if ($document->status === 'archived') {
            $this->info("Document archived successfully.");
        } else {
            $this->error("Archive failed. Status: {$document->status}");
        }

        // Cleanup
        $this->info("Deleting Document...");
        $service->deleteDocument($document);
        $this->info("Test Complete.");
    }
}
