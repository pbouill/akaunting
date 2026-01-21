#!/bin/bash

set -e

echo "🚀 Setting up Akaunting development environment..."

# Install PHP dependencies (including dev dependencies)
if [ ! -d "vendor" ] || [ ! -f "vendor/autoload.php" ]; then
    echo "📦 Installing Composer dependencies..."
    composer install
else
    echo "✓ Composer dependencies already installed"
fi

# Install Node dependencies
if [ ! -d "node_modules" ] || [ ! -f "node_modules/.package-lock.json" ]; then
    echo "📦 Installing Node dependencies..."
    npm install
else
    echo "✓ Node dependencies already installed"
fi

# Build frontend assets (only if not already built)
if [ ! -f "public/js/manifest.js" ] || [ ! -f "public/mix-manifest.json" ]; then
    echo "🔨 Building frontend assets (this may take a few minutes on first run)..."
    npm run dev
    echo "✓ Frontend assets built"
else
    echo "✓ Frontend assets already built"
fi



# Ensure required directories exist
echo "📁 Ensuring required directories exist..."
mkdir -p storage/framework/{sessions,views,cache}
mkdir -p storage/app/{public,uploads}
mkdir -p bootstrap/cache

# Set permissions (only on writable directories, not entire codebase)
echo "🔐 Setting permissions on writable directories..."
chmod -R 777 storage 2>/dev/null || true
chmod -R 777 bootstrap/cache 2>/dev/null || true

# Create storage symlink if it doesn't exist
if [ ! -L public/storage ]; then
    echo "🔗 Creating storage symlink..."
    php artisan storage:link 2>/dev/null || ln -sf ../storage/app/public public/storage
fi

# Setup .env file for Laravel
# We don't symlink to .devcontainer/.env because artisan install would overwrite secrets.
# Instead, check if we need to create/update .env
if [ -L .env ]; then
    echo "⚠️  Removing .env symlink (artisan install needs a real file)"
    rm .env
fi

if [ -f .env ] && grep -q "^APP_INSTALLED=true" .env 2>/dev/null; then
    echo "✓ .env file exists and shows APP_INSTALLED=true"
elif [ -f .env.example ]; then
    echo "📝 Creating .env from .env.example..."
    cp .env.example .env
    # Use APP_KEY from environment (set in docker-compose)
    if [ -n "$APP_KEY" ]; then
        sed -i "s|^APP_KEY=.*|APP_KEY=$APP_KEY|" .env
    fi
    # Override with dev settings
    sed -i 's/^APP_ENV=.*/APP_ENV=local/' .env
    sed -i 's/^APP_DEBUG=.*/APP_DEBUG=true/' .env
    sed -i 's|^APP_URL=.*|APP_URL=http://localhost:8080|' .env
    sed -i 's/^DB_HOST=.*/DB_HOST=db/' .env
    sed -i 's/^DB_DATABASE=.*/DB_DATABASE=akaunting/' .env
    sed -i 's/^DB_USERNAME=.*/DB_USERNAME=akaunting/' .env
    sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD=akaunting/' .env
    echo "✓ Created .env with development settings"
else
    echo "⚠️  No .env.example found - artisan install will create .env"
fi

# Verify APP_KEY is set in environment
if [ -z "$APP_KEY" ]; then
    echo "⚠️  APP_KEY not set in environment!"
    echo "   Generate one with: php artisan key:generate --show"
    echo "   Then add it to .devcontainer/.env"
    exit 1
else
    echo "✓ APP_KEY is set in environment"
fi

# Wait for database to be ready
echo "⏳ Waiting for database to be ready..."
max_attempts=30
attempt=0
until php artisan migrate:status > /dev/null 2>&1; do
    attempt=$((attempt + 1))
    if [ $attempt -ge $max_attempts ]; then
        echo "⚠️  Database not ready after $max_attempts attempts. You may need to run installation manually."
        exit 1
    fi
    echo "  Attempt $attempt/$max_attempts..."
    sleep 2
done

echo "✓ Database is ready"

# Check if Akaunting is already installed
if [ -f .env ] && grep -q "^APP_INSTALLED=true" .env 2>/dev/null; then
    echo "✓ Akaunting is already installed (APP_INSTALLED=true in .env)"
else
    echo "📥 Installing Akaunting..."
    if php artisan install \
        --db-host=db \
        --db-port=3306 \
        --db-name=akaunting \
        --db-username=akaunting \
        --db-password=akaunting \
        --admin-email=admin@akaunting.com \
        --admin-password=password \
        --company-name="Development Company" \
        --company-email=company@akaunting.com \
        --locale=en-US \
        --no-interaction; then
        # Mark as installed to prevent auto-setup on container restart
        if [ -f .env ]; then
            if grep -q "^APP_INSTALLED=" .env; then
                sed -i 's/^APP_INSTALLED=.*/APP_INSTALLED=true/' .env
            else
                echo "APP_INSTALLED=true" >> .env
            fi
        fi
        echo "✓ Installation completed successfully"
    else
        echo "⚠️  Installation may have failed. Check the logs above."
    fi
fi

# Start npm watch in background for auto-rebuilding frontend assets
echo ""
echo "👀 Starting npm watch for auto-rebuilding frontend assets..."
nohup npm run watch > /tmp/npm-watch.log 2>&1 &
echo "   (logs available at /tmp/npm-watch.log)"

echo ""
echo "✅ Development environment setup complete!"
echo ""
echo "🌐 Access the application at: http://localhost:8080"
echo "👤 Admin credentials:"
echo "   Email: admin@akaunting.com"
echo "   Password: password"
echo ""
echo "💡 Frontend assets are being watched and will auto-recompile on changes"
echo "💡 PHP/Blade changes are live immediately (no rebuild needed)"
echo "💡 Run 'npm run watch' manually if you need to restart the watcher"

