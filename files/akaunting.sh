#!/bin/bash -e
# Akaunting Entrypoint Script
# This script handles Docker secrets and the startup of Akaunting

set -e

# Function to read secret from file and export as environment variable
# Usage: read_secret "VAR_NAME" - checks for VAR_NAME_FILE and exports VAR_NAME
read_secret() {
    local env_var=$1
    local file_var="${env_var}_FILE"
    
    if [ -n "${!file_var}" ] && [ -f "${!file_var}" ]; then
        export "${env_var}=$(cat "${!file_var}")"
        # Unset the _FILE variable to avoid confusion
        unset "${file_var}"
    fi
}

# Function to check if Akaunting is already installed
is_akaunting_installed() {
    local env_file="/var/www/html/.env"
    
    # First check if .env exists and is a valid Laravel env file
    # (must have APP_KEY set - indicates proper Laravel configuration)
    if [ ! -f "$env_file" ]; then
        echo "⚠️  No .env file found" >&2
        return 1  # Not installed
    fi
    
    # Check if it's a proper Laravel .env (has required Laravel variables)
    if ! grep -q "^APP_KEY=" "$env_file" 2>/dev/null; then
        echo "⚠️  .env exists but missing APP_KEY (not a valid Laravel .env)" >&2
        return 1  # Not installed
    fi
    
    # Check if APP_INSTALLED=true
    if grep -q "^APP_INSTALLED=true" "$env_file" 2>/dev/null; then
        echo "✓ Akaunting is already installed (APP_INSTALLED=true)." >&2
        return 0  # Installed
    fi
    
    return 1  # Not installed
}

# Read Docker secrets from files and export as environment variables
# Always read secrets first so they're available for setup
read_secret "DB_PASSWORD"
read_secret "ADMIN_PASSWORD"
read_secret "APP_KEY"

# Determine whether to run setup
if [ -z "${AKAUNTING_SETUP:-}" ]; then
    if is_akaunting_installed; then
        # Already installed, don't run setup
        echo "skipping setup..." >&2
        export AKAUNTING_SETUP="false"
    elif [ -n "${DB_HOST:-}" ] && [ -n "${DB_NAME:-}" ] && [ -n "${DB_USERNAME:-}" ] && [ -n "${DB_PASSWORD:-}" ]; then
        # Not installed and we have database credentials, auto-trigger setup
        export AKAUNTING_SETUP="true"
        echo "✓ Setup detected: Akaunting not installed, triggering setup (AKAUNTING_SETUP=true)" >&2
        echo "  Database: ${DB_USERNAME}@${DB_HOST}:${DB_PORT:-3306}/${DB_NAME}" >&2
    else
        # Debug: Log why setup wasn't triggered
        echo "⚠️  Setup not triggered. Missing variables:" >&2
        [ -z "${DB_HOST:-}" ] && echo "  - DB_HOST" >&2
        [ -z "${DB_NAME:-}" ] && echo "  - DB_NAME" >&2
        [ -z "${DB_USERNAME:-}" ] && echo "  - DB_USERNAME" >&2
        [ -z "${DB_PASSWORD:-}" ] && echo "  - DB_PASSWORD" >&2
        export AKAUNTING_SETUP="false"
    fi
else
    echo "ℹ️  AKAUNTING_SETUP explicitly set to: ${AKAUNTING_SETUP}" >&2
fi

echo "📋 Final configuration: AKAUNTING_SETUP=${AKAUNTING_SETUP:-<not set>}" >&2

# Function to wait for database
wait_for_db() {
    local host=${DB_HOST:-localhost}
    local port=${DB_PORT:-3306}
    local max_attempts=30
    local attempt=0
    
    echo "Waiting for database at ${host}:${port}..."
    while ! nc -z ${host} ${port} 2>/dev/null; do
        attempt=$((attempt + 1))
        if [ $attempt -ge $max_attempts ]; then
            echo "Database not available after ${max_attempts} attempts"
            exit 1
        fi
        sleep 2
    done
    echo "Database is ready"
}

