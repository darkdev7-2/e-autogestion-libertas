# Libertas / Autosûr

Cette base provient du code applicatif de `libertas-projet.zip`. Elle utilise Laravel 11, Blade et MySQL. L’archive fournit les assets compilés dans `public/build` et les bibliothèques statiques dans `public/vendor`. Ces fichiers sont versionnés pour permettre le démarrage de l’interface à partir de l’archive.

## Démarrer la recette locale

```sh
sh docker/dev-up.sh
```

Docker démarre l’application sur [localhost:8075](http://localhost:8075) et crée une base MySQL dédiée avec un véhicule de démonstration. Le script génère les secrets locaux dans `.docker-local/`. Le démarrage exécute uniquement le jeu de données de recette.

| Espace | Connexion | Identifiant de test |
| --- | --- | --- |
| Client | [Connexion client](http://localhost:8075/client/login) | `client@libertas.test` |
| Administration | [Connexion admin](http://localhost:8075/admin/login) | `admin@libertas.test` |
| Partenaire | [Connexion partenaire](http://localhost:8075/partner/login) | `partenaire@libertas.test` |

Le mot de passe de démonstration commun est `LibertasDemo!2026`.

Une fois le mot de passe saisi, récupérez le code dans la [boîte Mailpit locale](http://localhost:8079). Les courriels de recette sont capturés dans cette boîte. La variable `LIBERTAS_MAIL_PREVIEW_PORT` permet de changer son port.

## Connexion professionnelle via l’API

Les comptes professionnels autorisés à utiliser l’API envoient d’abord `email` et `password` à `POST /api/v1/auth/login`. La réponse `403` avec `code` égal à `mfa_required` contient un identifiant `challenge`. Pour obtenir le jeton, renvoyez les mêmes identifiants, `challenge` et le `code` à six chiffres reçu par e-mail. La réponse de succès conserve les champs `access_token`, `token_type` et `user`.

## Acheminer le formulaire Contact

Le formulaire envoie les messages à `contact@myautosur.bj`. Le transport choisi fournit l’adresse expéditrice et Laravel place l’adresse du visiteur dans le champ de réponse.

En production sur Plesk, le formulaire utilise le relais local avec `MAIL_CONTACT_MAILER=contact_relay`, `MAIL_CONTACT_RELAY_HOST=127.0.0.1` et `MAIL_CONTACT_RELAY_TLS=false`. La connexion SMTP reste sur le serveur qui héberge le site et la boîte. Le transport dédié utilise `contact@myautosur.bj` comme expéditeur.

Pour un relais SMTP authentifié, renseignez `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` et `MAIL_FROM_ADDRESS` avec les paramètres du prestataire dans la configuration privée du déploiement. `MAIL_CONTACT_MAILER=smtp` sélectionne ce transport pour le formulaire. Rechargez la configuration Laravel après modification.

Le Docker de recette capture aussi les courriels du formulaire Contact dans Mailpit. Avec un transport de journalisation, le formulaire conserve la saisie et invite à réessayer ou à écrire directement.

## Configurer FedaPay

1. Ouvrez **Administration → Paramètres → Configurer FedaPay**. Choisissez **Sandbox / Test** pour la recette ou **Production / Live** pour les paiements réels.
2. Dans le tableau de bord FedaPay de cet environnement, récupérez la clé secrète API. La clé publique est facultative pour le paiement hébergé utilisé par AutoSûr. [Gestion des clés FedaPay](https://docs.fedapay.com/fr/integration-api/api-manage)
3. Créez le webhook FedaPay avec l’URL HTTPS que l’administration affiche pour cet environnement. Activez les événements d’approbation, de transfert, de refus, d’annulation et de remboursement des transactions. Saisissez le secret du webhook dans l’administration. [Documentation des webhooks](https://docs.fedapay.com/fr/integration-api/webhooks)
4. Cliquez sur **Enregistrer FedaPay**, puis **Tester la connexion enregistrée**. Ce test lit l’API. Pour vérifier aussi la livraison du webhook, réalisez un paiement Sandbox depuis un site de recette joignable en HTTPS et vérifiez l’état du dossier dans AutoSûr.

Les champs de clé se vident après l’enregistrement. Un champ laissé vide conserve la valeur enregistrée. Les profils Test et Production sont chiffrés avec la clé Laravel. Conservez cette clé hors des sauvegardes de base de données et prévoyez sa restauration avec l’application.

Le rapprochement de secours se lance avec `php artisan payments:check-pending`. Pour l’exécuter toutes les quinze minutes sur le serveur, le planificateur Laravel doit recevoir `schedule:run` chaque minute. Le retour navigateur et le webhook vérifié peuvent rapprocher un paiement dès sa confirmation.

L’API mobile `POST /api/v1/paiements/initier` accepte `service_request_id` et `payment_method`. L’ancien couple `vehicle_id` et `type` fonctionne lorsqu’il identifie un seul devis payable du client. Le montant est lu sur le devis. Le retour Web peut demander une connexion au compte client.

La migration attribue le mode FedaPay configuré aux paiements historiques créés avant l’enregistrement de leur environnement individuel. Si l’ancienne instance a alterné Test et Production, contrôlez le mode des paiements historiques encore ouverts avant la bascule.
