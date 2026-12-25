# E-Auto Gestion Libertas

## Utilisateurs

Les propriétaires de véhicules au Bénin ont besoin de retrouver leurs véhicules, de comprendre leurs échéances et de savoir quelle action entreprendre. Les agents et les prestataires de services constituent un public secondaire mentionné dans le projet. Définir leurs écrans à partir des tâches et des autorisations validées pour chaque rôle.

## Objectif du produit

Le premier parcours client va de l'inscription à l'ajout d'un véhicule et à la consultation d'une échéance. Une fois connecté, le client doit pouvoir reconnaître le véhicule concerné, comprendre l'état du dossier et trouver la prochaine action depuis son téléphone.

Le dépôt contient le site public, l'authentification, le profil et un tableau de bord provisoire. La checklist décrit les fonctions client à livrer, dont la gestion des véhicules, les rappels, les paiements et les demandes de service. Avant d'afficher une action ou une confirmation, vérifier que le résultat existe dans le parcours serveur correspondant.

## Ton et contenu

- Employer un français direct et les termes déjà compréhensibles dans le contexte automobile, comme « Mon véhicule », « Assurance » et « Visite technique ».
- Présenter les échéances dans le cadre horaire du Bénin quand le parcours utilise une heure. Afficher la devise des montants confirmés par le serveur.
- Utiliser des données de démonstration fictives. Les chiffres commerciaux, délais de traitement et engagements de support nécessitent une source avant publication.

Repères du dépôt. [Présentation du MVP](README.md#-vue-densemble) · [Priorités de l'espace client](CHECKLIST_CLIENT_FRONTEND.md#-résumé-des-priorités) · [Routes actuelles](routes/web.php)
