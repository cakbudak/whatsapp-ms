# WhatsApp Service - Docker & Traefik Setup

## ✅ Installation abgeschlossen!

Der WhatsApp-Dienst läuft jetzt erfolgreich mit Docker und ist über Traefik erreichbar.

## 📊 Service-Status

**Container:**
- ✅ `whatsapp_app` - PHP 8.4-FPM + Supervisor
- ✅ `whatsapp_nginx` - Nginx Webserver
- ✅ `whatsapp_db` - MariaDB 10.6

**Prozesse im App-Container:**
- ✅ PHP-FPM (Port 9000)
- ✅ Messenger Worker #1 (async Queue)
- ✅ Messenger Worker #2 (async Queue)
- ✅ Supervisor (Prozess-Management)

**Traefik Integration:**
- ✅ Domain: `whatsapp.example.com`
- ✅ HTTPS mit automatischen Let's Encrypt Zertifikaten
- ✅ Routing über Traefik's `websecure` Entrypoint

## 🌐 Zugriff

Die API ist erreichbar unter:
```
https://whatsapp.example.com
```

**API Endpoints:**
- `GET /v1/messages` - Nachrichten abrufen
- `POST /v1/messages/send` - Nachricht senden
- `GET /v1/conversations` - Konversationen abrufen
- `GET /v1/contacts` - Kontakte abrufen
- Webhook: `POST /webhook` - WhatsApp Business Webhooks

Siehe `API_DOCUMENTATION.md` für vollständige API-Referenz.

## 🔧 Verwaltungs-Befehle

### Container-Verwaltung

```bash
# Service starten
./docker.sh start

# Service stoppen
./docker.sh stop

# Service neu starten
./docker.sh restart

# Container-Status anzeigen
./docker.sh status
docker compose ps

# Logs anzeigen
./docker.sh logs
docker compose logs -f app
docker compose logs -f nginx
docker compose logs -f db
```

### Symfony Console

```bash
# Symfony Befehl ausführen
./docker.sh console cache:clear
./docker.sh console doctrine:migrations:status

# Direkt mit docker compose
docker compose exec app php bin/console cache:clear
docker compose exec app php bin/console messenger:stats
```

### Messenger Worker

```bash
# Worker-Logs anzeigen
docker compose exec app tail -f /var/log/supervisor/messenger_*.log

# Worker neu starten
docker compose restart app

# Messenger-Queue Status
docker compose exec app php bin/console messenger:stats
```

### Datenbank

```bash
# MySQL Shell öffnen
docker compose exec db mysql -u whatsapp -pchange_me whatsapp

# Datenbank-Backup erstellen
docker compose exec db mysqldump -u whatsapp -pchange_me whatsapp > backup_$(date +%Y%m%d).sql

# Backup wiederherstellen
docker compose exec -T db mysql -u whatsapp -pchange_me whatsapp < backup.sql

# Migrationen ausführen
docker compose exec app php bin/console doctrine:migrations:migrate
```

## 📝 Wichtige Dateien

### Docker-Konfiguration
- `Dockerfile` - PHP 8.4-FPM Image mit allen Extensions
- `docker-compose.yml` - Service-Definitionen mit Traefik-Integration
- `docker/nginx.conf` - Nginx Konfiguration
- `docker/supervisord.conf` - Supervisor-Konfiguration für Messenger-Worker
- `docker/php.ini` - PHP-Konfiguration

### Anwendungs-Konfiguration
- `.env` - Umgebungsvariablen (DATABASE_URL, WhatsApp API Credentials)
- `config/packages/doctrine.yaml` - Datenbank-Konfiguration
- `config/packages/messenger.yaml` - Message Queue Konfiguration

### Verwaltungs-Skripte
- `docker.sh` - Haupt-Management-Skript
- `setup-docker.sh` - Erstmalige Einrichtung

## 🔒 Sicherheit

### Credentials
Die folgenden Credentials sind konfiguriert:

**Datenbank:**
- User: `whatsapp`
- Password: `change_me` (in Produktion ändern!)
- Database: `whatsapp`
- Root Password: `change_me_root`

**WICHTIG:** Ändern Sie die Passwörter in der `.env` Datei für Produktionsumgebungen!

### Ports
Keine Ports sind direkt exponiert - alles läuft über Traefik:
- Nginx: nur im internen `internal` Netzwerk
- MariaDB: nur im internen `internal` Netzwerk
- PHP-FPM: nur im internen `internal` Netzwerk

Traefik routet den Traffic über das `proxy` Netzwerk.

## 🐛 Troubleshooting

### Container starten nicht
```bash
# Logs prüfen
docker compose logs app

# Container neu bauen
docker compose build --no-cache
docker compose up -d
```

### Messenger Worker crashen
```bash
# Worker-Logs prüfen
docker compose exec app tail -f /var/log/supervisor/messenger_00_error.log
docker compose exec app tail -f /var/log/supervisor/messenger_01_error.log

# Berechtigungen prüfen
docker compose exec app ls -la /var/www/var/log

# Worker neu starten
docker compose restart app
```

### Datenbank-Verbindungsprobleme
```bash
# DATABASE_URL prüfen
docker compose exec app php -r 'echo getenv("DATABASE_URL") . "\n";'

# Datenbank-Verbindung testen
docker compose exec app php bin/console dbal:run-sql "SELECT 1"

# Datenbank-Container prüfen
docker compose logs db
```

### Cache-Probleme
```bash
# Cache leeren
docker compose exec app php bin/console cache:clear

# var Verzeichnis Berechtigungen
docker compose exec app chown -R www-data:www-data /var/www/var
docker compose exec app chmod -R 755 /var/www/var
```

### Traefik kann Service nicht erreichen
```bash
# Prüfe ob Container im proxy Netzwerk sind
docker network inspect proxy

# Prüfe Traefik Labels
docker compose config | grep traefik

# Prüfe Nginx läuft
docker compose exec nginx nginx -t
```

## 🔄 Updates & Wartung

### Code aktualisieren
```bash
cd /opt/whatsapp
git pull
docker compose restart app
```

### Dependencies aktualisieren
```bash
docker compose exec app composer update
docker compose restart app
```

### Datenbank-Schema aktualisieren
```bash
# Neue Migration erstellen
docker compose exec app php bin/console doctrine:migrations:diff

# Migration ausführen
docker compose exec app php bin/console doctrine:migrations:migrate
```

### Container neu bauen
```bash
./docker.sh rebuild
# oder
docker compose down
docker compose build --no-cache
docker compose up -d
```

## 📚 Weitere Dokumentation

- `API_DOCUMENTATION.md` - Vollständige API-Referenz
- `CLIENT_INTEGRATION_GUIDE.md` - Client-Integrations-Anleitung
- `WEBHOOK_DOCUMENTATION.md` - Webhook-Dokumentation
- `TRAEFIK-USAGE.md` - Traefik-Integrations-Guide

## ✅ Setup-Checkliste

- [x] Docker Images gebaut (PHP 8.4)
- [x] Container gestartet (app, nginx, db)
- [x] Datenbank-Migrationen ausgeführt
- [x] Messenger-Worker laufen (2 Prozesse)
- [x] Traefik-Integration konfiguriert
- [x] API erreichbar unter https://whatsapp.example.com
- [x] Log-Verzeichnisse erstellt
- [x] Berechtigungen korrekt gesetzt

## 🎉 Fertig!

Der WhatsApp-Dienst ist jetzt einsatzbereit und über Traefik mit HTTPS erreichbar.
