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

**Response:**
```json
{
  "messages": [
    {
      "id": 1,
      "conversation_id": 1,
      "direction": "OUTBOUND", // oder "INBOUND"
      "type": "TEXT",
      "meta_message_id": "wamid.xxx",
      "body": "Nachrichtentext",
      "status": "SENT", // SENT, RECEIVED, FAILED, PENDING
      "sent_at": "2025-11-17T10:00:00+00:00",
      "error_code": null,
      "error_message": null
    }
  ]
}
```

**Beispiel-Request:**
```bash
curl https://whatsapp.example.com/v1/messages
```

### 2. Conversations abrufen
**GET** `/v1/conversations`

Ruft alle Conversations ab.

**Response:**
```json
{
  "conversations": [
    {
      "id": 1,
      "contact_id": 1,
      "status": "open",
      "topic": "Test Conversation"
    }
  ]
}
```

**Beispiel-Request:**
```bash
curl https://whatsapp.example.com/v1/conversations
```

### 3. Nachricht senden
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

### 4. Auf Conversation antworten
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

## Frontend-Integration

### Nachrichten laden
```javascript
// Alle Nachrichten laden
fetch('/v1/messages')
  .then(response => response.json())
  .then(data => {
    data.messages.forEach(message => {
      // Nachricht im UI darstellen
      displayMessage(message);
    });
  });

// Conversations laden
fetch('/v1/conversations')
  .then(response => response.json())
  .then(data => {
    data.conversations.forEach(conversation => {
      // Conversation im UI darstellen
      displayConversation(conversation);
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
- `status`: "PENDING" | "SENT" | "RECEIVED" | "FAILED"
- `sent_at`: DateTime
- `error_code`: String (optional)
- `error_message`: String (optional)

### WhatsappConversation
- `id`: Integer
- `contact_id`: Integer
- `status`: "open" | "closed"
- `topic`: String (optional)
- `created_at`: DateTime

## Hinweise
- Ausgehende Nachrichten werden zuerst in die Outbox gestellt und später vom `app:process-outbox` Command verarbeitet
- Eingehende Nachrichten kommen über Webhooks und werden automatisch gespeichert
- Für Produktion: Implementiere Polling oder WebSockets für Echtzeit-Updates im Frontend</content>
<parameter name="filePath">/var/www/vhosts/example.com/whatsapp/API_DOCUMENTATION.md