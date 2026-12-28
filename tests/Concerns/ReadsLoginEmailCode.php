<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Notifications\EmailLoginCode;
use Illuminate\Support\Facades\Notification;

trait ReadsLoginEmailCode
{
    private function sentLoginEmailCode(User $client): string
    {
        $notification = Notification::sent($client, EmailLoginCode::class)->last();
        $this->assertInstanceOf(EmailLoginCode::class, $notification);
        $mail = $notification->toMail($client);
        $this->assertSame(1, preg_match('/\b([0-9]{6})\b/', implode(' ', $mail->introLines), $match));

        return $match[1];
    }
}
