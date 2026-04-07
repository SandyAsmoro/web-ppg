#!/bin/bash
# Script untuk update .env dengan Pusher credentials
# Usage: bash setup-pusher.sh

echo "================================"
echo "Setup Pusher WebSocket"
echo "================================"
echo ""

# Cek jika user sudah provide arguments
if [ $# -lt 4 ]; then
    echo "❌ Error: Pusher credentials tidak lengkap"
    echo ""
    echo "Usage:"
    echo "  bash setup-pusher.sh <APP_ID> <APP_KEY> <APP_SECRET> <CLUSTER>"
    echo ""
    echo "Contoh:"
    echo "  bash setup-pusher.sh 1234567 abcdef123456 secret123456 mt1"
    echo ""
    echo "Dapatkan credentials dari: https://dashboard.pusher.com/apps"
    exit 1
fi

APP_ID=$1
APP_KEY=$2
APP_SECRET=$3
CLUSTER=$4

# Backup .env
echo "📦 Backup .env ke .env.backup..."
cp .env .env.backup

# Update .env dengan Pusher credentials
echo "✍️  Updating .env dengan Pusher credentials..."

# Function untuk update atau add key dalam .env
update_env() {
    local key=$1
    local value=$2
    if grep -q "^${key}=" .env; then
        sed -i "s/^${key}=.*/${key}=${value}/" .env
        echo "  ✅ Updated: $key"
    else
        echo "${key}=${value}" >> .env
        echo "  ✅ Added: $key"
    fi
}

update_env "BROADCAST_CONNECTION" "pusher"
update_env "PUSHER_APP_ID" "$APP_ID"
update_env "PUSHER_APP_KEY" "$APP_KEY"
update_env "PUSHER_APP_SECRET" "$APP_SECRET"
update_env "PUSHER_APP_CLUSTER" "$CLUSTER"

echo ""
echo "✅ Setup selesai!"
echo ""
echo "Langkah selanjutnya:"
echo "1. npm install pusher-js"
echo "2. npm run dev"
echo "3. Buka aplikasi dan test WebSocket connection"
echo ""
echo "Backup .env tersimpan di: .env.backup"
