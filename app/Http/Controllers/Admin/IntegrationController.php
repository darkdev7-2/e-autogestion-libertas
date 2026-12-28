<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Gateways\FedaPayConfiguration;
use App\Services\Gateways\FedaPayGateway;
use App\Services\Notification\MessagingConfiguration;
use App\Services\NotificationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class IntegrationController extends Controller
{
    public function __construct(
        private readonly FedaPayConfiguration $fedapay,
        private readonly MessagingConfiguration $messaging,
    ) {}

    /**
     * Display the integration settings page.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('section');
        $activeTab = in_array($tab, ['notifications', 'storage'], true) ? $tab : 'payments';

        return view('admin.integrations.index', [
            'activeTab' => $activeTab,
            'fedapay' => $activeTab === 'payments' ? $this->fedapay->overview() : [],
            'messaging' => $activeTab === 'notifications' ? $this->messaging->overview() : [],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $values = $request->validate([
            'whatsapp_token' => ['nullable', 'string', 'max:4096'],
            'whatsapp_phone_id' => ['nullable', 'digits_between:1,32'],
            'twilio_sid' => ['nullable', 'string', 'regex:/^AC[0-9a-fA-F]{32}$/D'],
            'twilio_token' => ['nullable', 'string', 'max:512'],
            'twilio_from' => ['nullable', 'string', 'max:64'],
        ], [], [
            'whatsapp_phone_id' => __('admin_integrations.whatsapp_phone_id'),
            'twilio_sid' => __('admin_integrations.twilio_sid'),
        ]);

        $this->messaging->save($values);

        return redirect()->route('admin.integrations.index', ['section' => 'notifications'])
            ->with('success', __('admin_integrations.messaging_saved'));
    }

    public function test(Request $request, NotificationService $notifications): RedirectResponse
    {
        $target = $request->input('target');
        if (is_string($target)) {
            $request->merge(['target' => preg_replace('/[\\s().-]+/', '', $target)]);
        }

        $validated = $request->validate([
            'channel' => ['required', 'in:sms,whatsapp'],
            'target' => ['required', 'string', 'regex:/^\\+[1-9][0-9]{6,14}$/D'],
        ], ['target.regex' => __('admin_integrations.phone_error')], [
            'target' => __('admin_integrations.recipient'),
        ]);

        $channel = $validated['channel'];
        $profile = $channel === 'sms' ? $this->messaging->sms() : $this->messaging->whatsapp();
        $redirect = redirect()->to(route('admin.integrations.index', ['section' => 'notifications']).'#'.$channel)
            ->with('tested_channel', $channel);
        if (! MessagingConfiguration::ready($profile)) {
            return $redirect->with('error', __('admin_integrations.complete_before_test'));
        }

        $message = __('admin_integrations.test_message');
        try {
            $result = $channel === 'sms'
                ? $notifications->deliverManualSms($validated['target'], $message)
                : $notifications->deliverMetaWhatsapp($validated['target'], $message);
        } catch (ConnectionException) {
            return $redirect->with('error', __('admin_integrations.test_connection_error'));
        } catch (RuntimeException) {
            return $redirect->with('error', __('admin_integrations.test_rejected_'.$channel));
        }

        if (! filled($result['provider_message_id'] ?? null)) {
            return $redirect->with('error', __('admin_integrations.test_no_reference'));
        }

        return $redirect->with('success', __('admin_integrations.test_accepted'));
    }

    public function updateFedapay(Request $request): RedirectResponse
    {
        $environment = $request->input('fedapay_mode') === 'live' ? 'live' : 'sandbox';
        $validated = $request->validate([
            'fedapay_mode' => ['required', Rule::in(FedaPayConfiguration::ENVIRONMENTS)],
            'fedapay_enabled' => ['required', 'boolean'],
            'fedapay_public_key' => ['nullable', 'string', 'max:512', 'starts_with:pk_'.$environment],
            'fedapay_secret_key' => ['nullable', 'string', 'max:512', 'starts_with:sk_'.$environment],
            'fedapay_webhook_secret' => ['nullable', 'string', 'max:512', 'starts_with:wh_'.$environment],
        ], ['starts_with' => __('La clé ne correspond pas au type ou à l’environnement sélectionné.')]);

        $this->fedapay->update($validated['fedapay_mode'], $request->boolean('fedapay_enabled'), [
            'public_key' => $validated['fedapay_public_key'] ?? null,
            'secret_key' => $validated['fedapay_secret_key'] ?? null,
            'webhook_secret' => $validated['fedapay_webhook_secret'] ?? null,
        ]);

        return redirect()->route('admin.integrations.index')->with('success', __('La configuration FedaPay a été enregistrée.'));
    }

    public function testFedapay(FedaPayGateway $gateway): RedirectResponse
    {
        $environment = $this->fedapay->active()['environment'];

        try {
            $gateway->testConnection($environment);
        } catch (ConnectionException|RuntimeException) {
            return redirect()->route('admin.integrations.index')
                ->with('error', __('FedaPay n’a pas accepté la connexion. Vérifiez la clé secrète et l’environnement.'));
        }

        return redirect()->route('admin.integrations.index')
            ->with('success', __('Connexion FedaPay réussie en mode :mode. Aucune transaction n’a été créée.', ['mode' => $environment]));
    }
}
