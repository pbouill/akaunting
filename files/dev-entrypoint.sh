#!/bin/bash
set -e

# Akaunting Dev Container Entrypoint
# - Ensures node_modules is present
# - Starts npm run watch (auto-rebuilds assets)
# - Keeps container alive for VS Code

cd /workspace

# Install node dependencies if missing
if [ ! -d "node_modules" ] || [ ! -f "node_modules/.package-lock.json" ]; then
    echo "📦 Installing Node dependencies..."
    npm install
else
    echo "✓ Node dependencies already installed"
fi

# Start watcher in background, log output
npm run watch > /tmp/npm-watch.log 2>&1 &
WATCH_PID=$!
echo "Started npm run watch (PID $WATCH_PID)"

# Optionally: Start a shell for VS Code, or sleep forever
# (VS Code will attach to this shell)
exec bash
