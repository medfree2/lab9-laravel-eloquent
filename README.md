# Lab 9 — Relations Eloquent et commandes transactionnelles

## Objectif et correspondance avec les consignes

Projet complet et exécutable correspondant au Lab 9 de MLIAEdu. PHP 8.4, Laravel 12 et MySQL 8 / MariaDB sont utilisés. Les exemples Laravel 10 du support ont été adaptés à Laravel 12 : la configuration se trouve dans `bootstrap/app.php`, les autorisations dans `AppServiceProvider`. Les fonctionnalités pédagogiques sont conservées. `composer.lock` fixe les versions installées ; les contrôles de sécurité de Composer restent activés.

Le code reprend le Lab 8. La migration d’évolution renomme `quantity` en `stock`, puis ajoute `Client`, `Order` et `OrderItem`. Les migrations précédentes sont conservées. Chaque livraison est autonome : aucune copie manuelle d’un autre dépôt n’est nécessaire.

## Installation sous Windows

Prérequis : PHP 8.3 ou supérieur (tests réalisés sous PHP 8.4), Composer 2, MySQL 8 ou MariaDB, Git et Postman. Activer les extensions PHP `ctype`, `curl`, `dom`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `tokenizer` et `xml`. Aucun serveur Node.js n’est nécessaire pour cette API.

Dans PowerShell, depuis un dossier de travail distinct :

```powershell
git clone https://github.com/medfree2/lab9-laravel-eloquent.git
cd lab9-laravel-eloquent
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Créer une base dédiée depuis une session d’administration MySQL. Remplacer le mot de passe d’exemple par une valeur personnelle :

```sql
CREATE DATABASE lab9_api CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'lab_user'@'localhost' IDENTIFIED BY 'REMPLACER_PAR_UN_MOT_DE_PASSE';
GRANT ALL PRIVILEGES ON lab9_api.* TO 'lab_user'@'localhost';
```

Si `lab_user` existe déjà, ne pas relancer `CREATE USER` ; accorder seulement les droits sur la nouvelle base. Modifier localement `.env` :

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lab9_api
DB_USERNAME=lab_user
DB_PASSWORD=REMPLACER_PAR_UN_MOT_DE_PASSE
```

```powershell
php artisan config:clear
php artisan migrate --seed
php artisan serve
```

API : `http://127.0.0.1:8000/api`. Les seeders créent trois catégories, trois produits et un client de démonstration. Ils ne créent aucun compte administrateur avec mot de passe prédéfini.

## Routes et réponses

| Méthode | Route | Fonction | Réponse |
| --- | --- | --- | --- |
| GET | `/api/products` | Liste paginée, recherche et tri | 200 |
| POST | `/api/products` | Création validée | 201 |
| GET | `/api/products/{id}` | Produit et catégorie | 200 / 404 |
| PUT, PATCH | `/api/products/{id}` | Mise à jour des champs fournis | 200 / 422 |
| DELETE | `/api/products/{id}` | Suppression | 204 |
| GET, POST, GET par ID, PUT, PATCH, DELETE | `/api/categories` | CRUD des catégories | 200 / 201 / 204 |
| GET, POST, GET par ID, PUT, PATCH, DELETE | `/api/clients` | CRUD des clients | 200 / 201 / 204 |
| GET, POST, GET par ID, PUT, PATCH | `/api/orders` | Liste, création, consultation et statut | 200 / 201 |

Les requêtes doivent annoncer `Accept: application/json`. Un corps JSON utilise `Content-Type: application/json`. Les entrées invalides renvoient **422**, conformément à la validation Laravel ; une ressource inexistante renvoie **404**. PUT et PATCH sont ici implémentés comme mises à jour des seuls champs fournis, comme dans le contrôleur du support. DELETE renvoie un corps vide.

## Exemple de création

```json
{
  "name": "Casque audio",
  "description": "Casque sans fil",
  "price": 129.99,
  "stock": 25,
  "category_id": 1
}
```

Le prix est limité à 999999.99 et deux décimales, le stock à un entier positif ou nul. La catégorie doit exister lorsqu’elle est fournie. Le nom d’une catégorie est unique. Les réponses sérialisent les montants sous forme de chaînes décimales pour conserver leur précision.

## Pagination, filtres et tri

```text
GET /api/products?name=Casque&price_min=50&price_max=500
GET /api/products?q=Livre&category_id=2
GET /api/products?sort=price,stock&direction=desc&per_page=10&page=1
```

`per_page` est borné entre 1 et 100. Les champs de tri autorisés sont `id`, `name`, `price`, `stock` et `created_at`. Un champ inconnu est ignoré ; `id` stabilise l’ordre. Aucun nom de colonne fourni par le client n’est interpolé dans du SQL brut. Les liens de pagination conservent les filtres.

## Relations et transactions

```mermaid
erDiagram
    CATEGORY ||--o{ PRODUCT : contient
    CLIENT ||--o{ ORDER : passe
    ORDER ||--|{ ORDER_ITEM : comprend
    PRODUCT ||--o{ ORDER_ITEM : reference
```

- `Category::products()` : hasMany ; `Product::category()` : belongsTo.
- `Client::orders()` : hasMany ; `Order::client()` : belongsTo.
- `Order::items()` : hasMany ; `OrderItem::product()` : belongsTo.
- `Order::products()` : belongsToMany via `order_items`, avec quantité et prix unitaire.

