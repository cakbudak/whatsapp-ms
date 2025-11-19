# WhatsApp Business API Integration - API Dokumentation

## Übersicht
Diese API ermöglicht das Senden und Empfangen von WhatsApp-Nachrichten über die Business API. Alle Endpunkte sind unter `/v1/` verfügbar.

## Authentifizierung
- Keine spezielle Authentifizierung implementiert (für interne Nutzung)
- Alle Requests müssen über HTTPS erfolgen

## Endpunkte

### 1. Nachrichten abrufen
**GET** `/v1/messages`

Ruft alle Nachrichten ab, sortiert nach ID absteigend.

**Query-Parameter:**
- `team_id` (optional): Filtert Nachrichten nach Team-ID
- `conversation_id` (optional): Filtert Nachrichten nach Conversation-ID

**Response:**
```json
{
  "messages": [
    {
      "id": 1,
      "conversation_id": 1,
      "team_id": 1,
      "direction": "OUTBOUND",
      "type": "TEXT",
      "meta_message_id": "wamid.xxx",
      "body": "Nachrichtentext",
      "template_name": null,
      "template_language": null,
      "payload_json": null,
      "status": "SENT",
      "error_code": null,
      "error_message": null,
      "sent_at": "2025-11-17T10:00:00+00:00",
      "delivered_at": "2025-11-17T10:00:05+00:00",
      "read_at": "2025-11-17T10:01:00+00:00"
    }
  ]
}
```

**Beispiel-Requests:**
```bash
# Alle Nachrichten abrufen
curl https://whatsapp.example.com/v1/messages

# Nachrichten für Team 2 abrufen
curl "https://whatsapp.example.com/v1/messages?team_id=2"

# Nachrichten für eine bestimmte Conversation abrufen
curl "https://whatsapp.example.com/v1/messages?conversation_id=2"

# Kombination: Team und Conversation
curl "https://whatsapp.example.com/v1/messages?team_id=2&conversation_id=2"
```

### 2. Conversations abrufen
**GET** `/v1/conversations`

Ruft alle Conversations ab, inklusive Kontakt-Details.

**Query-Parameter:**
- `team_id` (optional): Filtert Conversations nach Team-ID

**Response:**
```json
{
  "conversations": [
    {
      "id": 1,
      "team_id": 1,
      "app_id": 1,
      "contact_id": 1,
      "channel": "whatsapp",
      "topic": "Test Conversation",
      "state": "open",
      "created_at": "2025-11-17T10:00:00+00:00",
      "closed_at": null,
      "contact": {
        "id": 1,
        "wa_id": "491234567890",
        "display_name": "Max Mustermann",
        "profile_photo_url": "https://example.com/photo.jpg",
        "opt_in_status": "opted_in",
        "last_interaction_at": "2025-11-17T10:00:00+00:00"
      }
    }
  ]
}
```

**Beispiel-Requests:**
```bash
# Alle Conversations abrufen
curl https://whatsapp.example.com/v1/conversations

# Conversations für Team 2 abrufen
curl "https://whatsapp.example.com/v1/conversations?team_id=2"
```

### 3. Kontakte abrufen
**GET** `/v1/contacts`

Ruft alle Kontakte ab.

**Query-Parameter:**
- `team_id` (optional): Filtert Kontakte nach Team-ID

**Response:**
```json
{
  "contacts": [
    {
      "id": 1,
      "team_id": 1,
      "principal_id": null,
      "wa_id": "491234567890",
      "display_name": "Max Mustermann",
      "profile_photo_url": "https://example.com/photo.jpg",
      "opt_in_status": "opted_in",
      "last_interaction_at": "2025-11-17T10:00:00+00:00"
    }
  ]
}
```

**Beispiel-Requests:**
```bash
# Alle Kontakte abrufen
curl https://whatsapp.example.com/v1/contacts

# Kontakte für Team 2 abrufen
curl "https://whatsapp.example.com/v1/contacts?team_id=2"
```

### 4. Nachricht senden
**POST** `/v1/messages/send`

Sendet eine neue Nachricht.

**Request Body:**
```json
{
  "conversation_id": 1,
  "body": "Hallo Welt!",
  "team_id": 1,
  "to": "491234567890"
}
```

**Response:**
```json
{
  "id": 2,
  "status": "PENDING"
}
```

**Beispiel-Request:**
```bash
curl -X POST https://whatsapp.example.com/v1/messages/send \
  -H "Content-Type: application/json" \
  -d '{"conversation_id": 1, "body": "Test", "team_id": 1, "to": "491234567890"}'
```

### 5. Auf Conversation antworten
**POST** `/v1/conversations/{id}/reply`

