<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Réinitialise le cache des permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // -----------------------------------------------------------------------
        // Permissions — Vehicle
        // -----------------------------------------------------------------------
        $vehiclePermissions = [
            'vehicle.viewAny',
            'vehicle.view',
            'vehicle.create',
            'vehicle.update',
            'vehicle.delete',
            'vehicle.export',
            'vehicle.assignPartner',
        ];

        // -----------------------------------------------------------------------
        // Permissions — Document
        // -----------------------------------------------------------------------
        $documentPermissions = [
            'document.viewAny',
            'document.view',
            'document.create',
            'document.update',
            'document.delete',
            'document.archive',
            'document.download',
            'document.regenerateReminders',
        ];

        // -----------------------------------------------------------------------
        // Permissions — Reminder
        // -----------------------------------------------------------------------
        $reminderPermissions = [
            'reminder.viewAny',
            'reminder.view',
            'reminder.create',
            'reminder.update',
            'reminder.delete',
        ];

        // -----------------------------------------------------------------------
        // Permissions — Ticket
        // -----------------------------------------------------------------------
        $ticketPermissions = [
            'ticket.viewAny',
            'ticket.view',
            'ticket.create',
            'ticket.reply',
            'ticket.updateStatus',
            'ticket.delete',
        ];

        // -----------------------------------------------------------------------
        // Permissions — Client (admin back-office)
        // -----------------------------------------------------------------------
        $clientPermissions = [
            'client.viewAny',
            'client.view',
            'client.create',
            'client.update',
            'client.archive',
            'client.toggleStatus',
        ];

        // -----------------------------------------------------------------------
        // Permissions — User (admin back-office)
        // -----------------------------------------------------------------------
        $userPermissions = [
            'user.viewAny',
            'user.view',
            'user.create',
            'user.update',
            'user.delete',
            'user.toggleStatus',
        ];

        // -----------------------------------------------------------------------
        // Permissions — Payment
        // -----------------------------------------------------------------------
        $paymentPermissions = [
            'payment.viewAny',
            'payment.view',
            'payment.initiate',
            'payment.refund',
        ];

        // -----------------------------------------------------------------------
        // Permissions — Notification
        // -----------------------------------------------------------------------
        $notificationPermissions = [
            'notification.viewAny',
            'notification.retry',
        ];

        // -----------------------------------------------------------------------
        // Permissions — Partner
        // -----------------------------------------------------------------------
        $partnerPermissions = [
            'partner.viewAny',
            'partner.view',
            'partner.create',
            'partner.update',
            'partner.delete',
        ];

        // -----------------------------------------------------------------------
        // Permissions — Dashboard
        // -----------------------------------------------------------------------
        $dashboardPermissions = [
            'dashboard.admin',
            'dashboard.client',
            'dashboard.partner',
        ];

        $allPermissions = array_merge(
            $vehiclePermissions,
            $documentPermissions,
            $reminderPermissions,
            $ticketPermissions,
            $clientPermissions,
            $userPermissions,
            $paymentPermissions,
            $notificationPermissions,
            $partnerPermissions,
            $dashboardPermissions,
        );

        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // -----------------------------------------------------------------------
        // Rôles et affectation des permissions
        // -----------------------------------------------------------------------

        // ADMIN — accès total
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions($allPermissions);

        // PRESTATAIRE — CRUD clients, véhicules, documents, rappels
        $prestataire = Role::firstOrCreate(['name' => 'prestataire']);
        $prestataire->syncPermissions([
            'vehicle.viewAny', 'vehicle.view', 'vehicle.create', 'vehicle.update',
            'document.viewAny', 'document.view', 'document.create', 'document.update',
            'document.archive', 'document.download', 'document.regenerateReminders',
            'reminder.viewAny', 'reminder.view', 'reminder.create', 'reminder.update',
            'ticket.viewAny', 'ticket.view', 'ticket.create', 'ticket.reply', 'ticket.updateStatus',
            'client.viewAny', 'client.view', 'client.create', 'client.update',
            'payment.viewAny', 'payment.view', 'payment.initiate',
            'dashboard.admin',
        ]);

        // COLLABORATEUR — lecture + saisie, pas de suppression
        $collaborateur = Role::firstOrCreate(['name' => 'collaborateur']);
        $collaborateur->syncPermissions([
            'vehicle.viewAny', 'vehicle.view', 'vehicle.create', 'vehicle.update',
            'document.viewAny', 'document.view', 'document.create', 'document.download',
            'reminder.viewAny', 'reminder.view',
            'ticket.viewAny', 'ticket.view', 'ticket.reply',
            'client.viewAny', 'client.view',
            'payment.viewAny', 'payment.view',
            'dashboard.admin',
        ]);

        // PARTNER — lecture dossiers assignés, saisie prestations
        $partner = Role::firstOrCreate(['name' => 'partner']);
        $partner->syncPermissions([
            'vehicle.view',
            'document.view', 'document.download',
            'reminder.view',
            'dashboard.partner',
        ]);

        // CLIENT — CRUD ses propres véhicules/documents, lecture rappels/paiements
        $client = Role::firstOrCreate(['name' => 'client']);
        $client->syncPermissions([
            'vehicle.viewAny', 'vehicle.view', 'vehicle.create', 'vehicle.update',
            'document.viewAny', 'document.view', 'document.create', 'document.update',
            'document.archive', 'document.download',
            'reminder.viewAny', 'reminder.view',
            'ticket.viewAny', 'ticket.view', 'ticket.create', 'ticket.reply',
            'payment.viewAny', 'payment.view', 'payment.initiate',
            'dashboard.client',
        ]);

        // PUBLIC — pas de permissions (accès uniquement aux pages publiques)
        Role::firstOrCreate(['name' => 'public']);
    }
}
