# Akaunting Development Container

This devcontainer setup provides a complete development environment for Akaunting with live code reloading.

## Architecture

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                         Development Environment                             │
├─────────────────────────────────────────────────────────────────────────────┤
│                                                                             │
│  ┌──────────────────────┐                ┌──────────────────────┐          │
│  │     dev container    │                │    app container     │          │
│  │  (VS Code connects)  │                │  (PHP/Apache web)    │          │
│  │                      │                │                      │          │
│  │  • Node.js 22        │                │  • PHP 8.3 + Apache  │   :8080  │
│  │  • PHP CLI           │                │  • Serves /var/www   │◄─────────│
│  │  • Composer          │                │                      │          │
│  │  • npm/artisan       │                │                      │          │
│  └─────────┬────────────┘                └──────────┬───────────┘          │
│            │                                        │                       │
│            │ bind mount                             │ bind mount            │
│            ▼                                        ▼                       │
│  ┌──────────────────────────────────────────────────────────────┐          │
│  │                     Host Source Code                          │          │
│  │                 (your project directory)                      │          │
│  └──────────────────────────────────────────────────────────────┘          │
│                                                                             │
│  ┌──────────────────────┐                                                  │
│  │    db container      │                                                  │
│  │   (MariaDB 11.4)     │   :3306                                         │
│  │  • Persistent volume │◄──────────                                       │
│  └──────────────────────┘                                                  │
│                                                                             │
│  node_modules → named volume (fast, isolated from host)                    │
│                                                                             │
└─────────────────────────────────────────────────────────────────────────────┘
```

Both `dev` and `app` containers bind-mount the same source code directory. Changes are instantly visible - no sync or rebuild needed.

## How It Works

### Compose Override Pattern

The dev container uses Docker Compose's override pattern to extend the production configuration:

```jsonc
// devcontainer.json
"dockerComposeFile": ["../docker-compose.yml", "dev.compose.yml"]
```

This means:
1. **Base** (`docker-compose.yml`) - Production config with secrets, healthchecks, etc.
2. **Override** (`dev.compose.yml`) - Adds `dev` service, overrides for local development

The override file only specifies what's **different** from production:
- Adds the `dev` container (VS Code connects here)
- Overrides container names to include `-dev` suffix
- Adds bind mounts for live code editing
- Exposes database port 3306
- Uses `runtime-base` stage instead of full `runtime`

### Secrets & Environment Variables

Secrets are managed through `.devcontainer/.env`, which Docker Compose reads automatically:

```dotenv
APP_KEY=base64:...
DB_PASSWORD=akaunting
MYSQL_ROOT_PASSWORD=root
```

The base compose defines secrets using `environment:` which reads from env vars:
```yaml
secrets:
  db_password:
    environment: DB_PASSWORD  # Reads from .env
