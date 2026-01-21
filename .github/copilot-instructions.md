## Devcontainer Frontend Workflow (Vue/JS/CSS)

**Live asset rebuilds and validation:**

- The dev container uses a custom entrypoint (`files/dev-entrypoint.sh`) that always runs `npm install` (if needed) and starts `npm run watch` automatically.
- All frontend changes (Vue, JS, CSS) are instantly rebuilt by the watcher—no manual build required.
- The watcher log is available at `/tmp/npm-watch.log` inside the dev container.
- A healthcheck (`.devcontainer/healthcheck.sh`) ensures that `wizard.min.js` is being updated regularly. You can check container health with:
  ```bash
  docker compose -f docker-compose.yml -f .devcontainer/dev.compose.yml --env-file .devcontainer/.env ps
  ```
  (dev container should show as "healthy")

**Recommended workflow:**

1. Open the project in VS Code and "Reopen in Container".
2. Make changes to any Vue/JS/CSS file.
3. The watcher will auto-rebuild assets. Check `/tmp/npm-watch.log` for output if needed.
4. Refresh your browser to see changes. If you suspect a stale build, check the timestamp of `public/js/wizard/wizard.min.js`.
5. If the watcher or healthcheck fails, restart the dev container.

**Troubleshooting:**
- If you see a permissions error on `dev-entrypoint.sh`, ensure it is executable on your host: `chmod +x files/dev-entrypoint.sh`
- If assets are not rebuilding, check `/tmp/npm-watch.log` and container health.
# Akaunting Development Guidelines

## Workflow Preferences

- **Capture side tasks**: When discovering bugs, optimizations, or improvements during development, ask if they should be added to `TODO.md` before moving on
- **DRY configuration**: Never duplicate values in dev.compose.yml that exist in base docker-compose.yml - use compose override pattern
- **Consistent commands**: Use `--env-file .devcontainer/.env` flag with docker compose commands
- **Change proposal & validation workflow**: For any troubleshooting or code changes, follow this process:
  1. **Propose** — Create a short TODO-style plan describing the steps, files to change, and tests/validation to run.
  2. **Confirm** — Wait for user approval before making changes. When confirming, the Copilot should ask whether the change should be implemented on a new branch (recommended naming: `dev-<short-description>`) or the current working branch. Copilot should also ask if impacted files should be committed to that branch after validation and acceptance.

  **CRITICAL**: Copilot **must never** create commits or push changes without explicit user approval. No commits or pushes should be made during investigation or before the final validation step has completed successfully. Only after the user confirms the fix and the validation results are accepted should Copilot squash or create the final commit and push it to the selected branch.

  3. **Implement** — Apply the change in a focused, reviewable commit/patch on the selected branch.
  4. **Validate** — Run appropriate validations (unit tests, integration tests, devcontainer rebuild, watcher/healthcheck checks, and any manual verification steps) and capture results.
  5. **Report & Iterate** — Summarize validation results. If validation fails, propose a remediation plan and repeat the loop until resolved.

  - **Automatic iteration**: Iteration **may continue automatically** without user intervention provided the original approach and plan have not substantially changed. Each automatic attempt must include a short summary explaining why the previous attempt failed and what was changed for the next attempt.
  - If the plan **does change substantially**, update the proposed plan and obtain user confirmation before continuing.

  Copilot (and contributors) should always follow these steps when modifying devcontainer/watcher/healthcheck behavior so changes are verified and reproducible.

## Architecture Overview

Akaunting is a **Laravel 10** accounting application with a modular architecture using the `akaunting/laravel-module` package. The codebase follows a **Command/Job pattern** for business logic.

### Core Concepts

- **Multi-tenancy**: All models extend `App\Abstracts\Model` which applies `App\Scopes\Company` globally - every query is automatically scoped to `company_id`
- **Modular system**: Apps/modules live in `modules/` with their own MVC structure (see `modules/OfflinePayments/` as reference)
- **Document abstraction**: Invoices and Bills share the `Document` model with `type` differentiation (`Document::INVOICE_TYPE`, `Document::BILL_TYPE`)

### Key Patterns

**Job-based business logic** - Controllers dispatch Jobs, never contain business logic directly:
```php
// Controller method
$response = $this->ajaxDispatch(new CreateDocument($request));

// Jobs implement interfaces: ShouldCreate, ShouldUpdate, ShouldDelete
class CreateDocument extends Job implements HasOwner, HasSource, ShouldCreate
```

**Abstract base classes** - Always extend project abstracts:
- Controllers: `App\Abstracts\Http\Controller`
- Models: `App\Abstracts\Model`
- Jobs: `App\Abstracts\Job`
- Form components: `App\Abstracts\View\Components\Form`

**Event-driven architecture** - Jobs fire events for extensibility:
```php
event(new DocumentCreating($this->request));
// ... create logic
event(new DocumentCreated($this->model, $this->request));
```

## Directory Structure

