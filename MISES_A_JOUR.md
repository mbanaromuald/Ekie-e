# Ekié-e — journal des mises à jour de cette version

Version de la base de données (Migrator) : **7** — appliquée automatiquement au premier chargement de page.

## Notifications sur le téléphone (son + vibration) et opportunités proposées par les pros (v14)
- **Notifications push** : une fois activées sur le téléphone (bandeau « Activer » proposé aux utilisateurs connectés), chaque notification du compte (nouveau message, demande, paiement, validation…) fait **sonner et vibrer le téléphone**, même application fermée. Si l'application est ouverte, la notification s'affiche dans la page avec le son Ekié-e et une vibration. Toucher la notification ouvre directement la bonne page.
- Norme Web Push avec clés VAPID générées automatiquement (table settings : `vapid_public`, `vapid_private`) ; chiffrement fait avec l'extension OpenSSL de PHP, **aucune bibliothèque à installer**. Abonnements dans la nouvelle table `push_subscriptions` ; un abonnement expiré est supprimé tout seul ; à la déconnexion, le téléphone cesse de recevoir les notifications du compte.
- La vibration in-app ne dépend plus du bouton son (🔔/🔕) : le téléphone vibre à chaque notification.
- Conditions : site en **HTTPS** ; Android (Chrome, Edge, Samsung Internet, Firefox) : OK ; iPhone : iOS 16.4 ou plus et application **installée sur l'écran d'accueil** (pas de vibration sur iPhone : limite d'Apple).
- **Opportunités proposées par les pros** : Espace pro › Opportunités (`/pro-area/annonces`) : le pro propose une opportunité (mêmes champs que les Annonces, nom/ville/téléphone pré-remplis), suit son statut (À valider, Publiée, Refusée avec le motif) et peut retirer une proposition non publiée. 5 propositions en attente au maximum par pro.
- **Validation par l'administrateur** : les administrateurs reçoivent une notification ; Admin › Annonces affiche les propositions « À valider » en premier (compteur dans le menu) avec le nom du pro. L'admin corrige si besoin, choisit « Publiée » et enregistre, ou refuse avec un motif. Le pro est notifié dans les deux cas.
- **Base de données** : migration automatique v9 (table `push_subscriptions`, colonne `announcements.review_note`).

## Écrire aux professionnels : individuel, groupé, WhatsApp (v13)
- Nouvelle page **Admin › Écrire aux pros** (`/admin/broadcast`) : liste des professionnels actifs (hors comptes de démonstration), filtrable par mot-clé, pays et abonnement.
- **Message groupé** : à tous les pros affichés ou seulement aux pros cochés. Chacun le reçoit dans sa conversation « équipe Ekié-e » (la même que le message individuel) avec une notification, et peut y répondre. Les pros sans smartphone (SMS uniquement) le reçoivent aussi par SMS, comme toute notification.
- **WhatsApp groupé** (case « Envoyer aussi sur WhatsApp ») : si l'API WhatsApp est configurée (Paramètres › WhatsApp), envoi automatique et bilan envoyés / échecs (détail dans Admin › SMS) ; sinon, liste de liens WhatsApp avec le message déjà écrit, à ouvrir un par un.
- **Message individuel** : boutons « 💬 Écrire » (messagerie Ekié-e) et « 🟢 WhatsApp » sur chaque ligne de la page, de la liste des utilisateurs et de la fiche d'un pro.
- Textes en 6 langues (`bc.*`). Aucune modification de la base de données.

## Adaptation au marché malgache (v12) — protocole d'accord, article 4
- **Langue malgache** : 6ᵉ langue du site (menu 🌍 « Malagasy »). Interface entière traduite (`app/Language/mg/App.php`, 1 209 textes), catégories, métiers et principaux pays (migration v8 : colonnes `name_mg`, champs « Malagasy » dans Admin › Métiers / Catégories). Le chatbot comprend aussi des mots-clés malgaches. Première traduction : **à faire relire par un locuteur natif**.
- **Tarifs en ariary (MGA)** : l'équivalent en ariary s'ajoute partout à côté du FCFA (€ · $ · Ar), y compris dans le simulateur, le total à payer et le chatbot. Taux du marché (ExchangeRate-API), taux de secours 5 100 Ar pour 1 € si le taux n'a jamais pu être chargé.
- **MVola, Orange Money, Airtel Money (Madagascar)** : 3 connecteurs directs (`Mvola.php`, `OrangeMoneyMg.php`, `AirtelMoneyMg.php`). Paiement facturé en ariary. Identifiants à saisir dans Admin › Paramètres › 🇲🇬 Madagascar (ou dans `.env`), puis cocher la passerelle. Mode test (bac à sable) coché par défaut : le décocher en production. URL de notification à déclarer chez les opérateurs : `https://votre-domaine/payment/webhook` (accepte aussi PUT pour MVola). Le statut est toujours revérifié auprès de l'opérateur.
- **Paiement en espèces** : passerelle « Espèces » à cocher dans les passerelles ; consignes réglables (Admin › Paramètres). Le paiement reste en attente jusqu'au clic « Encaissé » (ou « Refuser ») dans Admin › Paiements.
- **WhatsApp** : bouton « Contacter sur WhatsApp » sur la fiche d'un pro **abonné pour la ville demandée** (le modèle payant est préservé) ; lien « Support sur WhatsApp » en pied de page si un numéro est saisi dans Admin › Paramètres.
- Correctif : le champ téléphone (inscription, paiement, agent) ne s'affiche plus comme la grande maquette de téléphone de l'accueil (règle CSS `.phone` limitée à la maquette).
- Mentions mises à jour dans les 5 autres langues : « six langues », liste des langues, conversion en ariary.
- Fichiers nouveaux : `app/Libraries/Mvola.php`, `OrangeMoneyMg.php`, `AirtelMoneyMg.php`, `MgGatewayConfig.php`, `Cash.php`, `app/Language/mg/App.php`. Modifiés : `Gateway.php`, `Fx.php`, `Subs.php`, `Migrator.php`, `SeedNames.php`, `Assistant.php`, `Professions.php`, `Notifier.php`, `BaseController.php`, `Admin.php`, `Pros.php`, `Routes.php`, `ekiee_helper.php`, vues `layouts/main`, `admin/settings|payments|professions|categories`, `pages/plans|home|profile`, `pro/subscribe|pay`, `app.css`, `dark.css`, `app.js`, `extra.js`, fichiers de langue.
- **Base de données** : migration automatique v8 au premier chargement (ajout de `name_mg`). Si l'utilisateur MySQL n'a pas le droit ALTER, exécuter le SQL indiqué dans le guide de mise en production.

## Curseur « Comète » (v11)
- Nouveau curseur par défaut : orbe lumineux qui pulse, traînée en ruban dégradé bleu → orange et étincelles qui s'éteignent (clair et sombre).
- Sons synthétisés (aucun fichier) : notes douces de gamme pentatonique pendant le mouvement (hauteur selon la position, volume selon la vitesse), petit « tic » au survol des liens, « pop » au clic. Ils respectent l'interrupteur général 🔔 et ont leur propre case « Son du curseur » dans le sélecteur 🖱️. Les navigateurs n'autorisent le son qu'après un premier clic sur la page.
- Les styles Courbe, Crayon et Aiguille restent au choix ; un choix déjà fait par un visiteur est conservé. Écrans tactiles et « réduire les animations » : curseur normal, comme avant.
- Correctif : un grand rond portant le nom du style (« curve », « comet »…) pouvait suivre la souris hors des liens.
- Fichiers : `public/assets/js/app.js`, `public/assets/js/sound.js`, `public/assets/js/extra.js`, `app/Views/partials/cursor_picker.php`, `public/assets/css/app.css`, `public/assets/css/dark.css`, `app/Language/{fr,en,pt,es,ar}/App.php`.

## Mode sombre (v10)
- Bouton lune / soleil dans l'en-tête (dans le menu ☰ sur mobile) : tout le site passe en sombre — pages publiques, connexion, inscription, messagerie, espace pro, back-office et graphiques. Le choix est mémorisé dans le navigateur ; mode clair par défaut.
- Nouveau fichier `public/assets/css/dark.css`. Sa 2ᵉ partie est générée depuis `app.css` et `admin.css` par `tools/gen_dark.py` : à relancer si ces feuilles changent.
- Fichiers : `public/assets/css/dark.css` (nouveau), `app/Views/layouts/main.php`, `public/assets/js/extra.js`, `app/Language/{fr,en,pt,es,ar}/App.php` (clés `theme.dark`, `theme.light`), `tools/gen_dark.py` (nouveau, outil).

## Page de connexion embellie (v10)
- Logo Ekié-e en grand filigrane animé en arrière-plan, halos bleu / orange, carte en verre dépoli avec liseré aux couleurs de la charte ; version claire et sombre.
- Fichiers : `app/Views/auth/login.php` (classe `auth-login`), `public/assets/css/app.css`.

## Espace professionnel redessiné + tableau de bord analytique (v9)
- Même habillage que le back-office : barre latérale fixe (Tableau de bord, Modifier mon profil, Choisir mes villes, Messages, Voir mon profil public) avec compteurs (clients en attente, messages non lus).
- Tableau de bord du pro, calculé sur ses seules données : visites, demandes, discussions et messages sur 30 jours (avec évolution), note, étoiles, taux et délai de réponse, classement parmi les pros du même métier dans sa ville, part des demandes de sa ville, « Lecture automatique », graphiques (activité 30 jours, demandes par mois, demandes par ville, parcours client, notes), derniers avis, abonnements (jours restants) et paiements.
- Textes traduits dans les 5 langues ; barre latérale à droite en arabe.
- Correctif : badge « N villes » des offres (page Choisir mes villes) affiché blanc sur blanc.
- Fichiers : `app/Controllers/ProArea.php`, `app/Views/pro/dashboard.php`, `app/Views/pro/_nav.php` (nouveau), `app/Views/layouts/main.php`, `public/assets/css/admin.css`, `public/assets/js/admin.js`, `app/Language/{fr,en,pt,es,ar}/App.php`.

## Mots de passe : bouton « œil » afficher / masquer (v9)
- Sur tous les champs mot de passe (connexion, inscription, réinitialisation, back-office), pour les pros, les clients et l'administrateur.
- Fichiers : `public/assets/js/extra.js`, `public/assets/css/app.css`. Aucun changement de base de données.

## Chatbot propulsé par IA (Admin › Assistant IA)
- Nouveau menu **Assistant IA** : choix du moteur (**Règles internes**, **Anthropic Claude** ou **Groq**), clé API, modèle, créativité, longueur maximale, consignes supplémentaires et bouton **Tester la connexion**.
- L'IA rédige la réponse ; la recherche de professionnels, les liens et les suggestions restent calculés dans la base (pas d'invention). En cas d'erreur, le chatbot repasse seul sur les règles internes.
- Les clés peuvent aussi venir du `.env` : `ANTHROPIC_API_KEY`, `GROQ_API_KEY`. Limite : 30 questions par visiteur toutes les 10 minutes (au-delà, réponses des règles).
- Correctif : erreur de syntaxe PHP dans `app/Libraries/Assistant.php` (guillemets dans la requête SQL) qui faisait échouer toutes les réponses du chatbot.
- Fichiers : `app/Libraries/Ai.php` (nouveau), `app/Libraries/Assistant.php`, `app/Controllers/Pages.php`, `public/assets/js/extra.js` (envoi du contexte de conversation).

