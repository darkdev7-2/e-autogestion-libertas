<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Document;
use App\Models\Transaction;

class GenerateDailyReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reports:daily';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Génère les statistiques journalières';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = now()->startOfDay();

        $newClients = User::role('client')->where('created_at', '>=', $today)->count();
        $newVehicles = Vehicle::where('created_at', '>=', $today)->count();
        $newDocuments = Document::where('created_at', '>=', $today)->count();
        $dailyRevenue = Transaction::where('status', 'approved')->where('created_at', '>=', $today)->sum('amount');

        // Logic to store or send the daily report...
        // e.g. Mail::to(config('admin.email'))->send(new DailyReportMail(...))

        $this->info("Rapport généré avec succès !");
        $this->line("- Nouveaux clients : {$newClients}");
        $this->line("- Nouveaux véhicules : {$newVehicles}");
        $this->line("- Nouveaux documents : {$newDocuments}");
        $this->line("- Revenus : {$dailyRevenue} CFA");
    }
}