# Function to setup Akaunting
setup_akaunting() {
    if [ "${AKAUNTING_SETUP:-false}" != "true" ]; then
        return 0
    fi
    
    echo "Setting up Akaunting..."
    
    # Wait for database
    wait_for_db
    
    # Build optional arguments
    local prefix_arg=""
    if [ -n "${DB_PREFIX:-}" ]; then
        prefix_arg="--db-prefix=${DB_PREFIX}"
    fi
    
    # Run installation
    php artisan install \
        --db-host=${DB_HOST:-localhost} \
        --db-port=${DB_PORT:-3306} \
        --db-name=${DB_NAME:-akaunting} \
        --db-username=${DB_USERNAME:-root} \
        --db-password=${DB_PASSWORD} \
        ${prefix_arg} \
        --admin-email=${ADMIN_EMAIL:-admin@example.com} \
        --admin-password=${ADMIN_PASSWORD:-password} \
        --company-name="${COMPANY_NAME:-My Company}" \
        --company-email=${COMPANY_EMAIL:-company@example.com} \
        --locale=${LOCALE:-en-US} \
        --no-interaction || true
}

# Function to install all bundled modules for a company
install_modules() {
    local company_id=${1:-2}
    local locale=${LOCALE:-en-US}
    
    echo "📦 Installing bundled modules for company ${company_id}..." >&2
    
    # Get list of module aliases from modules directory
    for module_dir in /var/www/html/modules/*/; do
        if [ -f "${module_dir}module.json" ]; then
            # Extract alias from module.json
            local alias=$(php -r "echo json_decode(file_get_contents('${module_dir}module.json'))->alias ?? '';")
            if [ -n "$alias" ]; then
                echo "  Installing module: ${alias}" >&2
                php artisan module:install "${alias}" "${company_id}" "${locale}" 2>/dev/null || echo "    ⚠️  Failed or already installed: ${alias}" >&2
            fi
        fi
    done
    
    echo "✓ Module installation complete" >&2
}

# Handle different commands
case "${1:-}" in
    --start)
        # Ensure required directories exist
        echo "📁 Ensuring required directories exist..." >&2
        mkdir -p /var/www/html/storage/framework/{sessions,views,cache}
        mkdir -p /var/www/html/storage/app/{public,uploads}
        mkdir -p /var/www/html/bootstrap/cache
        
        # Create storage symlink if it doesn't exist
        if [ ! -L /var/www/html/public/storage ]; then
            echo "🔗 Creating storage symlink..." >&2
            ln -sf /var/www/html/storage/app/public /var/www/html/public/storage
        fi
        
        # Setup if needed
        setup_akaunting
        
        # Install bundled modules if this was a fresh install
        if [ "${AKAUNTING_SETUP:-false}" = "true" ]; then
            # Get the company ID that was just created (usually 1, but could vary)
            local company_id=$(php artisan tinker --execute="echo \\App\\Models\\Common\\Company::first()->id ?? 1;" 2>/dev/null | tail -1)
            install_modules "${company_id:-1}"
        fi
        
        # Set permissions on writable files/directories
        # This ensures www-data can write to .env and storage during web install
        # Note: With bind mounts, www-data (UID 1000) matches host user for seamless dev
        chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
        chmod -R 755 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true
        # Ensure .env is writable by www-data (created by artisan install or web installer)
        if [ -f /var/www/html/.env ]; then
            chown www-data:www-data /var/www/html/.env 2>/dev/null || true
            chmod 664 /var/www/html/.env 2>/dev/null || true
        fi
        
        echo "🚀 Starting Apache..." >&2
        # Start Apache
        exec apache2-foreground
        ;;
    --setup)
        setup_akaunting
        ;;
    *)
        exec "$@"
        ;;
esac

