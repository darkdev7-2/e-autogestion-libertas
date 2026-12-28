<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

class ClientNavigation
{
    /**
     * @return array<string, mixed>
     */
    public function build(User $user, ?string $currentRouteName = null): array
    {
        $currentRouteName ??= request()->route()?->getName();
        $isPartner = $user->isPartnerUser();
        $homeRoute  = $isPartner ? 'partner.dashboard' : 'client.dashboard';

        return [
            'user'     => $this->userMeta($user),
            'sections' => array_values(array_filter([
                $this->section(null, [
                    $this->item($homeRoute, $isPartner ? 'partner.dashboard' : 'client.dashboard', __('Tableau de bord'), 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', true, $currentRouteName),
                ]),
                $isPartner
                    ? $this->section(__('Dossiers Assignés'), [
                        $this->item('partner.requests.index', 'partner.requests.*', __('partner_requests.title'), 'M11.25 4.5L7.5 8.25m0 0L3.75 4.5m3.75 3.75v11.25m4.5-11.25l3.75 3.75m0 0l3.75-3.75m-3.75 3.75v11.25', true, $currentRouteName),
                        $this->item('partner.documents.index', 'partner.documents.*', __('Documents & Échéances'), 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', true, $currentRouteName),
                        $this->item('partner.payments.index', 'partner.payments.*', __('Paiements'), 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', true, $currentRouteName),
                    ])
                    : $this->section(__('À traiter'), [
                        $this->item('documents.index', 'documents.*', __('Mes Documents'), 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', true, $currentRouteName),
                        $this->item('client.reminders.index', 'client.reminders.*', __('Mes rappels'), 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', true, $currentRouteName),
                        $this->item('client.payments.index', 'client.payments.*', __('Mes Paiements'), 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', true, $currentRouteName),
                    ]),
                $isPartner
                    ? null
                    : $this->section(__('Prestations'), [
                        $this->item('client.requests.index', 'client.requests.*', __('Mes prestations'), 'M11.25 4.5L7.5 8.25m0 0L3.75 4.5m3.75 3.75v11.25m4.5-11.25l3.75 3.75m0 0l3.75-3.75m-3.75 3.75v11.25', true, $currentRouteName),
                    ]),
                $this->section($isPartner ? __('Suivi parc') : __('Mes véhicules'), [
                    $this->item($isPartner ? 'partner.vehicles.index' : 'vehicles.index', $isPartner ? 'partner.vehicles.*' : 'vehicles.*', __('Mes Véhicules'), 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4', true, $currentRouteName),
                ]),
                $isPartner
                    ? null
                    : $this->section(__('Abonnement & Avantages'), [
                        $this->item('client.subscription.show', 'client.subscription.*', __('Mon abonnement'), 'M12 6v6l4 2m5-2a9 9 0 11-18 0 9 9 0 0118 0zm-9 9h.01', true, $currentRouteName),
                        $this->item('client.referrals.index', 'client.referrals.*', __('Mon parrainage'), 'M17 8h2a2 2 0 012 2v8a2 2 0 01-2 2h-2v2l-3-2-3 2v-2H7a2 2 0 01-2-2v-8a2 2 0 012-2h2m8 0V6a3 3 0 10-6 0v2m6 0H9', true, $currentRouteName),
                    ]),
                $this->section(__('Support & Paramètres'), [
                    $this->item('tickets.index', 'tickets.*', __('Support Client'), 'M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z', true, $currentRouteName),
                    $this->item('notification-preferences.edit', 'notification-preferences.*', __('Préférences'), 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', true, $currentRouteName),
                ]),
            ])),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function userMeta(User $user): array
    {
        $isPartner = $user->isPartnerUser();

        return [
            'role'             => $isPartner ? 'partner' : 'client',
            'role_label'       => $isPartner ? __('Partenaire') : __('Client'),
            'role_badge_class' => $isPartner ? 'text-bg-success' : 'text-bg-info',
            'avatar_class'     => $isPartner ? 'avatar-partner' : 'avatar-client',
            'initials'         => $this->initials($user->name),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    private function section(?string $label, array $items): ?array
    {
        $visibleItems = array_values(array_filter($items, fn (array $item): bool => $item['visible']));

        if ($visibleItems === []) {
            return null;
        }

        return [
            'label' => $label,
            'items' => $visibleItems,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(
        string $route,
        string $match,
        string $label,
        string $icon,
        bool $visible,
        ?string $currentRouteName
    ): array {
        return [
            'route'   => $route,
            'match'   => $match,
            'label'   => $label,
            'icon'    => $icon,
            'visible' => $visible,
            'active'  => $currentRouteName !== null && Str::is($match, $currentRouteName),
        ];
    }

    private function initials(string $name): string
    {
        $segments = Str::of($name)
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->explode(' ')
            ->filter();

        return strtoupper($segments->take(2)->map(fn (string $part): string => Str::substr($part, 0, 1))->implode(''));
    }
}
