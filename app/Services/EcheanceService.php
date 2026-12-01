<?php

namespace App\Services;

use App\Models\Document;
use Carbon\Carbon;

class EcheanceService
{
    /**
     * Calculate days remaining for a document.
     *
     * @param Document $document
     * @return int
     */
    public function calculateDaysRemaining(Document $document): int
    {
        if (!$document->expiry_date) {
            return 0; // Or null?
        }
        return now()->diffInDays($document->expiry_date, false);
    }

    /**
     * Get documents expiring within X days.
     *
     * @param int $days
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getExpiringDocuments(int $days = 7)
    {
        return Document::query()
            ->expiringSoon($days)
            ->get();
    }

    /**
     * Check all deadlines and return report/stats.
     *
     * @return array
     */
    public function checkDeadlines(): array
    {
        $expiredCount = Document::query()
            ->expired()
            ->count();

        $expiringSoonCount = Document::query()
            ->expiringSoon(7)
            ->count();

        return [
            'expired' => $expiredCount,
            'expiring_soon' => $expiringSoonCount,
        ];
    }
}
