# api-reparation

API REST de gestion de réparations, développée avec Laravel 13 et Sanctum. Elle expose un catalogue public de réparations classées par catégorie, avec des étiquettes, et permet à un utilisateur authentifié de créer, modifier et supprimer ses propres réparations. Les visiteurs peuvent consulter les réparations et filtrer par catégorie ; les écritures sont protégées par un jeton et par une Policy de propriété. Les tests Pest couvrent la lecture, le filtre, l'authentification, la validation et les autorisations.

## Les quatre rôles

| Rôle | Modèle | Table | Description |
| --- | --- | --- | --- |
| Utilisateur | `User` | `users` | Propriétaire des réparations ; s'authentifie avec un jeton Sanctum. |
| Ressource principale | `Repair` | `repairs` | Réparation créée par un utilisateur, rattachée à une catégorie et à des étiquettes. |
| Ressource parente | `Category` | `categories` | Catégorie d'appareils (smartphones, ordinateurs, consoles). Un parent regroupe plusieurs réparations. |
| Étiquette | `Tag` | `tags` | Étiquette transverse (urgent, garantie, diagnostic…) reliée aux réparations par la table pivot `repair_tag`. |

Relations principales : `User::repairs()` et `Category::repairs()` sont des `HasMany` ; `Repair::user()` et `Repair::category()` sont des `BelongsTo` ; `Repair::tags()` et `Tag::repairs()` sont des `BelongsToMany`.

## Installation

Prérequis : PHP 8.3 ou plus, Composer, Git et SQLite.

### Bash

```bash
git clone https://github.com/dhouhahamdi93-byte/api-reparation.git
cd api-reparation
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

### PowerShell

```powershell
git clone https://github.com/dhouhahamdi93-byte/api-reparation.git
cd api-reparation
composer install
copy .env.example .env
php artisan key:generate
New-Item -ItemType File -Force database\database.sqlite
php artisan migrate:fresh --seed
php artisan serve
```

L'API répond ensuite sur `http://localhost:8000/api`.

## Comptes de test

Ces deux comptes sont créés par le seeder (`php artisan migrate:fresh --seed`) :

| Compte | E-mail | Mot de passe |
| --- | --- | --- |
| Compte 1 | `compte1@reparation.test` | `password` |
| Compte 2 | `compte2@reparation.test` | `password` |

Le seeder crée aussi 3 catégories, 5 étiquettes et 20 réparations. Les réparations du compte 1 appartiennent au compte 1 et servent à vérifier les refus `403` avec le compte 2.

## Endpoints

| # | Méthode | URI | Accès | Codes |
| --- | --- | --- | --- | --- |
| 1 | POST | `/api/login` | Public | 201 (jeton), 422 |
| 2 | POST | `/api/logout` | Jeton | 204, 401 |
| 3 | GET | `/api/repairs` | Public, paginé, filtre `?category=<slug>` | 200 |
| 4 | GET | `/api/repairs/{id}` | Public | 200, 404 |
| 5 | POST | `/api/repairs` | Jeton ; propriétaire = utilisateur connecté | 201, 401, 422 |
| 6 | PUT | `/api/repairs/{id}` | Jeton + Policy (propriétaire uniquement) | 200, 401, 403, 404, 422 |
| 7 | DELETE | `/api/repairs/{id}` | Jeton + Policy (propriétaire uniquement) | 204, 401, 403, 404 |
| 8 | GET | `/api/categories` | Public, avec `repairs_count` | 200 |
| 9 | GET | `/api/categories/{id}` | Public | 200, 404 |

Un filtre typique : `GET /api/repairs?category=smartphones`. La liste est paginée (10 éléments par page) et renvoie `data`, `links` et `meta`.

## Authentification par jeton

`POST /api/login` vérifie l'e-mail et le mot de passe, puis renvoie un jeton Sanctum en clair :

