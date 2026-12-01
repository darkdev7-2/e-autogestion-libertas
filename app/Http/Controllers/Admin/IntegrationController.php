<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Setting;

class IntegrationController extends Controller
{
    /**
     * Display the integration settings page.
     */
    public function index()
    {
        // Fetch specific settings to pass to view
        $settings = [
            'fedapay_public' => Setting::get('payment.fedapay.public_key'),
            'fedapay_secret' => Setting::get('payment.fedapay.secret_key'),
            'fedapay_webhook_secret' => Setting::get('payment.fedapay.webhook_secret'),
            'fedapay_mode' => $this->normalizeFedapayEnvironment(Setting::get('payment.fedapay.mode', 'sandbox')),
            'fedapay_enabled' => Setting::get('payment.fedapay.enabled', '0'),

            'whatsapp_token' => Setting::get('notification.whatsapp.token'),
            'whatsapp_phone_id' => Setting::get('notification.whatsapp.phone_id'),

            'twilio_sid' => Setting::get('notification.sms.twilio_sid'),
            'twilio_token' => Setting::get('notification.sms.twilio_token'),
            'twilio_from' => Setting::get('notification.sms.twilio_from'),
        ];

        return view('admin.integrations.index', compact('settings'));
    }

    /**
     * Update the integration settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'fedapay_public_key' => 'nullable|string',
            'fedapay_secret_key' => 'nullable|string',
            'fedapay_webhook_secret' => 'nullable|string',
            'fedapay_mode' => 'in:sandbox,live',
            'whatsapp_token' => 'nullable|string',
            'whatsapp_phone_id' => 'nullable|string',
            'twilio_sid' => 'nullable|string',
            'twilio_token' => 'nullable|string',
            'twilio_from' => 'nullable|string',
        ]);

        // Payment: FedaPay
        Setting::set('payment.fedapay.enabled', $request->has('fedapay_enabled') ? '1' : '0', 'payment');
        if ($request->has('fedapay_public_key')) {
            Setting::set('payment.fedapay.public_key', $validated['fedapay_public_key'] ?? null, 'payment');
            Setting::set('payment.fedapay.secret_key', $validated['fedapay_secret_key'] ?? null, 'payment');
            Setting::set('payment.fedapay.webhook_secret', $validated['fedapay_webhook_secret'] ?? null, 'payment');
            Setting::set('payment.fedapay.mode', $validated['fedapay_mode'] ?? 'sandbox', 'payment');
        }

        // Notification: WhatsApp
        if ($request->has('whatsapp_token')) {
            Setting::set('notification.whatsapp.token', $request->whatsapp_token, 'notification');
            Setting::set('notification.whatsapp.phone_id', $request->whatsapp_phone_id, 'notification');
        }

        // Notification: SMS (Twilio)
        if ($request->has('twilio_sid')) {
            Setting::set('notification.sms.twilio_sid', $request->twilio_sid, 'notification');
            Setting::set('notification.sms.twilio_token', $request->twilio_token, 'notification');
            Setting::set('notification.sms.twilio_from', $request->twilio_from, 'notification');
        }

        return back()->with('success', __('Les paramètres d\'intégration ont été mis à jour avec succès.'));
    }

    /**
     * Test the integration settings.
     */
    public function test(Request $request)
    {
        $channel = $request->input('channel'); // sms, whatsapp
        $target = $request->input('target'); // phone number

        try {
            if ($channel === 'sms') {
                \App\Jobs\SendSmsJob::dispatch($target, __('Ceci est un test d\'intégration SMS (Queue) depuis Autosûr Admin.'));
                return back()->with('success', __('SMS de test mis en file d\'attente vers :target', ['target' => $target]));
            }

            if ($channel === 'whatsapp') {
                \App\Jobs\SendWhatsAppJob::dispatch($target, __('Ceci est un test d\'intégration WhatsApp (Queue) depuis Autosûr Admin.'));
                return back()->with('success', __('WhatsApp de test mis en file d\'attente vers :target', ['target' => $target]));
            }

            return back()->with('error', __('Canal non supporté pour le test.'));

        } catch (\Exception $e) {
            return back()->with('error', __('Erreur lors du test : :message', ['message' => $e->getMessage()]));
        }
    }

    private function normalizeFedapayEnvironment(mixed $value): string
    {
        return (string) $value === 'live' ? 'live' : 'sandbox';
    }
}