| Path | Purpose |
|------|---------|
| `app/Jobs/` | Business logic (Create/Update/Delete operations) |
| `app/Abstracts/` | Base classes - extend these, don't modify |
| `app/Scopes/` | Global query scopes (Company, Document, Category) |
| `app/Traits/` | Shared functionality (Jobs, Documents, Currencies) |
| `modules/` | Installable apps with isolated MVC structure |
| `overrides/` | Vendor class overrides via composer autoload |
| `resources/views/components/` | Blade components with matching `app/View/Components/` |

## Module Development

Modules follow this structure (see `modules/OfflinePayments/`):
```
modules/ModuleName/
├── module.json          # Module metadata and providers
├── Providers/           # Event.php, Main.php
├── Http/Controllers/    # Namespaced as Modules\ModuleName\Http\Controllers
├── Routes/              # admin.php, portal.php
├── Resources/views/     # Blade templates
└── Tests/               # Included in PHPUnit testsuites
```

Register routes using macros: `Route::admin()`, `Route::portal()`, `Route::api()`

## Testing

```bash
# Run all tests (uses SQLite :memory:)
php artisan test

# Run specific suite
php artisan test --testsuite=Feature

# Module tests are auto-discovered from modules/**/Tests/
```

Tests extend `Tests\Feature\FeatureTestCase` which provides:
- `$this->loginAs()` - Authenticate and set company context
- `$this->dispatch(new SomeJob(...))` - Execute jobs directly
- `$this->assertFlashLevel('success')` - Check flash messages

## Frontend

- **Vue 2.7** with Laravel Mix for asset compilation
- **Tailwind CSS 3** for styling
- **Livewire 3** for reactive components (see `resources/views/livewire/`)
- **Element UI** for form components

```bash
npm install && npm run dev   # Development build
npm run prod                 # Production build
```

## Development Setup

### Using Dev Containers (Recommended)

The project includes a complete Docker-based development environment:

```bash
# 1. Open in VS Code and click "Reopen in Container"
# 2. Wait for setup to complete
# 3. Access at http://localhost:8080
```

**Starting manually (without VS Code Dev Containers):**
```bash
# Start the dev environment
docker compose -f docker-compose.yml -f .devcontainer/dev.compose.yml --env-file .devcontainer/.env up -d

# View logs
docker compose -f docker-compose.yml -f .devcontainer/dev.compose.yml logs -f app

# Stop the environment
docker compose -f docker-compose.yml -f .devcontainer/dev.compose.yml down

# Rebuild after Dockerfile changes
docker compose -f docker-compose.yml -f .devcontainer/dev.compose.yml --env-file .devcontainer/.env build --no-cache
```

**Dev Container Architecture:**
- **dev**: VS Code connects here (Node.js 22 + PHP CLI + Composer)
- **app**: PHP 8.3/Apache serving the web app on port 8080
- **db**: MariaDB 11.4 on port 3306

Both `dev` and `app` containers bind-mount the same source code - changes are instant.

**Compose Override Pattern (DRY Principle):**
The dev container extends the production `docker-compose.yml`:
```jsonc
// .devcontainer/devcontainer.json
"dockerComposeFile": ["../docker-compose.yml", "dev.compose.yml"]
```

The override file (`.devcontainer/dev.compose.yml`) only specifies **differences from base** - never duplicate configuration that already exists in `docker-compose.yml`:
- Adds the `dev` container for VS Code
- Adds bind mounts for live code editing
- Overrides build target to `runtime-base` (no baked-in code)
- Exposes database port 3306
- Sets dev-specific env vars (`APP_ENV=local`, `APP_DEBUG=true`)

**DRY Guidelines for dev.compose.yml:**
- Environment variables defined in base (DB_*, ADMIN_*, LOCALE, etc.) are inherited automatically
- Only add overrides for dev-specific values (APP_ENV, APP_DEBUG, APP_URL)
- Use explicit bind mounts to override named volumes when local files should take precedence (e.g., modules/)

**Key files:**
- `.devcontainer/devcontainer.json` - VS Code configuration
- `.devcontainer/dev.compose.yml` - Development overrides
- `.devcontainer/.env` - Secrets (auto-read by Docker Compose)
- `.devcontainer/post-create.sh` - Initial setup script
- `docker-compose.yml` - Base/production configuration
- `Dockerfile` - Multi-stage build (builder → runtime-base → runtime)

**Dockerfile stages:**
- `builder` - Dev tools (used by dev container)
- `runtime-base` - PHP/Apache without code (used by app container in dev)
- `runtime` - Complete production image with baked-in code

### Manual Setup

```bash
# Install dependencies
composer install && npm install && npm run dev

# Initial setup (creates admin user and company)
php artisan install --db-name="akaunting" --db-username="root" --db-password="pass" \
  --admin-email="admin@company.com" --admin-password="123456"

# Generate sample data
php artisan sample-data:seed

# IDE helpers (auto-runs on composer install)
php artisan ide-helper:generate
```

## Key Conventions

- **PSR coding standards** - Follow existing code style
- Use `company_id()` and `user_id()` helpers (defined in `app/Utilities/helpers.php`)
- Translations: `trans_choice('general.invoices', 1)` for singular/plural
- Route parameters always include `{company_id}` prefix for admin routes
- Middleware stacks: `date.format`, `money`, `dropzone`, `import` for document routes
