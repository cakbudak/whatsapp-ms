# WhatsApp API - Client Webhook System Dokumentation

## Überblick

Das WhatsApp API System bietet ein Webhook-System, mit dem Clients in Echtzeit über Events benachrichtigt werden können. Anstatt alle 10 Sekunden die API abzufragen (Polling), sendet der Server automatisch HTTP POST Requests an registrierte Webhook-URLs, sobald ein Event eintritt.

## Vorteile

- **Echtzeit-Benachrichtigungen**: Sofortige Information bei neuen Events
- **Reduzierte Server-Last**: Kein kontinuierliches Polling notwendig
- **Geringerer Netzwerk-Traffic**: Daten werden nur bei Änderungen übertragen
- **Bessere Performance**: Kombiniert mit ETag-Caching für optimale Effizienz

## Unterstützte Event-Typen

### 1. `message.received`
Wird ausgelöst, wenn eine neue eingehende Nachricht von WhatsApp empfangen wird.

**Payload:**
```json
{
  "event": "message.received",
  "team_id": 123,
  "timestamp": 1699564800,
  "data": {
    "message_id": 456,
    "conversation_id": 789,
    "contact_id": 101,
    "from": "436641234567",
    "type": "TEXT",
    "body": "Hallo, ich habe eine Frage...",
    "timestamp": "2024-01-15T14:30:00+01:00"
  }
}
```

### 2. `message.sent`
Wird ausgelöst, wenn eine ausgehende Nachricht erfolgreich an WhatsApp gesendet wurde.

**Payload:**
```json
{
  "event": "message.sent",
  "team_id": 123,
  "timestamp": 1699564800,
  "data": {
    "message_id": 457,
    "conversation_id": 789,
    "to": "436641234567",
    "type": "TEXT",
    "body": "Danke für Ihre Nachricht...",
    "status": "SENT",
    "meta_message_id": "wamid.HBgNNDM2NjQxMjM0NTY3FQIAERgSMzk4N0JDNUU4QTg5RTAzRjhGAA==",
    "timestamp": "2024-01-15T14:31:00+01:00"
  }
}
```

### 3. `message.status_updated`
Wird ausgelöst, wenn sich der Status einer Nachricht ändert (z.B. delivered, read).

**Payload:**
```json
{
  "event": "message.status_updated",
  "team_id": 123,
  "timestamp": 1699564800,
  "data": {
    "message_id": 457,
    "conversation_id": 789,
    "status": "READ",
    "delivered_at": "2024-01-15T14:31:05+01:00",
    "read_at": "2024-01-15T14:32:10+01:00"
  }
}
```

## Webhook Konfiguration

### Datenbank-Schema

Webhooks werden in der Tabelle `client_webhook` gespeichert:

```sql
CREATE TABLE client_webhook (
    id INT AUTO_INCREMENT PRIMARY KEY,
    team_id INT NOT NULL,
    url VARCHAR(500) NOT NULL,
    events JSON NOT NULL COMMENT 'Array of event types',
    secret VARCHAR(100) NOT NULL COMMENT 'Secret for HMAC signature',
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_team_active (team_id, is_active)
);
```

### Webhook Registrierung

Um einen Webhook zu registrieren, muss ein Eintrag in die Datenbank eingefügt werden:

```sql
INSERT INTO client_webhook (team_id, url, events, secret, is_active)
VALUES (
    123,  -- Ihre Team-ID
    'https://your-domain.com/api/whatsapp/webhook',  -- Ihre Webhook-URL
    '["message.received", "message.sent", "message.status_updated"]',  -- Events
    'your-secret-key-min-32-characters-long',  -- Geheimer Schlüssel für HMAC
    1  -- Aktiv
);
```

**Wichtig:**
- `url`: HTTPS-URL, die POST-Requests empfangen kann
- `events`: JSON-Array mit gewünschten Event-Typen
- `secret`: Mindestens 32 Zeichen langer zufälliger String für HMAC-Signatur
- Ein Team kann mehrere Webhooks haben

### Secret-Key generieren

Für maximale Sicherheit sollte der Secret-Key kryptographisch sicher generiert werden:

**PHP:**
```php
$secret = bin2hex(random_bytes(32)); // 64 Zeichen
```

**Bash:**
```bash
openssl rand -hex 32
```

## Sicherheit: HMAC-Signatur-Verifizierung

Jeder Webhook-Request enthält eine HMAC-SHA256-Signatur im Header `X-Webhook-Signature`, um die Authentizität zu gewährleisten.

### Signatur-Verifizierung implementieren

