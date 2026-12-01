<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use Illuminate\Contracts\View\View;

class NotificationLogController extends Controller
{
    public function index(): View
    {
        $logs = NotificationLog::query()
            ->with('document:id,type')
            ->where('client_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('client.notifications.index', compact('logs'));
    }
}
