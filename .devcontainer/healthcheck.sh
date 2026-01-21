#!/bin/bash
# Healthcheck: Succeeds if wizard.min.js was updated in the last 2 minutes
JS_FILE="/workspace/public/js/wizard/wizard.min.js"
if [ ! -f "$JS_FILE" ]; then
  echo "Missing: $JS_FILE"
  exit 1
fi
AGE=$(($(date +%s) - $(stat -c %Y "$JS_FILE")))
if [ "$AGE" -lt 120 ]; then
  echo "wizard.min.js updated $AGE seconds ago: healthy"
  exit 0
else
  echo "wizard.min.js is stale ($AGE seconds old)"
  exit 1
fi