```

Docker mounts these as files at `/run/secrets/*`, which the app reads via `*_FILE` env vars. This works identically in dev and production.


## Dev Container Entrypoint & Watcher

The dev container now uses a custom entrypoint script ([files/dev-entrypoint.sh](../files/dev-entrypoint.sh)) that:
- Ensures `node_modules` is always present (runs `npm install` if needed)
- Starts `npm run watch` automatically (auto-rebuilds assets on file changes)
- Keeps the container alive for VS Code

This guarantees that frontend assets are always rebuilt as you edit, and you never need to manually start the watcher.

Watcher logs are available at `/tmp/npm-watch.log` inside the dev container.

- **Instant code changes**: Bind mounts allow immediate PHP/Blade/Vue updates
- **Auto-compiling frontend**: `npm run watch` starts automatically when the container opens, and always runs `npm install` first to ensure dependencies are present
- **Database included**: MariaDB 11.4 with persistent storage
- **VS Code integration**: Pre-configured extensions, settings, and tasks
- **Isolated node_modules**: Docker named volume for fast, container-managed npm operations (not host-mounted)
- **Inherits from production**: Changes to base config apply to dev automatically

## Quick Start

1. Open the project in VS Code
2. When prompted, click **"Reopen in Container"** (or use Command Palette: `Dev Containers: Reopen in Container`)
3. Wait for containers to build and start
4. `npm install` and `npm run watch` start automatically in the background (see `/tmp/npm-watch.log`)
5. Access the application at `http://localhost:8080`

## Node Modules in Dev

> **Note:** `node_modules` is a Docker-managed named volume, not a host folder. This ensures fast, isolated npm operations inside the dev container. If you ever see missing dependencies, simply restart the container or run `npm install` inside the dev container.

## VS Code Tasks

The project includes pre-configured VS Code tasks (Terminal → Run Task):

| Task | Description |
|------|-------------|
| `npm: watch` | Auto-compiles assets on file changes (runs on folder open) |
| `npm: dev` | One-time frontend build |
| `npm: prod` | Production frontend build (minified) |
| `artisan: test` | Run PHPUnit tests |
| `artisan: migrate` | Run database migrations |
| `artisan: cache:clear` | Clear all caches (config, view, app) |

The `npm: watch` task runs automatically when you open the folder. Check the log at `/tmp/npm-watch.log` if needed.

## Default Credentials

- **Email**: `admin@akaunting.com`
- **Password**: `password`

## File Structure

```
.devcontainer/
├── .env                      # Dev secrets (DB passwords, APP_KEY)
├── dev.compose.yml           # Override for development (extends base)
├── devcontainer.json         # VS Code devcontainer configuration
├── post-create.sh            # Setup script (composer, npm, db setup)
└── README.md                 # This file

# Root directory
├── docker-compose.yml        # Base/production configuration
└── Dockerfile                # Multi-stage: builder → runtime-base → runtime
```

### Dockerfile Stages

| Stage | Purpose | Used By |
|-------|---------|---------|
| `builder` | Node.js + PHP CLI + Composer (dev tools) | Dev container |
| `build` | Installs deps and compiles assets | Production build |
| `runtime-base` | PHP/Apache without baked-in code | App container (dev) |
| `runtime` | Complete production image | Production deployment |

## Services

| Service | Container Name | Port | Description |
|---------|---------------|------|-------------|
| dev | akaunting-dev | - | VS Code connects here |
| app | akaunting-dev-app | 8080 | PHP/Apache web server |
| db | akaunting-dev-db | 3306 | MariaDB database |

## Running Without VS Code

You can run the development environment directly with Docker Compose:

```bash
# From project root
docker compose -f docker-compose.yml -f .devcontainer/dev.compose.yml \
  --env-file .devcontainer/.env up -d

# Access at http://localhost:8080
```

## Troubleshooting

### Port 8080 already in use

If you see "port is already allocated" errors:

```bash
# Find and stop containers using port 8080
docker ps --filter "publish=8080"
docker stop <container_name>

# Or kill all akaunting containers and try again
docker rm -f $(docker ps -aq --filter "name=akaunting")
```

### Database not ready

If you see database connection errors, wait a bit longer - the database healthcheck may take up to 60 seconds on first start.

### Permission issues

The container runs as root to avoid file ownership conflicts with the host. If you encounter permission issues with storage directories:

```bash
chmod -R 777 storage bootstrap/cache
```

### Frontend assets not updating

Check the npm watch logs:

```bash
cat /tmp/npm-watch.log
```

Or restart the watch process:

```bash
npm run watch
```

### Reinstall Akaunting

If you need to reset the installation:

```bash
php artisan install:refresh --admin-password=password
```

### Rebuild containers

If you change the Dockerfile or compose files:

```bash
# From VS Code: Command Palette → "Dev Containers: Rebuild Container"
# Or from terminal:
docker compose -f .devcontainer/dev.compose.yml build --no-cache
```

## Manual Commands

You can run these inside the container terminal:

```bash
# Install dependencies
composer install
npm install

# Run migrations
php artisan migrate

# Clear cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Generate IDE helpers
php artisan ide-helper:generate
php artisan ide-helper:models

# Build production assets
npm run production
```