Antwortet auf eine bestehende Conversation.

**Request Body:**
```json
{
  "body": "Antworttext",
  "team_id": 1,
  "to": "491234567890"
}
```

**Response:**
```json
{
  "id": 3,
  "status": "PENDING"
}
```

**Beispiel-Request:**
```bash
curl -X POST https://whatsapp.example.com/v1/conversations/1/reply \
  -H "Content-Type: application/json" \
  -d '{"body": "Antwort", "team_id": 1, "to": "491234567890"}'
```

### 6. Integration verbinden
**POST** `/v1/integrations/{teamId}/connect`

Verbindet eine Integration für ein Team (z.B. WhatsApp Business API Token).

**Response:**
```json
{
  "status": "Integration connected"
}
```

**Beispiel-Request:**
```bash
curl -X POST https://whatsapp.example.com/v1/integrations/1/connect \
  -H "Content-Type: application/json"
```

## Frontend-Integration

### Nachrichten laden
```javascript
// Alle Nachrichten laden
fetch('/v1/messages')
  .then(response => response.json())
  .then(data => {
    data.messages.forEach(message => {
      // Nachricht im UI darstellen mit allen Feldern
      displayMessage(message);
      // Zugriff auf: message.read_at, message.delivered_at, message.type, etc.
    });
  });

// Conversations laden (mit Kontakt-Details)
fetch('/v1/conversations')
  .then(response => response.json())
  .then(data => {
    data.conversations.forEach(conversation => {
      // Conversation im UI darstellen
      displayConversation(conversation);
      // Zugriff auf: conversation.contact.display_name, conversation.contact.profile_photo_url, etc.
    });
  });

// Kontakte laden
fetch('/v1/contacts')
  .then(response => response.json())
  .then(data => {
    data.contacts.forEach(contact => {
      // Kontakt im UI darstellen
      displayContact(contact);
      // Zugriff auf: contact.display_name, contact.profile_photo_url, etc.
    });
  });
```

### Nachricht senden
```javascript
function sendMessage(conversationId, body, teamId, to) {
  fetch('/v1/messages/send', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json'
    },
    body: JSON.stringify({
      conversation_id: conversationId,
      body: body,
      team_id: teamId,
      to: to
    })
  })
  .then(response => response.json())
  .then(data => {
    console.log('Nachricht gesendet:', data);
    // UI aktualisieren
  });
}
```

## Datenmodelle

### WhatsappMessage
- `id`: Integer (Primärschlüssel)
- `conversation_id`: Integer
- `team_id`: Integer (für Multi-Tenant)
- `direction`: "INBOUND" | "OUTBOUND"
- `type`: "TEXT" | "IMAGE" | etc.
- `meta_message_id`: String (von Meta)
- `body`: String (Nachrichtentext)
- `template_name`: String (optional, für Template-Nachrichten)
- `template_language`: String (optional, z.B. "de", "en")
- `payload_json`: JSON (optional, zusätzliche Nachrichtendaten)
- `status`: "PENDING" | "SENT" | "RECEIVED" | "FAILED"
- `error_code`: String (optional)
- `error_message`: String (optional)
- `sent_at`: DateTime
- `delivered_at`: DateTime (optional)
- `read_at`: DateTime (optional, Lesestatus)

### WhatsappConversation
- `id`: Integer
- `team_id`: Integer (für Multi-Tenant)
- `app_id`: Integer
- `contact_id`: Integer
- `channel`: String (default: "whatsapp")
- `topic`: String (optional)
- `state`: "open" | "closed"
- `created_at`: DateTime
- `closed_at`: DateTime (optional)
- `contact`: WhatsappContact (embedded, siehe unten)

### WhatsappContact
- `id`: Integer (Primärschlüssel)
- `team_id`: Integer (für Multi-Tenant)
- `principal_id`: Integer (optional)
- `wa_id`: String (WhatsApp ID / Telefonnummer)
- `display_name`: String (Anzeigename des Kontakts)
- `profile_photo_url`: String (optional, URL zum Profilbild)
- `opt_in_status`: String (z.B. "opted_in", "opted_out")
- `last_interaction_at`: DateTime (optional)

## Hinweise
- Ausgehende Nachrichten werden zuerst in die Outbox gestellt und später vom `app:process-outbox` Command verarbeitet
- Eingehende Nachrichten kommen über Webhooks und werden automatisch gespeichert
- Für Produktion: Implementiere Polling oder WebSockets für Echtzeit-Updates im Frontend</content>
<parameter name="filePath">/var/www/vhosts/example.com/whatsapp/API_DOCUMENTATION.md
