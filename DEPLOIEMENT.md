# Déployer cette mise à jour sans casser la production

Cette mise à jour est **additive** : aucune table existante n'est modifiée ni vidée, aucune donnée n'est supprimée.

## Ce qui change (18 fichiers)

| Sujet | Fichiers |
|---|---|
| Configuration GeniusPay | `.env.example` (nouveau modèle documenté) |
| Correctif GeniusPay | `app/Controllers/ProArea.php` (lecture du webhook), `app/Libraries/GeniusPay.php` (tolérance d'horodatage via `.env`) |
| Contacter l'administrateur | `app/Config/Routes.php`, `app/Controllers/Pages.php`, `app/Controllers/Admin.php`, `app/Libraries/Migrator.php`, `app/Views/pages/report.php` (nouveau), `app/Views/admin/reports.php` (nouveau), `app/Views/admin/_nav.php`, `app/Views/layouts/main.php` (lien en pied de page), `app/Views/pages/profile.php` (bouton « Signaler ce profil »), `app/Language/{fr,en,pt,es,ar}/App.php`, `database/schema.sql` |

## À NE JAMAIS écraser / supprimer sur le serveur
- `.env` (vos clés, la base, **`encryption.key`**)
- `public/uploads/` (photos et vidéos des professionnels)
- `writable/` (sessions, logs, caches)
- `vendor/` ou `system/` (le framework)
- Ne relancez pas `public/install/` (il est verrouillé : c'est normal).

➜ Envoyez **uniquement** les fichiers du patch (`ekiee_patch_deploiement.zip`), en les déposant à leur emplacement, par-dessus les anciens. Ne remplacez pas le dossier entier.

## Étapes

**1. Sauvegarder (10 min, indispensable)**
- Base de données : cPanel › phpMyAdmin › Exporter (méthode « Complète ») ou `mysqldump`. Gardez le `.sql` hors du serveur.
- Fichiers : copie de `.env`, `public/uploads/` et du dossier `app/` actuel.

**2. Choisir le bon moment** : un moment calme (nuit / creux de trafic).

**3. Déposer les fichiers** du patch par FTP/cPanel (écrasement des 16 fichiers existants + ajout des 2 nouveaux).

**4. Base de données : rien à faire à la main.**
Au premier chargement de n'importe quelle page, `Migrator` (version 2) crée la table `reports` (`CREATE TABLE IF NOT EXISTS`). Ouvrez la page d'accueil, puis vérifiez dans phpMyAdmin que la table `reports` existe, et que `settings.schema_version` vaut `2`.
Si l'utilisateur MySQL n'a pas le droit `CREATE`, la création échoue (message dans `writable/logs/`) : collez alors le bloc `reports` de `database/schema.sql` dans phpMyAdmin › SQL.

**5. Vérifier tout de suite (5 min)**
1. Accueil, connexion, une page profil, la liste de recherche : tout s'affiche.
2. Pied de page › « Contacter l'administrateur » : envoyez un message de test (sans compte, puis connecté).
3. Connecté en admin › menu **🚩 Signalements** : le message apparaît, la notification admin est reçue.
4. Fiche d'un pro › « 🚩 Signaler ce profil » : le profil est pré-rempli.

**6. Ensuite seulement, passer GeniusPay** (voir plus bas).

## Retour arrière (si problème)
Remettez les anciens fichiers (copie de l'étape 1). Pas besoin de restaurer la base : la table `reports` est ignorée par l'ancien code et `schema_version = 2` ne gêne pas l'ancienne version.

## Configurer GeniusPay dans `.env`
Reprenez la section **4. GENIUSPAY** de `.env.example` dans votre vrai `.env` (ne remplacez pas tout le fichier : gardez vos valeurs actuelles) :

```
payment.driver = geniuspay
geniuspay.apiKey = 'pk_live_…'          # X-API-Key
geniuspay.apiSecret = 'sk_live_…'       # X-API-Secret
geniuspay.webhookSecret = 'whsec_…'     # secret du webhook (affiché une seule fois)
# geniuspay.webhookTolerance = 300      # optionnel (0 = pas de contrôle de l'horodatage)
# geniuspay.baseUrl = 'https://geniuspay.ci/api/v1/merchant'   # optionnel
```
Dans le dashboard GeniusPay › Webhooks : URL `https://votre-domaine.com/payment/webhook`, événements `payment.success`, `payment.failed`, `payment.cancelled`, `payment.refunded`. Puis utilisez « Tester » (`POST /webhooks/{id}/test`).
Admin › Paramètres : vérifiez que **geniuspay** est dans les passerelles activées.

### ⚠️ Attention au sandbox en production
Les clés `pk_sandbox_…`/`sk_sandbox_…` simulent des paiements réussis. Sur le site **réel**, un professionnel qui « paie » en sandbox obtiendrait un forfait **sans payer**. Faites donc les essais sandbox sur une **copie** (sous-domaine de test + copie de la base), puis, en production, mettez directement les clés **live** et testez avec le plus petit forfait (GeniusPay accepte à partir de 200 XOF).

## Points à tester en réel (code non exécuté ici)
Je n'avais ni PHP ni MySQL dans mon environnement : le code a été relu et vérifié statiquement (parenthèses, doublons, cohérence), pas exécuté. Faites au minimum : un paiement complet, une réception de webhook, un signalement.
