#!/bin/bash
# Watches /workspace for changes and syncs to /app (shared volume for app container)
# This enables live-reload for PHP/Blade changes in the app container.

APP_CODE_DIR="/app"
WORKSPACE_DIR="/workspace"

# Sync function
sync_code() {
    rsync -a --delete \
        --exclude='node_modules' \
        --exclude='.git' \
        --exclude='.devcontainer' \
        "$WORKSPACE_DIR/" "$APP_CODE_DIR/"
}

echo "🔄 Starting file sync watcher..."
echo "   Source: $WORKSPACE_DIR"
echo "   Target: $APP_CODE_DIR"

# Initial sync
sync_code
echo "✓ Initial sync complete"

# Watch for changes and sync
# Using inotifywait to watch for file changes
inotifywait -m -r -e modify,create,delete,move \
    --exclude '(node_modules|\.git|\.devcontainer)' \
    "$WORKSPACE_DIR" 2>/dev/null | while read -r directory event file; do
    # Debounce: wait briefly for batch changes to complete
    sleep 0.5
    sync_code
done
