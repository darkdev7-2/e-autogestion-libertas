---
name: libertas-rappels-notifications
description: "Implémenter ou fiabiliser les échéances, la planification et les rappels Libertas par SMS, e-mail ou WhatsApp."
---

# Fiabiliser les rappels

- Partir de `SendRemindersCommand`, `Reminder`, `Notification`, `Setting` et `NotificationService`. Fixer dans les tests la date métier et le fuseau Africa/Porto-Novo pour vérifier les jours J-14, J-7 et J-2 quand cette cadence s'applique.
- Distinguer l'échéance métier de chaque tentative d'envoi. Le code initial marque un rappel comme envoyé après le premier passage. Vérifier qu'un rappel prévu plus tard reste éligible, y compris après le succès d'un autre canal. Dédupliquer les tentatives selon l'échéance, le décalage, le canal et la destination ou l'identité métier pertinente.
- Définir quand une tentative est acceptée par le prestataire et, si le canal le permet, quand elle est livrée. Traiter les indisponibilités et les refus selon leur nature. Vérifier les préférences et les coordonnées avant de mettre un envoi en file. Utiliser des journaux techniques minimaux.
- Vérifier la déclaration du planificateur par `php artisan schedule:list`. Tester la relance après échec partiel, le passage répété, les dates limites et le changement d'une échéance sur des données fictives. Si le canal exploite des callbacks, utiliser la validation officielle des retours.

Sources de travail. [Planification Laravel](https://laravel.com/docs/13.x/scheduling) · [Validation des requêtes Twilio](https://www.twilio.com/docs/usage/security#validating-requests) · [Référence d'envoi SendGrid](https://www.twilio.com/docs/sendgrid/api-reference/mail-send/mail-send)