**PHP Beispiel:**
```php
<?php

function verifyWebhookSignature(string $body, string $signature, string $secret): bool
{
    // Erwartete Signatur berechnen
    $expectedSignature = 'sha256=' . hash_hmac('sha256', $body, $secret);

    // Timing-safe Vergleich
    return hash_equals($expectedSignature, $signature);
}

// In Ihrem Webhook-Endpoint:
$body = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
$secret = 'your-secret-key-from-database';

if (!verifyWebhookSignature($body, $signature, $secret)) {
    http_response_code(401);
    die('Invalid signature');
}

// Signatur ist gültig - Request verarbeiten
$payload = json_decode($body, true);
// ... verarbeiten ...
```

**Node.js Beispiel:**
```javascript
const crypto = require('crypto');

function verifyWebhookSignature(body, signature, secret) {
    const expectedSignature = 'sha256=' +
        crypto.createHmac('sha256', secret)
              .update(body)
              .digest('hex');

    return crypto.timingSafeEqual(
        Buffer.from(expectedSignature),
        Buffer.from(signature)
    );
}

// In Ihrem Express-Endpoint:
app.post('/api/whatsapp/webhook', express.raw({type: 'application/json'}), (req, res) => {
    const signature = req.headers['x-webhook-signature'];
    const secret = 'your-secret-key-from-database';

    if (!verifyWebhookSignature(req.body, signature, secret)) {
        return res.status(401).send('Invalid signature');
    }

    const payload = JSON.parse(req.body);
    // ... verarbeiten ...

    res.status(200).send('OK');
});
```

**Python Beispiel:**
```python
import hmac
import hashlib

def verify_webhook_signature(body: bytes, signature: str, secret: str) -> bool:
    expected_signature = 'sha256=' + hmac.new(
        secret.encode(),
        body,
        hashlib.sha256
    ).hexdigest()

    return hmac.compare_digest(expected_signature, signature)

# In Ihrem Flask-Endpoint:
@app.route('/api/whatsapp/webhook', methods=['POST'])
def webhook():
    body = request.get_data()
    signature = request.headers.get('X-Webhook-Signature', '')
    secret = 'your-secret-key-from-database'

    if not verify_webhook_signature(body, signature, secret):
        return 'Invalid signature', 401

    payload = request.get_json()
    # ... verarbeiten ...

    return 'OK', 200
```

## HTTP Headers

Jeder Webhook-Request enthält folgende Header:

```
Content-Type: application/json
X-Webhook-Signature: sha256=abc123...
X-Webhook-Event: message.received
```

- `X-Webhook-Signature`: HMAC-SHA256-Signatur des Request-Body
- `X-Webhook-Event`: Event-Typ für schnelle Filterung

## Best Practices

### 1. Webhook-Endpoint implementieren

```php
<?php
// webhook-endpoint.php

header('Content-Type: application/json');

// Raw body lesen (wichtig für Signatur-Verifizierung)
$body = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? '';
$event = $_SERVER['HTTP_X_WEBHOOK_EVENT'] ?? '';

// Secret aus Datenbank/Config laden
$secret = getWebhookSecret(); // Ihre Implementierung

// Signatur verifizieren
if (!verifyWebhookSignature($body, $signature, $secret)) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

// Payload parsen
$payload = json_decode($body, true);

// Event verarbeiten
switch ($event) {
    case 'message.received':
        handleMessageReceived($payload['data']);
        break;

    case 'message.sent':
        handleMessageSent($payload['data']);
        break;

    case 'message.status_updated':
        handleStatusUpdate($payload['data']);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Unknown event']);
        exit;
}

// Erfolg bestätigen
http_response_code(200);
echo json_encode(['status' => 'success']);

function handleMessageReceived(array $data): void
{
    // Neue Nachricht in Ihrer Datenbank speichern
    // UI aktualisieren (z.B. via WebSocket an Frontend)
    // Push-Benachrichtigung senden
    // etc.
}

function handleMessageSent(array $data): void
{
    // Nachricht-Status in Ihrer Datenbank aktualisieren
    // UI aktualisieren
}

function handleStatusUpdate(array $data): void
{
    // Delivery/Read-Status aktualisieren
    // UI aktualisieren (z.B. blaue Häkchen anzeigen)
}
```

### 2. Timeout und Retry

Der WhatsApp API Server hat einen 5-Sekunden-Timeout für Webhook-Requests. Ihr Endpoint sollte:

- **Schnell antworten**: Innerhalb von 5 Sekunden HTTP 200 zurückgeben
- **Asynchron verarbeiten**: Aufwändige Operationen in Queue/Background-Job verschieben
- **Idempotent sein**: Gleicher Request mehrmals = gleiches Ergebnis

