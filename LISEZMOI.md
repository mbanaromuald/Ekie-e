# Ekié-e — Application web & mobile (PWA)

**Stack** : PHP 8.1+ · **CodeIgniter 4** · **MySQL/MariaDB** · JavaScript natif (aucune dépendance front) · **Campay** (Mobile Money) · PWA installable · 4 langues (FR · EN · PT · ES) · 54 pays d'Afrique.

## Ce que contient l'application
- Accueil interactif : slider de messages piloté par une **courbe de croissance** (clic sur les nœuds), puces de métiers qui fuient le curseur, **curseur personnalisé** (anneau bleu + point crayon orange + sillage à nœuds comme dans le logo, éclat de crayons au clic), échelle d'offres animée, compteurs, cartes inclinables.
- Recherche par métier / catégorie / pays / ville, fiches pros (galerie photos + vidéos, avis, étoiles), 60 métiers de votre liste en 9 catégories, 76 villes du Cameroun + 3 villes par autre pays africain (extensible).
- Comptes : client, professionnel, agent de terrain, administrateur. Connexion par e-mail **ou** téléphone, limitation des tentatives.
- Option **SOS** (gratuite) : le profil est visible, le pro est prévenu (appli + SMS) quand un client le consulte, mais le contact est bloqué tant qu'il n'a pas d'abonnement couvrant la ville. Offres Easy / Don Man / Bris / Kapo / Tété / Boss (2 à 76 villes).
- Paiement **Campay** : collecte Mobile Money, suivi en direct, activation idempotente de l'abonnement, webhook vérifié (signature + contre-vérification par l'API).
- Messagerie client ↔ pro (actualisation toutes les 3 s, compatible mutualisé), **clause de non-responsabilité ou contrat signés par les deux parties** avant l'échange, chat avec l'équipe Ekié-e, notation (1 étoile au 1er travail, puis à 5, 15, 30, 60 travaux bien réalisés).
- Agents de terrain : inscription d'un pro sans smartphone (SMS), offre pilote 1 mois, progression vers 50 profils par ville.
- Administration : statistiques, utilisateurs (suspendre, vérifier), offres et prix, paiements, abonnements offerts, journal SMS, paramètres.

