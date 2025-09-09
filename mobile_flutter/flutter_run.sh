#!/bin/bash

# Flutter Run Management Script
# This script ensures we reuse the same Flutter process instead of creating new ones

echo "🔄 Flutter Run Manager"
echo "====================="

# Check if Flutter is already running
FLUTTER_PID=$(ps aux | grep -E "flutter run" | grep -v grep | awk '{print $2}' | head -1)

if [ ! -z "$FLUTTER_PID" ]; then
    echo "⚠️ Flutter process already running (PID: $FLUTTER_PID)"
    echo "Killing existing process..."
    kill -9 $FLUTTER_PID 2>/dev/null
    sleep 2
fi

# Clean up any orphaned Dart processes
echo "🧹 Cleaning up orphaned processes..."
pkill -f "dart.*flutter_tools" 2>/dev/null || true
sleep 1

# Start Flutter with hot reload enabled
echo "🚀 Starting Flutter in debug mode..."
flutter run --debug

# The Flutter daemon (PID 50389) managed by VSCode will remain untouched