Création d’une commande :

```json
{"client_id": 1, "items": [{"product_id": 1, "quantity": 2}]}
```

`OrderService` utilise une transaction, verrouille les produits dans un ordre stable, contrôle le stock, enregistre les prix de référence et calcule le total en centimes entiers. Une erreur annule commande, lignes et mouvements de stock. Les doublons de produits sont refusés. Le prix transmis par le client n’est jamais utilisé. La lecture charge `client` et `items.product.category` à l’avance pour éviter N+1.

Un produit déjà commandé ne peut pas être supprimé : réponse 409. Une catégorie supprime ses produits par cascade, sauf si une contrainte liée à une commande empêche l’opération. La suppression d’un client entraîne celle de ses commandes selon les migrations du support. La mise à jour du statut ne déclenche pas automatiquement de remboursement ni de réapprovisionnement : ces règles métier dépassent ce lab.

| Eloquent | JPA / Hibernate |
| --- | --- |
| Model | Entité |
| hasMany / belongsTo | OneToMany / ManyToOne |
| belongsToMany | ManyToMany avec table de liaison |
| with(...) | Chargement anticipé |
| DB::transaction(...) | Transactional |

## Vérification et preuves

```powershell
php artisan test
composer audit
```

La suite utilise SQLite en mémoire par défaut et ne touche pas à la base de démonstration. Les mêmes tests ont également été exécutés sur MariaDB 11.8 (moteur InnoDB). Les journaux réels sont dans `docs/tests-sqlite.txt`, `docs/tests-mariadb.txt` et `docs/migrations-mariadb.txt`. Les tests couvrent des scénarios HTTP et l’état de la base ; ils ne dépendent pas d’un service externe.

Pour les rejouer sur MySQL sous PowerShell, créer d’abord une **base de test distincte** et lui accorder les droits, puis :

```powershell
$env:DB_CONNECTION="mysql"
$env:DB_DATABASE="BASE_DE_TEST_DEDIEE"
php artisan test
Remove-Item Env:DB_CONNECTION
Remove-Item Env:DB_DATABASE
```

Les tests réinitialisent les tables de cette base : ne jamais utiliser une base contenant des données à conserver. Les autres paramètres viennent du `.env` local.

Importer `postman/collection.json` dans Postman et conserver `base_url=http://127.0.0.1:8000`. Les identifiants `product_id`, `category_id`, `client_id` et `order_id` sont mis à jour par les requêtes de création. Les rapports HTML dans `docs/preuves/` sont générés à partir des réponses HTTP réellement enregistrées. Ce sont des rapports de vérification, pas des captures Postman ou du poste Windows. Les corps complets figurent dans `docs/http-results.json`.

## Organisation du code

`app/Models` : données et relations ; `app/Http/Requests` : validation ; `app/Http/Resources` : JSON ; `app/Http/Controllers/Api` : endpoints ; `database/migrations` : schéma ; `database/factories` et `database/seeders` : jeux d’essai ; `tests/Feature` : vérifications fonctionnelles.

## Références

- [Consignes du lab](https://mliaedu.toubkalit.com/student/courses/53/labs/510)
- [Documentation Laravel](https://laravel.com/docs/12.x)
- [Relations Eloquent](https://laravel.com/docs/12.x/eloquent-relationships)
- [Laravel Sanctum](https://laravel.com/docs/12.x/sanctum)

## Captures après exécution

Six captures natives de Swagger UI après démarrage réel de Laravel et MariaDB. Chaque code HTTP est contrôlé avant la prise de vue. Le navigateur de vérification tourne sous Linux dans GitHub Actions ; ces images ne sont pas des captures de pages GitHub ni du poste Windows.

[Exécution validée](https://github.com/medfree2/lab9-laravel-eloquent/actions/runs/47235193321) · commit `ee7f5c3b6399a3b4881904a38c87118230885bd6` · [réponses HTTP et provenance](docs/preuves-captures/reponses-http.json) · [rapport PHPUnit](docs/preuves-captures/phpunit.xml).

Swagger UI sert ici d’interface de test. Ses fichiers et le scénario OpenAPI sont préparés uniquement pendant l’exécution dans `public/lab-captures/` par `preuves/capture.cjs`. Les réponses affichées proviennent des routes Laravel du projet. Cette interface ne fait pas partie de l’installation métier habituelle. Le workflow commenté est dans `.github/workflows/captures.yml`.

### Produit et catégorie Eloquent — HTTP 200

![Produit et catégorie Eloquent](docs/captures/lab9-01.jpg)

### Commande transactionnelle — HTTP 201

![Commande transactionnelle](docs/captures/lab9-02.jpg)

### Commande, client et lignes chargées — HTTP 200

![Commande, client et lignes chargées](docs/captures/lab9-03.jpg)

### Stock insuffisant : commande refusée — HTTP 422

![Stock insuffisant : commande refusée](docs/captures/lab9-04.jpg)

### Recherche et pagination — HTTP 200

![Recherche et pagination](docs/captures/lab9-05.jpg)

### Relation catégorie vers produits — HTTP 200

![Relation catégorie vers produits](docs/captures/lab9-06.jpg)

Le rapport PHPUnit de cette exécution contient **13 tests réussis**, sans erreur ni échec. Les [empreintes des images](docs/preuves-captures/execution.json) identifient les fichiers publiés.
