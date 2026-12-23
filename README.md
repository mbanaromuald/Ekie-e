# Ekié-e

Plateforme web et mobile (PWA) de mise en relation entre clients et professionnels en Afrique.

**Stack** : PHP 8.1+ · CodeIgniter 4 · MySQL/MariaDB · JavaScript natif · PWA installable (Android via Google Play, TWA `com.ekie_e.twa`) · 6 langues (FR · EN · PT · ES · AR · MG).

## Documentation

- [LISEZMOI.md](LISEZMOI.md) : présentation complète des fonctionnalités.
- [DEPLOIEMENT.md](DEPLOIEMENT.md) : installation sur un serveur (mutualisé ou VPS).
- [MISES_A_JOUR.md](MISES_A_JOUR.md) : historique des versions.

## Installation rapide

1. Copier `.env.example` en `.env` et le remplir (base de données, `app.baseURL`, clé de chiffrement, passerelles de paiement).
2. Installer les dépendances : `composer install --no-dev`.
3. Faire pointer le domaine vers le dossier `public/`.
4. Importer `database/schema.sql` (puis, au choix, `database/seed.sql` et `database/demo.sql`), ou lancer l'installateur.

## Sécurité

Le fichier `.env` (mots de passe, clés API) n'est **jamais** versionné : il est exclu par `.gitignore`.