## Back-office redessiné + tableau de bord analytique
- Barre latérale fixe groupée (Pilotage, Utilisateurs, Ventes, Contenus, Référentiels, Système) avec compteurs (paiements en attente, métiers à valider, signalements).
- Tableau de bord : 8 indicateurs avec évolution sur 30 jours et mini-courbes, « Lecture automatique » (phrases générées à partir des chiffres), 11 graphiques interactifs (inscriptions, revenus mensuels, abonnements par forfait, comptes par rôle, parcours des demandes, statut des paiements, métiers, villes offre/demande, messagerie, notes, passerelles), chacun avec sa vue tableau.
- Habillage professionnel appliqué à toutes les pages d'administration existantes (tableaux, formulaires, cartes), sans changer leur fonctionnement.
- Fichiers : `public/assets/css/admin.css` et `public/assets/js/admin.js` (nouveaux, chargés seulement sur `/admin`), `app/Views/admin/index.php`, `app/Views/admin/_nav.php`, `app/Views/admin/assistant.php` (nouveau), `app/Controllers/Admin.php`, `app/Config/Routes.php`, `app/Views/layouts/main.php`, `app/Language/{fr,en}/App.php`.
- Aucune migration de base de données.

## Paiements (activables dans Admin › Paramètres)
- **SebPay**, **CinetPay**, **TaraMoney** ajoutés aux passerelles existantes (GeniusPay, WorldMobileMoney, Campay).
  Clés dans `.env` (sections 6b, 6c, 6d de `.env.example`). Le statut est toujours revérifié auprès de l'API avant d'activer un forfait.

