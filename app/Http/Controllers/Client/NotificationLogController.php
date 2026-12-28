<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Services\DocumentRenewalService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class NotificationLogController extends Controller
{
    public function index(Request $request, DocumentRenewalService $renewals): View
    {
        $client = $request->user();
        $channels = [
            'email' => ['label' => __('Email'), 'icon' => 'envelope'],
            'sms' => ['label' => __('SMS'), 'icon' => 'phone'],
            'whatsapp' => ['label' => __('WhatsApp'), 'icon' => 'whatsapp'],
        ];
        $channel = $request->query('channel');
        $channel = is_string($channel) && isset($channels[$channel]) ? $channel : null;

        $logs = NotificationLog::query()
            ->with(['document' => fn ($query) => $query->select('id', 'type')->where('user_id', $client->id)])
            ->where('client_id', $client->id)
            ->when($channel !== null, fn ($query) => $query->where('canal', $channel))
            ->latest()
            ->orderByDesc('id')
            ->paginate(8);

        if ($channel !== null) {
            $logs->appends(['channel' => $channel]);
        }

        return view('client.notifications.index', [
            'logs' => $logs,
            'channels' => $channels,
            'channel' => $channel,
            'expiredDocuments' => $renewals->expiredDocumentsFor($client)->keyBy('document.id'),
        ]);
    }
}
