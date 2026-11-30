# Bproo Eau

Application autonome de gestion pour une petite unité de production et de vente d'eau. L'interface est en français.

Elle ne dépend pas de Bproo (ERP, Pharma, Control Center) au moment de l'exécution : sa base, ses migrations et ses comptes lui sont propres.

## Pourquoi une application séparée

Les modules Bproo déjà en place (ventes, stock, clients, dépenses) sont branchés sur le multi-tenant, le Control Center et des dizaines de packages. Les lancer exigerait toute la plateforme. Pour une petite société, ce serait un ERP, pas un outil du quotidien.

Ce qui est repris, ce sont les règles et les conventions, pas le code exécuté :

- Une vente, ses lignes et ses paiements sont des enregistrements distincts, comme dans `packages/inovcom/sales`.
- Chaque changement de stock est un mouvement daté, avec quantité avant / après et document d'origine, comme dans `packages/inovcom/inventory`.
- Le solde client se rapproche du solde d'ouverture, des ventes, des paiements et des ajustements.
- La devise par défaut est **XOF**, comme dans `apps/pharma/config/inovcom.php`. Elle se change dans Paramètres (XAF, etc.).
- La locale est le français. Le fuseau par défaut est `Africa/Abidjan`, modifiable.
- La couleur teal reprend l'identité visuelle déjà utilisée par Pharma.
- Les tests sont des tests PHPUnit, comme sur le reste de Bproo.

Bproo n'a pas de réglage qui autorise le stock négatif. Une vente qui dépasse le stock disponible est donc refusée.

Laravel 10, utilisé par les autres applications, est bloqué par les avis de sécurité de Composer. PHP 8.2 ne peut pas installer Laravel 13. Cette application utilise donc Laravel 12, le même langage et les mêmes conventions (migrations, Blade, sessions, PHPUnit).

Les pièces jointes des dépenses ne sont pas reprises : dans Bproo elles passent par le stockage des tenants. Un champ Référence permet de noter un numéro de facture ou de reçu.

## Démarrage local

Prérequis : PHP 8.2 avec `pdo_sqlite`, Composer.

```bash
cd apps/eau
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8010
```

Ouvrir http://127.0.0.1:8010

Le guide d'utilisation est dans l'application : lien **Guide** dans le menu, et aussi sur la page de connexion (`/guide`). Il décrit les scénarios de production, de vente, d'encaissement et de correction.

Compte créé par le seed :

- e-mail : `admin@eau.local`
- mot de passe : `Admin#2026` (dans le fichier `.env`, mettez-le entre guillemets : le `#` serait sinon lu comme un commentaire)

Changez ce mot de passe dans Utilisateurs avant tout usage réel. Les variables `EAU_ADMIN_EMAIL` et `EAU_ADMIN_PASSWORD` du `.env` ne servent que lors du seed.

Aucun produit n'est créé par défaut : sachets, bouteilles, packs et caisses se configurent dans Produits. Des exemples facultatifs existent :

```bash
php artisan db:seed --class=DemoSeeder
```

Ce seed ajoute aussi `vente@eau.local` / `Vente#2026` et `production@eau.local` / `Production#2026`.

Node.js n'est pas nécessaire. Les feuilles de style sont dans `public/css`.

## Rôles

Les contrôles sont faits sur le serveur.

| Rôle | Accès |
|---|---|
| Administrateur | Tout, y compris produits, stock initial, ajustements, dépenses, référentiels, paramètres et utilisateurs |
| Opérateur de vente | Ventes, clients, paiements, consultation des produits et du stock, rapports de ventes |
| Opérateur de production | Production, consultation des produits et du stock, rapports de production |

Une remise n'est possible pour la vente que si Paramètres l'autorise. L'administrateur peut toujours en accorder une.

## Référentiels

Le menu **Référentiels** (administrateur) regroupe les listes modifiables :

- formats d'emballage ;
- unités de stock ;
- conditionnements de vente (pack, sac, caisse) et leur facteur ;
- catégories de clients ;
- modes de paiement ;
- catégories de dépenses.

Un produit, une vente ou un client choisit une valeur dans ces listes. Le facteur d'un pack ne se saisit plus sur la fiche produit. Une valeur déjà utilisée ne se supprime pas : on la désactive. La renommer met à jour les fiches. Le facteur d'un conditionnement déjà vendu reste celui de la vente.

## Règles de gestion

- Production confirmée : stock fini += quantité produite − quantité rejetée, une seule fois.
- Vente confirmée : stock −= quantité × facteur du conditionnement, une seule fois.
- Un pack de 20, si le sachet est l'unité de stock, retire 20 sachets.
- Les quantités sont des nombres entiers.
- Les montants sont arrondis half-up, avec 0, 1 ou 2 décimales selon le paramètre. XOF et XAF se gèrent en général avec 0 décimale.
- Le paiement est distinct de la vente. Un paiement ne peut pas dépasser le reste dû. Il n'y a pas d'avoir client.
- Le client comptant doit être payé intégralement.
- Annuler une vente rétablit le stock et annule les encaissements liés. La vente reste visible.
- Un ajustement de stock exige un motif.
- Les opérations confirmées ne se suppriment pas.
- Le coût de production est par unité de stock. La marge brute estimée (chiffre d'affaires après remise − coût des unités vendues) n'apparaît que si chaque ligne a un coût. Ce n'est pas un bénéfice net, et le chiffre d'affaires n'est pas la trésorerie.
- Aucune taxe n'est calculée.

## Base de données

Par défaut : SQLite, fichier `database/database.sqlite`. Adapté à un seul poste.

Pour plusieurs personnes en même temps, MySQL ou PostgreSQL sont préférables : les écritures de stock y prennent un verrou de ligne. Avec SQLite, un verrou global sérialise les mouvements. Indiquez la connexion dans `.env` (`DB_CONNECTION=mysql`, etc.) puis relancez `php artisan migrate --seed`.

## Sauvegarde et restauration

SQLite :

```bash
php artisan eau:backup
```

Le fichier est copié dans `storage/app/backups`. Pour restaurer : arrêtez l'application, remplacez `database/database.sqlite` par la copie, relancez.

MySQL :

```bash
mysqldump -u UTILISATEUR -p NOM_BASE > eau.sql
mysql -u UTILISATEUR -p NOM_BASE < eau.sql
```

PostgreSQL : `pg_dump` puis `psql`.

Ne versionnez pas le fichier SQLite ni le `.env`.

## Mise en production

- `APP_ENV=production` et `APP_DEBUG=false`
- `php artisan migrate --force` puis `php artisan db:seed --force` une seule fois
- `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- Le serveur web pointe vers le dossier `public/`
- Sessions en base (`SESSION_DRIVER=database`), déjà prévu par les migrations

## Tests

```bash
cd apps/eau
php artisan test
```

Les tests couvrent le produit, la production et son idempotence, la vente, le refus de survente, la remise, les paiements partiels et complets, le solde client, le relevé, la dépense, l'annulation de vente, les droits, et le rapprochement du tableau de bord.
