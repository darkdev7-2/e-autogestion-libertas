<?php

namespace App\Services;

class PublicService
{
    public function isSpamContactSubmission(?string $websiteUrl): bool
    {
        return filled($websiteUrl);
    }

    /**
     * @param  array{name: string, email: string, message: string}  $data
     */
    public function handleContactSubmission(array $data): void
    {
        // Réserver ce point pour un branchement mail/CRM ultérieur.
    }
}