## Nouveautés de la version 2
- **Démarrage** : écran d'intro animé (le « i » crayon), puis fenêtre **cookies + règles et conditions d'utilisation** obligatoire avant d'utiliser l'application. L'acceptation est enregistrée en base (table `consents` : date, IP, version, préférences). Le cookie de langue n'est posé que si l'utilisateur l'autorise. Réouverture via « Gérer mes cookies » en bas de page.
- **Accueil** : 12 messages en slider (12 nœuds sur la courbe), machine à écrire des métiers, puces métiers qu'on attrape et qu'on lance, doodles qui suivent la souris, 12 compteurs, 4 graphiques animés (pros par catégorie, pays les plus actifs, répartition des étoiles, demandes sur 14 jours, survol interactif), simulateur d'offre, étapes dessinées au défilement, projecteur lumineux sur les cartes, ondes sur les boutons, barre de progression en courbe.
- **Peintre en bâtiment** : pictogramme **rouleau à peinture** (SVG) sur l'accueil, les cartes, les profils et l'illustration de démonstration.
- **Contrat** : page `/contract` — le modèle Word fourni est téléchargeable (`public/docs/Contrat-Ekie-e.docx`) et remplissable en ligne avec aperçu en direct, impression / PDF. Le texte est repris tel quel (articles 1, 2, 3, 4 et 7 : **les articles 5 et 6 manquent dans votre document d'origine**).
- **Inscription** : nationalité obligatoire ; les professionnels déposent **1 à 5 photos/vidéos** de leurs réalisations (glisser-déposer avec aperçus ; photos ≤ 8 Mo, **vidéos ≤ 10 Mo**), contrôlés côté navigateur et côté serveur.
- Le serveur doit autoriser `upload_max_filesize` ≥ 10M et `post_max_size` ≥ 50M (l'installateur vous avertit).

## Nouveautés de la version 6
- **Métier absent de la liste** : à l'inscription (client/pro), dans l'édition du profil et dans le formulaire des agents, l'option « ➕ Mon métier n'est pas dans la liste » permet de saisir le nom du métier et la catégorie la plus proche. Le métier est créé au statut « en attente », le profil est actif tout de suite, un doublon (dans une des 4 langues) est évité, et les administrateurs sont notifiés. **Admin › Métiers** : valider, corriger les noms en 4 langues, changer de catégorie, fusionner avec un métier existant, supprimer, ou ajouter un métier. Les métiers en attente n'apparaissent pas dans les listes publiques. Si la **catégorie** manque aussi, l'internaute choisit « ❓ Ma catégorie n'est pas dans la liste » et saisit son nom : le métier est rangé dans la catégorie « Autres métiers » (créée automatiquement) et l'admin reçoit une notification avec la catégorie suggérée. **Admin › Catégories** : ajouter, renommer (4 langues), changer l'icône et l'ordre, supprimer (si vide).
- **Tous les modes de paiement au choix** : la page de souscription affiche, pour chaque passerelle activée, tous ses modes (GeniusPay : page de paiement, Wave, Orange Money, MTN, Moov, Airtel, Paystack, carte, Mobile Money par numéro et opérateurs PawaPay par pays ; WorldMobile Money : liste configurable `wmm.methods` ; Campay : MTN, Orange et page de paiement Campay Mobile Money / carte). Aucun mode n'est masqué : les opérateurs de tous les pays sont consultables (ceux du pays du compte s'ouvrent en premier). Les modes adaptés au pays du compte sont signalés par une étoile. Si GeniusPay refuse un mode précis, la page de paiement GeniusPay sert de repli.
- Base de données : colonnes `status`, `created_by`, `created_at` sur `professions` (instructions de mise à jour dans le dossier de projet, annexe F).
- Dossier de projet PDF (cahier des charges, conception, déploiement, guide d'utilisation) fourni séparément.

## Nouveautés de la version 5
- **Trois passerelles de paiement** : **GeniusPay** (API documentée : https://geniuspay.ci/docs/api), WorldMobile Money et Campay. L'administrateur active celles qu'il veut (Admin › Paramètres) ; le professionnel choisit parmi celles qui sont configurées. GeniusPay : clés `pk_…`/`sk_…` + secret webhook dans `.env`, montants envoyés en XOF (parité 1 XAF = 1 XOF) ; webhook `https://votre-domaine/payment/webhook` à déclarer (signature HMAC-SHA256 vérifiée, statut toujours revérifié via l'API).
- **Réalisations visibles selon l'offre** : tous les pros les déposent à l'inscription ; les clients ne les voient qu'à partir d'une offre de **5 000 FCFA** (réglage modifiable dans Admin › Paramètres ; 0 = tout afficher). Le pro voit un message l'invitant à passer à l'offre.
- **Contrat** : la page ne propose plus que le téléchargement du modèle PDF (texte demandé). Le modèle employeur/employé en ligne est retiré.
- **Offres** : le nombre de villes est inscrit dans chaque barre ; le simulateur affiche aussi le nombre de villes sous le prix.
- Le sélecteur de langue affiche les noms (Français, **English**, Português, Español). Les 4 langues étaient déjà intégrées.

## Nouveautés de la version 4
- **Consentement dès le chargement** : la fenêtre cookies + règles et conditions est générée par le serveur et s'affiche immédiatement, avant tout (même l'écran d'intro).
- **Clause de non-responsabilité** : texte intégral affiché, lisible, en bas du formulaire d'inscription (clients et pros) ; choix **Oui / Non**, l'inscription ne peut être finalisée qu'avec « Oui » (contrôlé aussi côté serveur, date enregistrée). Elle figure aussi dans les règles et conditions.
- **Prix convertis automatiquement** en euro (parité fixe 655,957) et en dollar (taux du marché, rafraîchi toutes les 12 h, repli sur le dernier taux connu) : offres, accueil, simulateur, souscription, assistant.
- **Souscription** : le **nombre de villes** est affiché en grand sur chaque forfait ; le sélecteur de villes limite au maximum du forfait.
- **Paiement WorldMobile Money** : voir « Paiement » ci-dessous. Campay reste disponible (`payment.driver = campay`).
- **Contrat** : le Word est remplacé par le **PDF fourni** (consultable sur la page et téléchargeable) ; le modèle employeur/employé reste remplissable en ligne.
- **Téléphones** : l'indicatif du pays est obligatoire (préfixe verrouillé, contrôle navigateur et serveur ; un numéro saisi avec un autre indicatif est refusé).
- **Assistant (chatbot)** « Ekié » : réponses instantanées en 4 langues (forfaits, inscription, paiement, contrat, installation, villes…), recherche de pros (« plombier à Douala »), passage à l'équipe. Il fonctionne par règles + base de données, sans IA externe.
- **Trois curseurs au choix** (bouton 🖱️ en bas à gauche) : courbe de croissance, **crayon** et **aiguille**, chacun avec une pointe précise ; le choix est mémorisé.

## Paiement WorldMobile Money — important
La documentation de l'API WorldMobile Money n'est **pas publique** : elle est remise après création et validation du compte marchand (dossier KYC). Le connecteur `app/Libraries/WorldMobileMoney.php` est donc **paramétrable dans `.env`** (URL, clé/secret, type d'authentification, chemins d'endpoints, signature du webhook) et suit le schéma REST courant des agrégateurs. **Il n'a pas pu être testé** : une fois la documentation reçue, renseignez `.env` et ajustez, si besoin, les noms de champs dans ce seul fichier. Webhook à déclarer : `https://votre-domaine/payment/webhook`. Le statut d'un paiement est toujours revérifié auprès de l'API avant d'activer un abonnement.

## Nouveautés de la version 3
- **Toutes les villes d'Afrique** : l'installateur (case cochée par défaut) et **Admin › Villes** importent la base libre **GeoNames** (toutes les localités de plus de 1 000 habitants des 54 pays, environ 20 000 villes), sans doublon et relançable. Si le serveur n'a pas accès à Internet, envoyez le fichier `cities1000.zip` (download.geonames.org/export/dump) depuis la même page. Les listes déroulantes deviennent **filtrables** dès qu'elles dépassent 40 villes.
- **Recherche entièrement visible** : la bande bleue de statistiques est réduite (tuiles compactes) et ne masque plus le formulaire.
- **En-tête épuré** : 4 liens (Trouver un pro · Offres · Contrat · **Termes et conditions**), un bouton **« Installer la version mobile »**, la langue, et un menu utilisateur unique (messages et notifications regroupés). Sur mobile, un menu burger animé.
- **Installation de l'app (PWA)** : bouton dans l'en-tête, bandeau et section dédiée sur l'accueil, bouton dans le pied de page. Si le navigateur le permet, l'installation est directe ; sinon une fenêtre explique les étapes pour Android, iPhone et PC. Les boutons disparaissent quand l'app est déjà installée.
- **Newsletter** : inscription (pied de page + section d'accueil, anti-spam, désinscription en un clic), e-mail de bienvenue, **Admin › Newsletter** : abonnés, export CSV, rédaction, envoi test, envoi par lots de 25 avec barre de progression. Configurez de préférence un SMTP dans l'installateur ou `.env` ; sinon la fonction `mail()` du serveur est utilisée.
- **Pied de page** : copyright et crédit « Conçu et développé par Romuald Arthur MBANA » avec lien LinkedIn.

## Installation (hébergement mutualisé)
1. **Framework** (une seule fois) : sur votre ordinateur, dans le dossier du projet, lancez `composer install --no-dev` puis envoyez tout le dossier (avec `vendor/`) par FTP.
   *Sans Composer* : téléchargez l'archive « manual install » de CodeIgniter 4 sur codeigniter.com et copiez son dossier `system/` à la racine du projet.
2. **Racine web** : idéalement pointez le domaine sur `public/`. Sinon le `.htaccess` racine redirige tout vers `public/`.
3. Créez une base MySQL (utf8mb4) et son utilisateur dans cPanel.
4. Ouvrez `https://votre-domaine/install/` : l'installateur vérifie le serveur, importe le schéma, les pays/villes/métiers/offres, (option) les données d'exemple, crée l'administrateur et écrit `.env`. Il se verrouille et se renomme ensuite.
5. Campay : renseignez identifiants (`App username/password`) dans l'installateur ou dans `.env`, et déclarez dans votre tableau de bord Campay le webhook `https://votre-domaine/campay/webhook` (copiez la « webhook key » dans `.env`).

Comptes d'exemple (mot de passe `Demo@2026`) : `client1@ekiee.demo`, `pro1@ekiee.demo`, `agent@ekiee.demo`. **Supprimez-les en production.**

## À connaître
- **Non exécuté dans mon environnement** : je n'avais ni PHP ni MySQL ni accès réseau, donc le code PHP n'a pas pu être lancé ni testé ici (le JavaScript a été vérifié syntaxiquement). Faites un test complet sur un serveur de préproduction (inscription, contact, paiement Campay *demo*, chat) avant la mise en ligne. Cible : CodeIgniter ≥ 4.5.
- Campay opère en **FCFA via MTN/Orange Cameroun** : les prix sont en XAF et le paiement exige un numéro 237. Les pros d'autres pays peuvent être activés par l'admin (« Offrir »).
- **SMS** : Campay n'envoie pas de SMS. Par défaut les SMS sont consignés (Admin → SMS) ; configurez une passerelle HTTP (Admin → Paramètres) pour les envoyer réellement.
- Mot de passe oublié : réinitialisation manuelle par l'admin (pas de serveur e-mail requis).
- Polices Google Fonts (Marcellus + Figtree) chargées en ligne, avec polices de secours.
- Régénérer les données de base : `python3 tools/build_seed.py` (nécessite `pip install babel`).

## Gestion des utilisateurs (Admin › Utilisateurs)
- **✏️ Modifier** : identité, contact, pays/ville, langue, mot de passe, rôle (comptes sans profil pro), statut ; pour un pro : métier, accroche, présentation, expérience, visible / vérifié.
- **Suspendre / réactiver** : effet immédiat, même si la personne est déjà connectée. **Supprimer** : efface le compte et ses données (profil, abonnements, paiements, messages, fichiers) ; impossible pour soi-même ou le dernier admin actif.
- **Changer le forfait d'un pro** (page de l'utilisateur) : remplace l'abonnement actif, ajuste les villes au quota du nouveau forfait, durée conservée ou redéfinie ; « Aucun forfait » annule l'abonnement.
- **Tableau de bord › Diagnostic des professionnels** : compare comptes pro / profils / profils masqués, et crée en un clic les profils manquants (comptes pro sans profil, invisibles dans les listes).

## Activation du forfait
Réglage **Admin › Paramètres › « Activer le forfait dès le choix du paiement »** (activé par défaut) : le forfait est actif dès que la passerelle accepte la demande de paiement, puis confirmé au paiement réussi ; il est annulé si le paiement échoue ou n'est pas confirmé sous 24 h (un utilisateur qui a laissé un paiement impayé doit ensuite attendre la confirmation). Décoche l'option pour n'activer qu'après paiement confirmé.

## Mot de passe oublié
Page **/forgot-password** (lien « Mot de passe oublié ? » sur la connexion). L'utilisateur saisit son e-mail ou son téléphone : un **code à 6 chiffres** lui est envoyé (valable 30 min, 5 essais maximum) et, par e-mail, un **lien à usage unique**. Codes et jetons ne sont jamais stockés en clair ; la réponse est la même que le compte existe ou non ; 5 demandes / 15 min / IP et 5 / heure / compte.
- **Envoi par SMS** : nécessite le driver SMS « http » (Admin › Paramètres). Avec le driver « log » par défaut, le SMS reste dans Admin › SMS et n'est pas livré.
- **Envoi par e-mail** : nécessite la configuration SMTP du `.env` (`email.*`). Un compte qui a un e-mail le reçoit aussi quand la demande est faite par téléphone.
- La table `password_resets` est créée automatiquement au premier usage (et figure dans `database/schema.sql`).
- L'administrateur peut toujours fixer un mot de passe depuis Admin › Utilisateurs › Modifier.

## Notifications (écran + son)
Chaque opération notifie **le profil concerné** et **les administrateurs**, dans leur langue : inscription, mise à jour du profil et des réalisations, paiement lancé / reçu / échoué, forfait activé / changé / offert / annulé, compte modifié / suspendu / réactivé / supprimé, profil vérifié, métier validé ou fusionné, nouvel avis, accord signé, nouvelle demande de contact, mot de passe réinitialisé, ainsi que les changements de configuration (catégories, métiers, offres, paramètres, villes, newsletter), signalés aux autres administrateurs.
- **Sons** (synthétisés, aucun fichier) : réussite, échec, information, nouvelle notification, alerte sécurité. Opération faite par la personne : son immédiat. Opération faite par quelqu'un d'autre : son + bandeau cliquable dans les 15 s (même onglet en arrière-plan). Les messages de chat ne notifient pas les admins (trop fréquent).
- Réglage « 🔔 Sons activés / 🔕 Sons coupés » dans le menu du compte (mémorisé sur l'appareil). Les navigateurs exigent un premier geste (clic / toucher) sur la page avant de jouer un son.
- Les notifications ne sont reçues que **page ouverte** (pas de notification push à l'application fermée).

## Mise à jour automatique de la base
Au premier chargement de page après déploiement, `app/Libraries/Migrator.php` ajoute tout seul les colonnes et tables nécessaires (aucun SQL à lancer) : langue arabe, émojis des métiers, comptes invités, codes de vérification, demandes hors zone, canal WhatsApp. Il renomme aussi la catégorie **Artisanat → Culture**. `database/schema.sql` et `seed.sql` sont à jour pour les nouvelles installations.
> ⚠️ `tools/build_lang.py`, `lang_v*.py` et `build_seed.py` sont des générateurs d'origine : **ne les relance plus**, ils écraseraient les fichiers `Language/*/App.php` et `seed.sql`, désormais modifiés directement.

## Émojis des métiers
Admin › Métiers (ajout / modification) et formulaire « Mon métier n'est pas dans la liste » : sélecteur d'émojis (≈ 330 en 11 thèmes, recherche, suggestions automatiques d'après le nom saisi). L'émoji s'affiche devant le métier partout (listes, cartes, profils, accueil). Sans choix, l'émoji d'origine du métier est conservé.

## Arabe (RTL)
5ᵉ langue du site (sélecteur de langue), mise en page de droite à gauche (`public/assets/css/rtl.css`, générée à partir de `app.css` : à régénérer si `app.css` change beaucoup), polices Noto Arabic. Catégories, métiers et pays ont un nom arabe (`name_ar`) ; l'administration reste en français quand une traduction manque (repli automatique fr → en).

## Code de vérification à l'inscription
Après l'inscription, un code à 6 chiffres est envoyé par **SMS, WhatsApp ou e-mail** (au choix) ; le compte est activé après saisie. Seuls les canaux réellement configurés sont proposés ; si aucun ne l'est, l'inscription reste libre (pas de blocage). Admin › Paramètres : case « Exiger un code », configuration **WhatsApp** (Cloud API Meta avec modèle « Authentification », ou passerelle HTTP) ; Admin › Utilisateurs › Modifier › « Marquer comme vérifié » pour débloquer quelqu'un.

## Plus de compte client : contact direct
- L'inscription est réservée aux **professionnels**. Tout internaute contacte un pro depuis sa page : nom complet (vaut signature), téléphone, ville, demande, case de la clause de non-responsabilité (ou contrat Ekié-e). Aucun mot de passe.
- En coulisses, un **compte invité** est créé (sans e-mail ni téléphone de connexion : il ne bloque jamais l'inscription d'un pro avec le même numéro). Il retrouve ses conversations par cookie ou par son **lien personnel** (affiché dans la conversation, envoyé par SMS/WhatsApp avec chaque réponse du pro).
- Un compte client existant peut devenir **compte pro** avec les mêmes informations (même mot de passe demandé). Un pro connecté contacte les autres pros directement.

## Demandes hors zone (villes non couvertes)
Un pro est **visible de tous** ; il ne reçoit les contacts que dans les villes de son offre. Si un client le sollicite ailleurs, la demande (message + signature) est gardée, le pro est prévenu avec **l'offre à prendre** (ex. 2 villes → offre 5 villes à 3 000 FCFA) et un lien qui pré-sélectionne la ville ; dès qu'il souscrit, la conversation s'ouvre toute seule et le client est prévenu. Admin › **Demandes hors zone** : liste, relance du pro (application + SMS), clôture. Le tableau de bord du pro affiche « N clients t'attendent dans d'autres villes ».

## Visibilité des réalisations
Admin › Paramètres › « Réalisations visibles par les clients » : selon l'offre du pro (seuil existant) / **toujours visibles pour tous les pros** / masquées pour tous.