```json
{
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

Envoyez ensuite ce jeton dans l'en-tête `Authorization: Bearer <token>` pour toutes les routes protégées. `POST /api/logout` révoque le jeton utilisé pour la requête courante. Sans jeton valide, les routes protégées renvoient `401 Unauthenticated`.

## Codes d'erreur

| Code | Signification dans cette API |
| --- | --- |
| 200 | Lecture ou modification réussie. |
| 201 | Réparation créée, ou jeton de connexion délivré. |
| 204 | Suppression ou déconnexion réussie, sans contenu. |
| 401 | Jeton absent, invalide ou révoqué. |
| 403 | Jeton valide, mais l'utilisateur n'est pas propriétaire de la réparation. |
| 404 | Réparation ou catégorie inexistante. |
| 422 | Corps invalide (validation) ou identifiants incorrects ; les messages sont en français. |

## Exemple curl.exe (cmd.exe)

```bash
curl.exe -X POST http://localhost:8000/api/login ^
  -H "Accept: application/json" ^
  -H "Content-Type: application/json" ^
  -d "{\"email\":\"compte1@reparation.test\",\"password\":\"password\"}"

curl.exe -X POST http://localhost:8000/api/repairs ^
  -H "Accept: application/json" ^
  -H "Authorization: Bearer <token>" ^
  -H "Content-Type: application/json" ^
  -d "{\"title\":\"Écran cassé\",\"description\":\"Remplacer l'écran tactile.\",\"device\":\"iPhone 13\",\"price\":129.90,\"status\":\"pending\",\"is_available\":true,\"category_id\":1,\"tags\":[1,2]}"

curl.exe "http://localhost:8000/api/repairs?category=smartphones" ^
  -H "Accept: application/json"
```

## Collection Postman

La collection exportée se trouve dans `docs/postman/api-reparation.postman_collection.json`. Elle utilise deux variables :

- `{{base_url}}` : `http://localhost:8000` ;
- `{{token}}` : vide dans le fichier exporté, remplie automatiquement par le script de la requête **Login** à partir de la réponse.

La collection couvre les 9 endpoints et l'authentification Bearer au niveau de la collection. Importez le fichier dans Postman, lancez **Login**, puis les autres requêtes.

## Choix d'architecture

### Pourquoi la ressource principale appartient-elle à l'utilisateur, et que protège concrètement la Policy ?

Une réparation est une demande créée par un utilisateur : c'est lui qui décrit l'appareil, accepte le prix et suit le statut. La ressource `Repair` porte donc `user_id`. La Policy `RepairPolicy` protège deux actions sensibles : `update` et `delete`. Elle vérifie que `$user->id === $repair->user_id`. Concrètement, un utilisateur connecté avec le compte 2 ne peut ni modifier le prix, ni changer le statut, ni supprimer la réparation du compte 1 : la modification est refusée avant la validation (`403`), et la suppression appelle `Gate::authorize('delete', $repair)` en première ligne. Sans cette Policy, connaître l'identifiant d'une réparation suffirait à la modifier.

### À quel besoin réel d'un utilisateur de l'API répond le filtre ?

Le filtre `?category=<slug>` répond à une question concrète : « quelles réparations concernent les smartphones ? » plutôt que de parcourir toutes les pages du catalogue. Un visiteur qui cherche un réparateur pour son téléphone filtre directement sur `smartphones`, un technicien consulte les réparations de sa spécialité, et un client peut retrouver les interventions de la même catégorie. Le slug est comparé exactement à celui de la catégorie, ce qui donne une URL lisible et stable.

### Quelle requête produirait un problème N+1 sans with(), et comment l'avez-vous évité ?

`GET /api/repairs` affiche pour chaque réparation sa catégorie, son propriétaire et ses étiquettes. Sans chargement anticipé, chaque élément de la page déclencherait jusqu'à trois requêtes supplémentaires (une pour la catégorie, une pour l'utilisateur, une pour les étiquettes), soit environ 31 requêtes pour 10 réparations. Le contrôleur utilise `with(['user', 'category', 'tags'])` pour charger les relations en un nombre constant de requêtes. `withCount('repairs')` évite le même problème sur la liste des catégories. Enfin, `Model::preventLazyLoading(! app()->isProduction())` est activé dans `AppServiceProvider::boot()` : une liste qui oublierait un `with()` lève immédiatement une exception au lieu de ralentir silencieusement l'API.

## Tests

```bash
php artisan test
```

La suite compte 14 tests Pest (tous verts) couvrant la liste et sa structure JSON, le filtre par catégorie, le `404`, les compteurs de catégories, la création sans jeton (`401`), la validation (`422`), la création valide avec étiquettes (`201`), le refus de modification par un autre utilisateur (`403`), la modification et la suppression par le propriétaire, ainsi que la connexion et la révocation du jeton.
