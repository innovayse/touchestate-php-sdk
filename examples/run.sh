#!/bin/bash

# TouchEstate SDK - Example Runner
# Loads .env and runs standalone.php

set -e

cd "$(dirname "$0")"

# Load .env file
if [ -f .env ]; then
    echo "✓ Loading .env file..."
    export $(grep -v '^#' .env | xargs)
else
    echo "⚠ No .env file found"
    echo "  Copy .env.example to .env and configure your credentials"
    echo ""
    echo "  cp .env.example .env"
    echo "  nano .env"
    exit 1
fi

# Check credentials
if [ -z "$TOUCHESTATE_PUBLIC_KEY" ] || [ -z "$TOUCHESTATE_SECRET_KEY" ]; then
    echo "❌ Missing API credentials in .env file"
    exit 1
fi

if [ "$TOUCHESTATE_PUBLIC_KEY" = "pk_live_your_public_key_here" ]; then
    echo "❌ Please configure your actual API credentials in .env file"
    exit 1
fi

# Display config
echo ""
echo "🔑 Configuration:"
echo "   Public Key: ${TOUCHESTATE_PUBLIC_KEY:0:20}..."
echo "   Secret Key: ${TOUCHESTATE_SECRET_KEY:0:20}..."
echo "   Base URL: ${TOUCHESTATE_BASE_URL:-http://localhost:5100}"
echo ""
echo "$(printf '─%.0s' {1..50})"
echo ""

# Run example
php php/standalone.php
