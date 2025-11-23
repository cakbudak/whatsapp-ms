# WhatsApp Service - Docker Setup mit Traefik

Dieser Guide erklärt, wie Sie den WhatsApp-Dienst mit Docker und Traefik starten.

## Voraussetzungen

- Docker (Version 20.10+)
- Docker Compose (Version 2.0+)
- Traefik als Reverse Proxy (bereits laufend)
- Git

## Traefik-Integration

Dieser Service ist für die Verwendung mit Traefik konfiguriert:
- ✅ Keine exponierten Ports (80/443) - Traefik übernimmt das Routing
- ✅ Automatische HTTPS/SSL via Traefik & Let's Encrypt  
- ✅ Verbindung über das `proxy` Netzwerk
- ✅ Domain: `whatsapp.example.com`

## Schnellstart

### 1. Umgebungsvariablen konfigurieren

Kopieren Sie die Beispiel-Datei und passen Sie die Werte an:

```bash
cp .env.docker .env
nano .env
```

Wichtige Variablen:
- `APP_SECRET`: Ein sicherer zufälliger String
- `DB_PASSWORD`: Datenbank-Passwort
- `DB_ROOT_PASSWORD`: Root-Passwort für die Datenbank
- `WHATSAPP_ACCESS_TOKEN`: Ihr WhatsApp API Token
- `WHATSAPP_PHONE_NUMBER_ID`: Ihre WhatsApp Phone Number ID
- `WHATSAPP_WEBHOOK_VERIFY_TOKEN`: Token für Webhook-Verifikation
- `WHATSAPP_APP_SECRET`: Ihr WhatsApp App Secret
- `DEFAULT_URI`: Ihre Domain (z.B. https://whatsapp.ihre-domain.de)

### 2. Service starten

Mit dem Management-Script:

```bash
chmod +x docker.sh
./docker.sh start
```

Oder manuell mit docker-compose:

```bash
docker-compose up -d
docker-compose exec app php bin/console doctrine:migrations:migrate --no-interaction
```

### 3. Status prüfen

```bash
./docker.sh status
```

## Verfügbare Services

- **App (PHP-FPM)**: Port 9000 (intern)
- **Nginx**: Port 80 (HTTP)
- **MariaDB**: Port 3306
- **Messenger Workers**: 2 Prozesse (automatisch gestartet)

## Management-Befehle

Das `docker.sh` Script bietet folgende Befehle:

```bash
./docker.sh start       # Startet alle Container
./docker.sh stop        # Stoppt alle Container
./docker.sh restart     # Neustart aller Container
./docker.sh status      # Zeigt Container-Status
./docker.sh logs        # Zeigt Logs an
./docker.sh shell       # Öffnet Shell im App-Container
./docker.sh rebuild     # Baut Container neu
./docker.sh migrate     # Führt Datenbank-Migrationen aus
./docker.sh console     # Symfony Console-Befehl ausführen
```

## Logs anzeigen

Alle Logs anzeigen:
```bash
./docker.sh logs
```

Logs eines bestimmten Services:
```bash
docker-compose logs -f app
docker-compose logs -f nginx
docker-compose logs -f db
```

## Datenbank-Zugriff

Direkt im Container:
```bash
docker-compose exec db mysql -u whatsapp -p
```

Von außerhalb (wenn Port 3306 exposed ist):
```bash
mysql -h 127.0.0.1 -u whatsapp -p whatsapp
```

## Symfony Console-Befehle

```bash
./docker.sh console cache:clear
./docker.sh console messenger:consume async
./docker.sh console doctrine:migrations:migrate
```

## SSL/HTTPS einrichten

1. Erstellen Sie ein Verzeichnis für SSL-Zertifikate:
```bash
mkdir -p docker/ssl
```

2. Kopieren Sie Ihre SSL-Zertifikate:
```bash
cp /pfad/zu/cert.pem docker/ssl/
cp /pfad/zu/key.pem docker/ssl/
```

3. Passen Sie `docker/nginx.conf` an, um SSL zu aktivieren.

## Backup der Datenbank

```bash
docker-compose exec db mysqldump -u whatsapp -p whatsapp > backup_$(date +%Y%m%d).sql
```

## Restore der Datenbank

```bash
docker-compose exec -T db mysql -u whatsapp -p whatsapp < backup.sql
```

## Troubleshooting

### Container startet nicht
```bash
docker-compose logs app
docker-compose ps
```

### Datenbank-Verbindungsprobleme
Überprüfen Sie die DATABASE_URL in der `.env` Datei und stellen Sie sicher, dass der DB-Container läuft:
```bash
docker-compose ps db
docker-compose logs db
```

### Messenger-Worker laufen nicht
Prüfen Sie die Supervisor-Logs:
```bash
docker-compose exec app tail -f /var/log/supervisor/messenger_*.log
```

### Cache-Probleme
```bash
./docker.sh console cache:clear
docker-compose restart app
```

## Wartung

### Container aktualisieren
```bash
git pull
./docker.sh rebuild
```

### Messenger-Queue leeren
```bash
./docker.sh console messenger:stop-workers
docker-compose restart app
```

## Produktions-Hinweise

1. **Nie** `.env` Dateien mit sensiblen Daten ins Repository committen
2. Verwenden Sie starke Passwörter für `DB_PASSWORD` und `DB_ROOT_PASSWORD`
3. Aktivieren Sie HTTPS für Produktionsumgebungen
4. Richten Sie regelmäßige Backups ein
5. Überwachen Sie die Container-Logs
6. Limitieren Sie den Zugriff auf Port 3306 (nur localhost oder internes Netzwerk)

## Ports

- **80**: HTTP (Nginx)
- **443**: HTTPS (Nginx, falls konfiguriert)
- **3306**: MariaDB (kann geschlossen werden für mehr Sicherheit)
