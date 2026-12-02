# GestionBibliotheque

Application Symfony 7.4 de gestion d'une bibliothèque (livres, auteurs, éditeurs, catégories).

## Prérequis

- PHP >= 8.2 (extensions `ctype`, `iconv`, `pdo_mysql` ou `pdo_sqlite`)
- Composer
- MySQL/MariaDB (ou SQLite pour un démarrage sans serveur)

## Installation

```bash
composer install
```

## Base de données

La configuration **versionnée** (`.env`) utilise MySQL :

```
DATABASE_URL="mysql://root:@127.0.0.1:3306/gestion_bibliotheque?serverVersion=8.0.32&charset=utf8mb4"
```

Démarrez MySQL (par exemple le module MySQL de XAMPP), créez la base `gestion_bibliotheque`, puis :

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
```

> Sur cette machine, un fichier `.env.local` (non versionné) surcharge `DATABASE_URL`
> avec une base SQLite `var/runtime-check.db` afin que l'application fonctionne même
> lorsque MySQL n'est pas démarré. Supprimez ce fichier pour repasser à MySQL.

Avec SQLite, initialisez le schéma ainsi :

```bash
php bin/console doctrine:schema:create
```

## Lancement

Le serveur PHP intégré (`php -S`) ne traite qu'une requête à la fois : avec Symfony,
les nombreux assets et la barre de debug attendent chacun leur tour, ce qui donne
l'impression que la page « bloque ». Utilisez plutôt le serveur local Symfony :

```bash
symfony serve --no-tls --port=8000
```

Ouvrez ensuite <http://127.0.0.1:8000/>.

### Assets et performances

En développement, les assets sont compilés une fois dans `public/assets` et servis
directement par le serveur (`framework.asset_mapper.server: false`). C'est beaucoup plus
rapide que de faire passer chaque CSS/JS par le kernel Symfony.

Après une modification dans `assets/` (CSS, JS, icônes), reconstruisez-les :

```powershell
Remove-Item -Recurse -Force public/assets
php bin/console asset-map:compile
```

OPcache est activé et Xdebug est désactivé dans `C:\xampp\php\php.ini` (sauvegarde :
`php.ini.bak-opencode`). Pour déboguer ponctuellement avec Xdebug, lancez le serveur avec
`$env:XDEBUG_MODE='debug'` avant `symfony serve`.

## Front-end (Bootstrap 5 + Bootstrap Icons)

Le projet utilise **AssetMapper** : aucun npm, ni Webpack n'est nécessaire.

```bash
php bin/console importmap:require bootstrap
php bin/console importmap:require bootstrap/dist/js/bootstrap.bundle.min.js
php bin/console importmap:require bootstrap-icons/font/bootstrap-icons.css
```

Les fichiers concernés :

- `importmap.php` : registre des paquets (Bootstrap, Popper, CSS et JS bundle, icônes) ;
- `assets/app.js` : importe le CSS Bootstrap, le CSS des icônes et le JS bundle avant `assets/styles/app.css` ;
- `config/packages/twig.yaml` : active le thème de formulaires `bootstrap_5_layout.html.twig` ;
- `templates/base.html.twig` : navbar (avec menu déroulant), alertes et conteneur Bootstrap ;
- `templates/*/index.html.twig`, `show.html.twig`, `_form.html.twig` : tables, boutons et cartes Bootstrap.

Pour vérifier les assets : `php bin/console debug:asset-map bootstrap`.
En production, compiler les assets avec `php bin/console asset-map:compile`.

## Vérifications

```bash
composer validate --no-check-publish
php bin/console lint:container
php bin/console lint:twig templates
php bin/console lint:yaml config
php bin/console doctrine:schema:validate
php bin/phpunit
```

## Fonctionnalités

- CRUD complet pour `/livre`, `/auteur`, `/editeur` et `/categorie`
- Interface Bootstrap 5 responsive (navbar, cartes, tables, boutons, alertes, icônes)
- Page d'accueil avec navigation
- Validation des formulaires côté serveur
- Protection contre la suppression d'un éditeur ou d'une catégorie encore utilisés par des livres
- Tests fonctionnels de fumée dans `tests/Controller/ApplicationTest.php`

## Agent IA d'analyse du catalogue (proposition 3)

L'application intègre l'**agent d'analyse du catalogue** : il répond en langage naturel aux
questions sur la répartition des livres par catégorie, les éditeurs et auteurs les plus
représentés, les statistiques globales et les catégories peu couvertes.

### Fonctionnement

- `src/AI/CatalogTool.php` expose cinq outils annotés `#[AsTool]` qui interrogent directement
  Doctrine. Le LLM ne calcule pas les chiffres : il choisit l'outil adapté et met en forme le
  résultat réel de la base.
- `src/AI/CatalogueAssistant.php` construit le fil de messages (historique inclus) et appelle
  l'agent configuré via `symfony/ai-bundle`.
- `src/Controller/CatalogueAssistantController.php` + `templates/catalogue_assistant/index.html.twig`
  fournissent l'interface web `/catalogue/assistant` (réservée aux utilisateurs connectés,
  avec historique de conversation en session et protection CSRF).
- `src/Command/CatalogAskCommand.php` permet de poser une question depuis le terminal.

### Configuration

L'agent est déclaré dans `config/packages/ai.yaml` (bundle `symfony/ai-bundle`). Variables lues
depuis `.env` / `.env.local` :

| Variable | Rôle | Valeur par défaut |
| --- | --- | --- |
| `AI_BASE_URL` | URL de base compatible OpenAI | `https://api.groq.com/openai` |
| `AI_API_KEY` | Clé API du fournisseur | vide |
| `AI_MODEL` | Modèle utilisé | `openai/gpt-oss-120b` |
| `OLLAMA_HOST` | Endpoint Ollama (si utilisé) | `http://localhost:11434` |

Par défaut, la plateforme active est `ai.platform.generic.groq` (API compatible OpenAI).
Pour utiliser OpenAI, renseignez `AI_BASE_URL=https://api.openai.com`, `AI_MODEL=gpt-4o-mini`
et `AI_API_KEY`. Pour Ollama, remplacez la plateforme de l'agent par `ai.platform.ollama`
dans `config/packages/ai.yaml` et adaptez `AI_MODEL`.

> La clé API ne doit jamais être versionnée : placez-la dans `.env.local` (ignoré par Git).

### Utilisation

Interface web : <http://127.0.0.1:8000/catalogue/assistant> (après connexion).

En console :

```bash
php bin/console app:catalog:ask "Quelle est la répartition des livres par catégorie ?"
php bin/console app:catalog:ask "Quels sont les éditeurs les plus représentés ?"
php bin/console app:catalog:ask "Quelles catégories sont peu couvertes avec un seuil de 2 ?"
```

Les tests vérifient l'accès à la page, la protection par authentification et le calcul des
statistiques par les outils (`php bin/phpunit`).