## Ékie-news
- Rubrique d'actualités (`/news`), saisie en back office (Admin › Ékie-news), envoi par e-mail à tous les comptes avec lien de désinscription.
- Nouvelles tables : `news_posts`, `news_optouts`.

## Quartier
- Champ « Quartier » (obligatoire) à l'inscription d'un professionnel, à la modification du profil et à la création par un agent ; affiché sur les fiches et cartes, pris en compte par la recherche.
- Nouvelle colonne : `profiles.quartier`.

## Contact et messagerie
- Un client contacte un professionnel **sans compte** (route `contact/(:num)` ouverte à tous ; visiteur reconnu par cookie).
- Aucun e-mail ni SMS n'est demandé ni envoyé au client : son **lien personnel est affiché dans la messagerie** (boutons Copier et Partager) pour retrouver sa conversation. (La colonne `users.guest_email` existe mais n'est plus alimentée.)
- L'**administrateur / agent peut écrire à un professionnel** (bouton sur sa fiche et dans Admin › Utilisateurs).
- Contact protégé « tout ou rien » + page d'erreur de production en français (`app/Views/errors/html/production.php`).
- Correctif : fonction `is_https()` inexistante dans `Guests::cookie()`.
- Diagnostic temporaire : `app.debugContact = true` dans `.env` affiche la cause technique d'un échec de contact (à remettre à `false`).

## Notation
- Le bloc « Noter ce professionnel » (étoiles + commentaire) est affiché ouvert et mis en évidence.

## Annonces (opportunités)
- Rubrique « Annonces » : menu du haut, menu mobile, barre d'onglets, pied de page et bouton « 📢 Annonces d'opportunités » sous « Trouver un pro » sur l'accueil. Pages `/annonces` et `/annonces/{id}`.
- Tout le monde peut **lire** les annonces. Le **nom et le téléphone du propriétaire** ne sont affichés qu'aux **professionnels connectés ayant un abonnement actif** (et à l'équipe) ; les autres voient un message (connexion / abonnement / inscription). Le numéro n'est jamais envoyé au navigateur d'un visiteur non autorisé.
- Saisie par l'administrateur : Admin › Annonces (titre, description, pays/ville, métier, budget, contact, date d'expiration, brouillon/publiée).
- Nouvelle table : `announcements`.
