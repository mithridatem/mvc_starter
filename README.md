# Comptes utilisateurs avec Doctrine ORM

L’entité [User](src/Entity/User.php) correspond à la table `user`. [UserRepository](src/Repository/UserRepository.php) reçoit `EntityManagerInterface` par injection. Les formulaires d’inscription et de connexion utilisent ce repository. Les rôles, la session et la validation restent gérés par le profil Web.

## MySQL

Configurer les variables `DATABASE_*` du fichier `.env` et installer `pdo_mysql`. Vérifier le mapping avec `php bin/doctrine orm:info`.

- **Table user existante** — Conserver les lignes et les identifiants. Tester la connexion avec un compte existant. Ne pas relancer la création du schéma.
- **Nouvelle installation avec le script SQL** — Importer `db.sql` avec un compte autorisé à créer la base. La table est prête pour Doctrine.
- **Base vide déjà créée** — Pour découvrir le SQL de Doctrine, utiliser les deux commandes suivantes à la place de l’import.

```bash
php bin/doctrine orm:schema-tool:create --dump-sql
php bin/doctrine orm:schema-tool:create
```

Le mapping conserve `id_user`, `hash_password`, `img_profil`, `grant`, `created_at` et `updated_at`. La liste publique des utilisateurs exclut le mot de passe haché et les droits.

## Ancienne démonstration

Le profil ne crée plus de notes. Une mise à jour du générateur laisse les projets et les bases déjà créés intacts. Pour retirer l’ancienne table dans une base MySQL existante, contrôler la base sélectionnée et le contenu avant toute suppression.

```sql
SELECT DATABASE();
SELECT COUNT(*) FROM demo_note;
```

Seulement si les notes peuvent être supprimées ou après sauvegarde, exécuter manuellement `DROP TABLE IF EXISTS demo_note;`. Cette commande ne cible que l’ancienne table de démonstration.

## Vérification locale

```bash
php tests/doctrine_test.php
php tests/database_connection_test.php
```

Avec `pdo_sqlite`, ces tests utilisent des fichiers temporaires indépendants de la base configurée. Ils vérifient le schéma ORM et le schéma SQL historique, l’inscription, les doublons, la connexion, la modification et la suppression du compte de test.

## Application Web

Consulter **[docs/guide-utilisation.md](docs/guide-utilisation.md)** pour comprendre le parcours des requêtes, le rôle des composants et ajouter une fonctionnalité pas à pas.

Ce profil de référence est indépendant de l'application métier `project_exemple`.

Il utilise `mithridatem/router`, `mithridatem/validation` et `mithridatem/autowiring`. Authentification HTML en session PHP, `grants` de routes et vérification CSRF dans le **middleware** (plus dans les contrôleurs).

## Environnements

`APP_ENV=dev` utilise `.env`, `APP_ENV=test` charge `.env.test` et **`APP_ENV=prod` n'utilise aucun fichier dotenv** : injecter les variables/secrets depuis le serveur ou le conteneur. Voir [docs/environments.md](docs/environments.md). Les routes Login/Register utilisent désormais `RouteGroup` et le CSRF générique sans registre de formulaires.

## Installer

```bash
composer install
# Copier .env.example vers .env si nécessaire et configurer DATABASE_*
# Importer db.sql uniquement pour une installation MySQL/MariaDB sans table user
php -S 127.0.0.1:8000 -t public
```

Parcours : `GET /login`, `POST /login`, `GET /register`, `POST /register`. Les requêtes POST sont protégées par `CsrfMiddleware`. Une soumission sans token valide provoque une réponse HTTP 403 avec une page HTML et un lien vers l'accueil. Le contrôleur ne traite que les DTO et les cas d'utilisation. Les rôles Web continuent de provenir de la session PHP : `AuthenticationAwareGrantChecker` délègue les rôles à `ArrayGrantChecker` et ajoute `IS_GUEST` / `IS_AUTHENTICATED`. Les routes `/login` et `/register` sont réservées aux invités en GET et POST ; un utilisateur connecté est redirigé vers la dernière page GET autorisée ou un repli local (`/` par défaut). Voir [docs/guest-navigation.md](docs/guest-navigation.md).

## Architecture

- `public/index.php` : point d'entrée minimal, lance `Application`.
- `src/Kernel/Application.php` : orchestration du démarrage.
- `src/Kernel/WebBootstrap.php` : chargement de l'environnement, en-têtes et session PHP.
- `src/Kernel/RouterFactory.php` : routeur, résolveurs, grants et découverte des routes.
- `src/Kernel/WebErrorHandler.php` : traduction des exceptions en statuts et en-têtes HTTP, avec rendu HTML de secours.
- `src/Controller/ErrorController.php` : choix du message et du lien de navigation selon le statut HTTP.
- `template/template_error.php` : page HTML générique pour les erreurs (sans exposition des détails techniques).
- `src/Middleware/CsrfMiddleware.php` : vérification des tokens avant exécution du contrôleur.
- `src/Middleware/ContainerMiddlewareResolver.php` : adaptation au conteneur autowiring.
- `src/Security/GuestNavigation.php` : mémorisation en session et redirection des utilisateurs déjà connectés.
- `src/Security/CsrfTokenManager.php` : génération et validation par session (par défaut).
- `src/Security/StatelessCsrfTokenManager.php` : alternative CSRF stateless avec cookie navigateur et signature HMAC ; configuration via `CSRF_MODE`, voir [comparaison des stratégies](docs/csrf-strategies.md).
- `src/Controller` : traitements HTTP, templates HTML.
- `src/DTO` : entrées validées ; `src/Service` : métier ; `src/Repository` : accès aux comptes avec Doctrine ORM.
- `config/service.php` : factories Doctrine et PDO, configuration upload.

Doctrine hydrate les champs de date de User en objets DateTimeImmutable.

## Bases de données (MySQL, PostgreSQL, SQLite)

Voir [le guide des bases de données](docs/databases.md) pour les schémas SQL et les pilotes PDO. Doctrine utilise MySQL par défaut.

Consulter [le guide des bases de données](docs/databases.md) pour la configuration des extensions PHP et l'initialisation des schémas.

## Pages d'erreur HTML

Le `WebErrorHandler` conserve la traduction des exceptions en statuts HTTP (403, 404, 405, 500), ainsi que l'en-tête `Allow` des erreurs 405. Il délègue directement le rendu à `ErrorController::error()` sans repasser par le routeur. Le template unique `template/template_error.php` contient un lien de retour à l'accueil (ou de connexion pour 401). Les détails des exceptions ne sont jamais affichés ; un HTML minimal prend le relais si le template échoue. Les redirections `IS_GUEST` restent gérées par `Application`.

## Validation avant synchronisation

La procédure de validation de cette branche, comprenant la CI multi-versions et la recette manuelle avec MySQL, est décrite dans [docs/validation-starter.md](docs/validation-starter.md).

## Tests

```bash
php tests/database_connection_test.php
php tests/environment_loader_test.php
php tests/web_kernel_test.php
php tests/guest_navigation_test.php
php tests/login_input_test.php
php tests/register_user_input_test.php
php tests/csrf_token_manager_test.php
php tests/stateless_csrf_token_manager_test.php
php tests/csrf_middleware_test.php
php tests/csrf_route_configuration_test.php
php tests/form_submission_test.php
php tests/user_session_manager_test.php
php tests/auth_form_render_test.php
php tests/template_render_test.php
php tests/request_dto_mapping_test.php
```

Puis tester le parcours complet sur une base de données réelle. Aucun endpoint JWT n'est généré dans ce profil. Ne committer ni `.env` ni les identifiants.
