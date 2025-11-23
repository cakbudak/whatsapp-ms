Das ist eine typische `docker-compose.yml` für einen **Standalone-Server** (wo dieser Service der Einzige ist).

Da du aber **Traefik** nutzt, wird diese Datei so **nicht funktionieren** (oder Traefik stören), weil:
1.  **Ports blockiert:** Sie versucht Port `80` und `443` zu belegen. Die gehören aber schon Traefik.
2.  **SSL-Konflikt:** Sie versucht eigene SSL-Zertifikate einzubinden (`./docker/ssl`). Traefik macht das aber automatisch für dich.
3.  **Netzwerk:** Sie kennt das Traefik-Netzwerk nicht.

Hier ist die **angepasste Version**, die sich perfekt in deine Architektur einfügt.

### Deine neue `/opt/whatsapp-api/docker-compose.yml`

Kopiere das und überschreibe die alte Datei.

```yaml
version: '3.8'

services:
  # --- PHP Applikation ---
  app:
    build:
      context: .
      dockerfile: Dockerfile
    container_name: whatsapp_app
    restart: unless-stopped
    working_dir: /var/www
    volumes:
      - ./:/var/www
      # var Ordner oft für Cache/Logs, gut so lassen
      - ./var:/var/www/var
    environment:
      - APP_ENV=${APP_ENV:-prod}
      - APP_SECRET=${APP_SECRET}
      - DATABASE_URL=mysql://whatsapp:${DB_PASSWORD}@db:3306/whatsapp?serverVersion=10.6.22-MariaDB&charset=utf8mb4
      - MESSENGER_TRANSPORT_DSN=doctrine://default?auto_setup=0
      - WHATSAPP_ACCESS_TOKEN=${WHATSAPP_ACCESS_TOKEN}
      - WHATSAPP_PHONE_NUMBER_ID=${WHATSAPP_PHONE_NUMBER_ID}
      - WHATSAPP_WEBHOOK_VERIFY_TOKEN=${WHATSAPP_WEBHOOK_VERIFY_TOKEN}
      - WHATSAPP_APP_SECRET=${WHATSAPP_APP_SECRET}
      - WHATSAPP_BUSINESS_ACCOUNT_ID=${WHATSAPP_BUSINESS_ACCOUNT_ID}
      - WHATSAPP_APP_ID=${WHATSAPP_APP_ID}
      - DEFAULT_URI=https://whatsapp.example.com
    networks:
      - internal
    depends_on:
      - db

  # --- Webserver (Nginx) ---
  nginx:
    image: nginx:alpine
    container_name: whatsapp_nginx
    restart: unless-stopped
    # KEINE Ports mehr (Traefik macht das Routing)
    volumes:
      - ./:/var/www
      # WICHTIG: Prüfe gleich, ob diese Datei existiert und korrekt ist!
      - ./docker/nginx.conf:/etc/nginx/conf.d/default.conf
    networks:
      - internal
      - proxy  # Muss ins Proxy-Netz für Traefik
    depends_on:
      - app
    labels:
      - "traefik.enable=true"
      - "traefik.http.routers.whatsapp.rule=Host(`whatsapp.example.com`)"
      - "traefik.http.routers.whatsapp.entrypoints=websecure"
      - "traefik.http.routers.whatsapp.tls.certresolver=myresolver"
      - "traefik.http.services.whatsapp.loadbalancer.server.port=80"

  # --- Datenbank ---
  db:
    image: mariadb:10.6
    container_name: whatsapp_db
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: whatsapp
      MYSQL_USER: whatsapp
      MYSQL_PASSWORD: ${DB_PASSWORD}
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}
    volumes:
      - db-data:/var/lib/mysql
    networks:
      - internal
    # Port 3306 nach außen entfernen (Sicherheit!)
    # Die App kommt über das interne Netz dran.

networks:
  proxy:
    external: true
  internal:
    driver: bridge

volumes:
  db-data:
    driver: local
```

---

### WICHTIG: Die Nginx Konfiguration prüfen

Da du in der YAML auf `./docker/nginx.conf` verweist, öffne diese Datei bitte kurz:
`nano /opt/whatsapp-api/docker/nginx.conf`

Suche nach der Zeile `fastcgi_pass`.
Damit es funktioniert, **MUSS** dort der Service-Name stehen, nicht `localhost` oder `127.0.0.1`.

**Richtig:**
```nginx
fastcgi_pass app:9000;
```
*(Es heißt `app`, weil der PHP-Service in der docker-compose.yml `app` heißt).*

**Falsch:**
```nginx
fastcgi_pass 127.0.0.1:9000;
fastcgi_pass php:9000; 
```

### Der letzte Schritt: Environment & Start

1.  **Env Datei:** Stelle sicher, dass du eine `.env` Datei im Ordner hast, in der die Passwörter (`DB_PASSWORD`, etc.) stehen.
2.  **Starten:**
    ```bash
    cd /opt/whatsapp-api
    docker compose up -d --build
    ```

Wenn `docker compose logs -f` keine Fehler zeigt, solltest du unter `https://whatsapp.example.com` erreichbar sein (bzw. eine Symfony-Startseite oder API-Antwort sehen).