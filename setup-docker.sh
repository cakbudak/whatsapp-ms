#!/bin/bash

# Quick Setup Script für WhatsApp Service mit Docker

echo "================================================"
echo " WhatsApp Service - Docker Installation"
echo "================================================"
echo ""

# Prüfe ob Docker installiert ist
if ! command -v docker &> /dev/null; then
    echo "❌ Docker ist nicht installiert!"
    echo "Bitte installieren Sie Docker: https://docs.docker.com/engine/install/"
    exit 1
fi

echo "✅ Docker ist installiert"
echo ""

# Prüfe ob .env existiert
if [ ! -f .env ]; then
    echo "⚠️  .env Datei nicht gefunden"
    if [ -f .env.docker ]; then
        echo "📝 Kopiere .env.docker zu .env..."
        cp .env.docker .env
        echo "✅ .env erstellt - bitte konfigurieren Sie die Werte!"
        echo ""
        echo "WICHTIG: Bearbeiten Sie jetzt die .env Datei:"
        echo "  nano .env"
        echo ""
        read -p "Drücken Sie Enter wenn die .env Datei konfiguriert ist..."
    else
        echo "❌ .env.docker nicht gefunden!"
        exit 1
    fi
fi

echo "📦 Baue Docker Images..."
docker compose build

echo ""
echo "🚀 Starte Container..."
docker compose up -d

echo ""
echo "⏳ Warte auf Datenbankverbindung..."
sleep 10

echo ""
echo "🔄 Führe Datenbank-Migrationen aus..."
docker compose exec -T app php bin/console doctrine:migrations:migrate --no-interaction

echo ""
echo "🧹 Räume Cache auf..."
docker compose exec -T app php bin/console cache:clear

echo ""
echo "================================================"
echo " ✅ Installation abgeschlossen!"
echo "================================================"
echo ""
echo "Der WhatsApp Service läuft jetzt auf:"
echo "  http://localhost"
echo ""
echo "Nützliche Befehle:"
echo "  ./docker.sh status    - Status anzeigen"
echo "  ./docker.sh logs      - Logs anzeigen"
echo "  ./docker.sh shell     - Shell öffnen"
echo "  ./docker.sh stop      - Service stoppen"
echo ""
echo "Weitere Informationen: siehe DOCKER_README.md"
echo ""