```php
// RICHTIG: Schnell antworten, später verarbeiten
$payload = json_decode($body, true);
queue_job('process_webhook', $payload); // Queue-System verwenden
http_response_code(200);
echo json_encode(['status' => 'queued']);

// FALSCH: Lange Verarbeitung im Request
$payload = json_decode($body, true);
processWebhook($payload); // Kann > 5 Sekunden dauern
http_response_code(200);
```

### 3. Logging und Monitoring

Implementieren Sie umfassendes Logging:

```php
// Alle Webhook-Requests loggen
$logData = [
    'timestamp' => time(),
    'event' => $event,
    'team_id' => $payload['team_id'] ?? null,
    'signature_valid' => $signatureValid,
    'processing_time' => $processingTime,
];

file_put_contents(
    '/var/log/webhooks.log',
    json_encode($logData) . PHP_EOL,
    FILE_APPEND
);
```

### 4. Fehlerbehandlung

```php
try {
    handleWebhook($payload);
    http_response_code(200);
    echo json_encode(['status' => 'success']);
} catch (Exception $e) {
    // Fehler loggen
    error_log('Webhook error: ' . $e->getMessage());

    // 500 zurückgeben (Server kann Retry versuchen)
    http_response_code(500);
    echo json_encode(['error' => 'Internal server error']);
}
```

## ETag-Caching (Ergänzend)

Zusätzlich zu Webhooks unterstützt die API ETag-basiertes HTTP-Caching für GET-Requests:

### GET /v1/messages

```bash
# Erste Request
curl -H "Authorization: Bearer YOUR_TOKEN" \
     https://api.example.com/v1/messages?team_id=123

# Response:
# HTTP/1.1 200 OK
# ETag: "5d41402abc4b2a76b9719d911017c592"
# { "messages": [...] }

# Folge-Request mit ETag
curl -H "Authorization: Bearer YOUR_TOKEN" \
     -H "If-None-Match: \"5d41402abc4b2a76b9719d911017c592\"" \
     https://api.example.com/v1/messages?team_id=123

# Response wenn unverändert:
# HTTP/1.1 304 Not Modified
# (kein Body)
```

## Testing

### Webhook lokal testen

Für lokale Tests können Sie Tools wie ngrok verwenden:

```bash
# ngrok starten
ngrok http 8000

# Webhook-URL in Datenbank eintragen
# https://abc123.ngrok.io/webhook-endpoint.php
```

### Webhook manuell auslösen

```bash
# Test-Payload
curl -X POST https://your-domain.com/api/whatsapp/webhook \
  -H "Content-Type: application/json" \
  -H "X-Webhook-Signature: sha256=$(echo -n '{"event":"message.received",...}' | openssl dgst -sha256 -hmac 'your-secret' | cut -d' ' -f2)" \
  -H "X-Webhook-Event: message.received" \
  -d '{
    "event": "message.received",
    "team_id": 123,
    "timestamp": 1699564800,
    "data": {
      "message_id": 456,
      "conversation_id": 789,
      "contact_id": 101,
      "from": "436641234567",
      "type": "TEXT",
      "body": "Test message",
      "timestamp": "2024-01-15T14:30:00+01:00"
    }
  }'
```

## Troubleshooting

### Webhook wird nicht aufgerufen

1. **Webhook-Konfiguration prüfen:**
   ```sql
   SELECT * FROM client_webhook WHERE team_id = 123;
   ```
   - `is_active` = 1?
   - `events` enthält richtigen Event-Typ?
   - `url` korrekt?

2. **Server-Logs prüfen:**
   ```bash
   tail -f /var/www/vhosts/example.com/whatsapp/var/log/prod.log
   ```

3. **Firewall-Regeln prüfen:**
   - Ist Ihre Webhook-URL öffentlich erreichbar?
   - HTTPS aktiviert?

### Signatur-Verifizierung schlägt fehl

1. **Secret korrekt?**
   - Genau derselbe String in Datenbank und Ihrem Code?
   - Keine zusätzlichen Leerzeichen?

2. **Body unverändert?**
   - Raw body verwenden (nicht geparstes JSON)
   - Keine Encoding-Probleme?

3. **Test-Script:**
   ```php
   $body = '{"test":"data"}';
   $secret = 'your-secret';
   $signature = 'sha256=' . hash_hmac('sha256', $body, $secret);
   echo "Expected signature: $signature\n";
   ```

### Timeout-Fehler

- Webhook-Endpoint antwortet zu langsam (> 5 Sekunden)
- Lösung: Asynchrone Verarbeitung implementieren

## Kontakt und Support

Bei Fragen zur Webhook-Integration wenden Sie sich bitte an das Entwicklungsteam.

---

**Letzte Aktualisierung:** Januar 2024
**Version:** 1.0
