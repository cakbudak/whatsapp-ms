# Partner WhatsApp Webhook Integration

## Übersicht

Dieses Dokument beschreibt, wie Partner eingehende WhatsApp-Nachrichten vom WhatsApp Microservice empfängt.

## Endpoint

```
POST https://partner.example.com/api/whatsapp/webhook-receiver
```

## Authentifizierung

Jede Anfrage enthält einen Bearer Token im Authorization Header:

```
Authorization: Bearer your_receiver_token
```

**Wichtig:** Validiere diesen Token bei jeder Anfrage, um sicherzustellen, dass die Anfrage vom WhatsApp Microservice stammt.

---

## Request Format

### Headers

| Header | Wert | Beschreibung |
|--------|------|--------------|
| `Content-Type` | `application/json` | JSON Payload |
| `Authorization` | `Bearer your_receiver_token` | Authentifizierung |
| `X-Webhook-Event` | `message.received` | Event-Typ |

### Body Structure

```json
{
  "event": "message.received",
  "team_id": 2,
  "timestamp": 1764686442,
  "data": {
    "message_id": 11,
    "conversation_id": 1,
    "contact_id": 1,
    "from": "4369911221946",
    "type": "TEXT|IMAGE|DOCUMENT|VIDEO|AUDIO|VOICE|STICKER",
    "body": "Nachrichtentext oder Caption",
    "timestamp": "2025-12-02T15:40:38+01:00",
    "payload": { ... }
  }
}
```

---

## Nachrichtentypen

### 1. Text-Nachricht (`type: "TEXT"`)

```json
{
  "event": "message.received",
  "team_id": 2,
  "timestamp": 1764685432,
  "data": {
    "message_id": 8,
    "conversation_id": 2,
    "contact_id": 2,
    "from": "436643455363",
    "type": "TEXT",
    "body": "Hallo, ich hätte eine Frage...",
    "timestamp": "2025-12-02T15:23:51+01:00",
    "payload": null
  }
}
```

**Felder:**
- `body`: Der Nachrichtentext
- `payload`: `null` bei Textnachrichten

---

### 2. Bild-Nachricht (`type: "IMAGE"`)

```json
{
  "event": "message.received",
  "team_id": 2,
  "timestamp": 1764686442,
  "data": {
    "message_id": 11,
    "conversation_id": 1,
    "contact_id": 1,
    "from": "4369911221946",
    "type": "IMAGE",
    "body": "",
    "timestamp": "2025-12-02T15:40:38+01:00",
    "payload": {
      "from": "4369911221946",
      "id": "wamid.HBgNNDM2OTkxMTIyMTk0NhUCABIY...",
      "timestamp": "1764686438",
      "type": "image",
      "image": {
        "mime_type": "image/jpeg",
        "sha256": "UB+68+bg6UfVetj9JKQkVjn3sXF1sYeWBEAPJvFpGb8=",
        "id": "880148831014543",
        "link": "https://whatsapp.example.com/media/880148831014543.jpg"
      }
    }
  }
}
```

**Felder:**
- `body`: Caption des Bildes (leer wenn keine Caption)
- `payload.image.link`: **Direkt-URL zum heruntergeladenen Bild**
- `payload.image.mime_type`: MIME-Type (z.B. `image/jpeg`, `image/png`)
- `payload.image.id`: Meta Media ID

---

### 3. Dokument-Nachricht (`type: "DOCUMENT"`)

```json
{
  "event": "message.received",
  "team_id": 2,
  "timestamp": 1764686500,
  "data": {
    "message_id": 12,
    "conversation_id": 1,
    "contact_id": 1,
    "from": "4369911221946",
    "type": "DOCUMENT",
    "body": "Rechnung_2025.pdf",
    "timestamp": "2025-12-02T15:45:00+01:00",
    "payload": {
      "from": "4369911221946",
      "id": "wamid.HBgNNDM2OTkxMTIyMTk0NhUCABIY...",
      "timestamp": "1764686500",
      "type": "document",
      "document": {
        "mime_type": "application/pdf",
        "sha256": "abc123...",
        "id": "123456789",
        "filename": "Rechnung_2025.pdf",
        "link": "https://whatsapp.example.com/media/123456789.pdf"
      }
    }
  }
}
```

**Felder:**
- `body`: Dateiname oder Caption
- `payload.document.link`: **Direkt-URL zum heruntergeladenen Dokument**
- `payload.document.filename`: Original-Dateiname
- `payload.document.mime_type`: MIME-Type (z.B. `application/pdf`)

---

### 4. Video-Nachricht (`type: "VIDEO"`)

```json
{
  "event": "message.received",
  "team_id": 2,
  "timestamp": 1764686600,
  "data": {
    "message_id": 13,
    "conversation_id": 1,
    "contact_id": 1,
    "from": "4369911221946",
    "type": "VIDEO",
    "body": "",
    "timestamp": "2025-12-02T15:50:00+01:00",
    "payload": {
      "type": "video",
      "video": {
        "mime_type": "video/mp4",
        "id": "987654321",
        "link": "https://whatsapp.example.com/media/987654321.mp4"
      }
    }
  }
}
```

---

### 5. Audio/Voice-Nachricht (`type: "AUDIO"` oder `type: "VOICE"`)

```json
{
  "event": "message.received",
  "team_id": 2,
  "timestamp": 1764686700,
  "data": {
    "message_id": 14,
    "conversation_id": 1,
    "contact_id": 1,
    "from": "4369911221946",
    "type": "AUDIO",
    "body": "",
    "timestamp": "2025-12-02T15:55:00+01:00",
    "payload": {
      "type": "audio",
      "audio": {
        "mime_type": "audio/ogg; codecs=opus",
        "id": "555555555",
        "link": "https://whatsapp.example.com/media/555555555.ogg"
      }
    }
  }
}
```

---

## PHP Beispiel-Implementation

```php
<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class WhatsAppWebhookController extends AbstractController
{
    private const WEBHOOK_TOKEN = 'your_receiver_token';

    #[Route('/api/whatsapp/webhook-receiver', methods: ['POST'])]
    public function receiveWebhook(Request $request): JsonResponse
    {
        // 1. Token validieren
        $authHeader = $request->headers->get('Authorization');
        if ($authHeader !== 'Bearer ' . self::WEBHOOK_TOKEN) {
            return new JsonResponse([
                'status' => 'error',
                'message' => 'Invalid signature'
            ], 401);
        }

        // 2. Payload parsen
        $payload = json_decode($request->getContent(), true);
        
        $event = $payload['event'] ?? null;
        $teamId = $payload['team_id'] ?? null;
        $data = $payload['data'] ?? [];

        // 3. Event verarbeiten
        if ($event === 'message.received') {
            $this->processIncomingMessage($data);
        } elseif ($event === 'message.status_updated') {
            $this->processStatusUpdate($data);
        }

        // 4. Erfolg zurückmelden
        return new JsonResponse([
            'status' => 'success',
            'received_at' => (new \DateTime())->format('c')
        ]);
    }

    private function processIncomingMessage(array $data): void
    {
        $messageId = $data['message_id'];
        $conversationId = $data['conversation_id'];
        $contactId = $data['contact_id'];
        $from = $data['from'];           // Telefonnummer des Absenders
        $type = $data['type'];           // TEXT, IMAGE, DOCUMENT, VIDEO, AUDIO, etc.
        $body = $data['body'];           // Nachrichtentext oder Caption
        $timestamp = $data['timestamp']; // ISO 8601 Zeitstempel
        $payload = $data['payload'];     // Zusätzliche Daten bei Media-Nachrichten

        switch ($type) {
            case 'TEXT':
                // Textnachricht verarbeiten
                $this->handleTextMessage($from, $body, $conversationId);
                break;

            case 'IMAGE':
                // Bild verarbeiten
                $imageUrl = $payload['image']['link'] ?? null;
                $mimeType = $payload['image']['mime_type'] ?? 'image/jpeg';
                $caption = $body;
                $this->handleImageMessage($from, $imageUrl, $caption, $mimeType);
                break;

            case 'DOCUMENT':
                // Dokument verarbeiten
                $docUrl = $payload['document']['link'] ?? null;
                $filename = $payload['document']['filename'] ?? 'document';
                $mimeType = $payload['document']['mime_type'] ?? 'application/octet-stream';
                $this->handleDocumentMessage($from, $docUrl, $filename, $mimeType);
                break;

            case 'VIDEO':
                // Video verarbeiten
                $videoUrl = $payload['video']['link'] ?? null;
                $this->handleVideoMessage($from, $videoUrl);
                break;

            case 'AUDIO':
            case 'VOICE':
                // Audio/Sprachnachricht verarbeiten
                $audioUrl = $payload['audio']['link'] ?? $payload['voice']['link'] ?? null;
                $this->handleAudioMessage($from, $audioUrl);
                break;
        }
    }

    private function handleTextMessage(string $from, string $text, int $conversationId): void
    {
        // TODO: Textnachricht in DB speichern, CRM aktualisieren, etc.
        error_log("Text von {$from}: {$text}");
    }

    private function handleImageMessage(string $from, ?string $imageUrl, string $caption, string $mimeType): void
    {
        if ($imageUrl) {
            // Bild herunterladen
            $imageContent = file_get_contents($imageUrl);
            
            // TODO: Bild speichern, verarbeiten, etc.
            error_log("Bild von {$from}: {$imageUrl} (Caption: {$caption})");
        }
    }

    private function handleDocumentMessage(string $from, ?string $docUrl, string $filename, string $mimeType): void
    {
        if ($docUrl) {
            // Dokument herunterladen
            $docContent = file_get_contents($docUrl);
            
            // TODO: Dokument speichern, verarbeiten, etc.
            error_log("Dokument von {$from}: {$filename} ({$docUrl})");
        }
    }

    private function handleVideoMessage(string $from, ?string $videoUrl): void
    {
        // TODO: Video verarbeiten
        error_log("Video von {$from}: {$videoUrl}");
    }

    private function handleAudioMessage(string $from, ?string $audioUrl): void
    {
        // TODO: Audio verarbeiten
        error_log("Audio von {$from}: {$audioUrl}");
    }

    private function processStatusUpdate(array $data): void
    {
        $messageId = $data['message_id'];
        $status = $data['status'];        // SENT, DELIVERED, READ, FAILED
        $deliveredAt = $data['delivered_at'] ?? null;
        $readAt = $data['read_at'] ?? null;

        // TODO: Nachrichtenstatus in DB aktualisieren
        error_log("Status Update: Message {$messageId} -> {$status}");
    }
}
```

---

## Anhänge herunterladen

Alle Media-Dateien (Bilder, Dokumente, Videos, Audio) werden automatisch vom WhatsApp Microservice heruntergeladen und unter einer öffentlichen URL bereitgestellt.

**URL-Format:**
```
https://whatsapp.example.com/media/{media_id}.{extension}
```

**Beispiele:**
- Bild: `https://whatsapp.example.com/media/880148831014543.jpg`
- PDF: `https://whatsapp.example.com/media/123456789.pdf`
- Video: `https://whatsapp.example.com/media/987654321.mp4`

Die URLs sind öffentlich zugänglich und können direkt heruntergeladen werden:

```php
// Bild herunterladen
$imageUrl = $payload['image']['link'];
$imageContent = file_get_contents($imageUrl);

// Als Datei speichern
file_put_contents('/path/to/save/image.jpg', $imageContent);
```

---

## Event-Typen

| Event | Beschreibung |
|-------|--------------|
| `message.received` | Neue eingehende Nachricht |
| `message.status_updated` | Status-Update (sent, delivered, read, failed) |

### Status Update Payload

```json
{
  "event": "message.status_updated",
  "team_id": 2,
  "timestamp": 1764686800,
  "data": {
    "message_id": 15,
    "conversation_id": 1,
    "status": "READ",
    "delivered_at": "2025-12-02T15:50:00+01:00",
    "read_at": "2025-12-02T15:51:30+01:00"
  }
}
```

---

## Response Format

Der Webhook erwartet eine erfolgreiche Antwort (HTTP 2xx):

```json
{
  "status": "success",
  "received_at": "2025-12-02T14:19:02+00:00"
}
```

Bei Fehlern (HTTP 4xx/5xx) wird der Webhook-Aufruf **nicht** wiederholt.

---

## Team IDs

| Team ID | WhatsApp Nummer | Beschreibung |
|---------|-----------------|--------------|
| 1 | +43000000001 | Team 1 |
| 2 | +43000000002 | Team 2 (Partner) |

---

## Fehlerbehandlung

Stelle sicher, dass dein Endpoint:

1. **Schnell antwortet** (< 5 Sekunden Timeout)
2. **HTTP 200** bei erfolgreicher Verarbeitung zurückgibt
3. **Den Token validiert** bevor Daten verarbeitet werden
4. **Idempotent ist** - dieselbe Nachricht kann mehrfach gesendet werden (prüfe `message_id`)

---

## Kontakt

Bei Fragen zur Integration wende dich an das Entwicklerteam.

---

# Teil 2: Nachrichten senden (Partner → WhatsApp)

## API Basis-URL

```
https://whatsapp.example.com/v1
```

## Authentifizierung

Alle API-Anfragen müssen über den `X-Team-Id` Header oder im Body authentifiziert werden.

---

## 1. Textnachricht senden

### Endpoint

```
POST /v1/messages/send
```

### Request

```json
{
  "conversation_id": 1,
  "team_id": 2,
  "to": "4369911221946",
  "type": "text",
  "body": "Hallo! Wie kann ich Ihnen helfen?"
}
```

### Response

```json
{
  "id": 15,
  "status": "PENDING"
}
```

**Hinweis:** Die Nachricht wird asynchron versendet. Der Status ändert sich zu `SENT`, `DELIVERED`, `READ` oder `FAILED`.

---

## 2. Bild senden

### Request

```json
{
  "conversation_id": 1,
  "team_id": 2,
  "to": "4369911221946",
  "type": "image",
  "body": "Hier ist das gewünschte Bild",
  "payload_json": {
    "image": {
      "link": "https://example.com/image.jpg",
      "caption": "Produktbild"
    }
  }
}
```

**Felder:**
- `payload_json.image.link`: Öffentlich zugängliche URL zum Bild
- `payload_json.image.caption`: Optionale Bildunterschrift

---

## 3. Dokument senden

### Request

```json
{
  "conversation_id": 1,
  "team_id": 2,
  "to": "4369911221946",
  "type": "document",
  "body": "",
  "payload_json": {
    "document": {
      "link": "https://example.com/rechnung.pdf",
      "filename": "Rechnung_2025.pdf",
      "caption": "Ihre Rechnung"
    }
  }
}
```

**Felder:**
- `payload_json.document.link`: Öffentlich zugängliche URL zum Dokument
- `payload_json.document.filename`: Angezeigter Dateiname
- `payload_json.document.caption`: Optionale Beschreibung

**Unterstützte Formate:** PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT

---

## 4. Video senden

### Request

```json
{
  "conversation_id": 1,
  "team_id": 2,
  "to": "4369911221946",
  "type": "video",
  "body": "",
  "payload_json": {
    "video": {
      "link": "https://example.com/video.mp4",
      "caption": "Produktvideo"
    }
  }
}
```

**Unterstützte Formate:** MP4, 3GPP (max. 16 MB)

---

## 5. Audio senden

### Request

```json
{
  "conversation_id": 1,
  "team_id": 2,
  "to": "4369911221946",
  "type": "audio",
  "body": "",
  "payload_json": {
    "audio": {
      "link": "https://example.com/audio.mp3"
    }
  }
}
```

**Unterstützte Formate:** AAC, MP4, MPEG, AMR, OGG (max. 16 MB)

---

## 6. Template-Nachricht senden

Für Nachrichten außerhalb des 24-Stunden-Fensters müssen genehmigte Templates verwendet werden.

### Request

```json
{
  "conversation_id": 1,
  "team_id": 2,
  "to": "4369911221946",
  "type": "template",
  "body": "",
  "payload_json": {
    "template": {
      "name": "order_confirmation",
      "language": {
        "code": "de"
      },
      "components": [
        {
          "type": "body",
          "parameters": [
            { "type": "text", "text": "Max Mustermann" },
            { "type": "text", "text": "12345" }
          ]
        }
      ]
    }
  }
}
```

---

## 7. Auf Konversation antworten (Alternative)

### Endpoint

```
POST /v1/conversations/{conversation_id}/reply
```

### Request

```json
{
  "team_id": 2,
  "to": "4369911221946",
  "type": "text",
  "body": "Danke für Ihre Anfrage!"
}
```

---

## PHP Beispiel: Nachrichten senden

```php
<?php

class WhatsAppClient
{
    private string $baseUrl = 'https://whatsapp.example.com/v1';
    
    public function sendTextMessage(int $conversationId, int $teamId, string $to, string $text): array
    {
        return $this->sendMessage($conversationId, $teamId, $to, 'text', $text);
    }
    
    public function sendImage(int $conversationId, int $teamId, string $to, string $imageUrl, string $caption = ''): array
    {
        return $this->sendMessage($conversationId, $teamId, $to, 'image', $caption, [
            'image' => [
                'link' => $imageUrl,
                'caption' => $caption
            ]
        ]);
    }
    
    public function sendDocument(int $conversationId, int $teamId, string $to, string $docUrl, string $filename, string $caption = ''): array
    {
        return $this->sendMessage($conversationId, $teamId, $to, 'document', '', [
            'document' => [
                'link' => $docUrl,
                'filename' => $filename,
                'caption' => $caption
            ]
        ]);
    }
    
    public function sendVideo(int $conversationId, int $teamId, string $to, string $videoUrl, string $caption = ''): array
    {
        return $this->sendMessage($conversationId, $teamId, $to, 'video', '', [
            'video' => [
                'link' => $videoUrl,
                'caption' => $caption
            ]
        ]);
    }
    
    private function sendMessage(int $conversationId, int $teamId, string $to, string $type, string $body, ?array $payloadJson = null): array
    {
        $data = [
            'conversation_id' => $conversationId,
            'team_id' => $teamId,
            'to' => $to,
            'type' => $type,
            'body' => $body,
        ];
        
        if ($payloadJson) {
            $data['payload_json'] = $payloadJson;
        }
        
        $ch = curl_init($this->baseUrl . '/messages/send');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new \Exception("API Error: HTTP {$httpCode} - {$response}");
        }
        
        return json_decode($response, true);
    }
}

// Verwendung
$client = new WhatsAppClient();

// Text senden
$result = $client->sendTextMessage(
    conversationId: 1,
    teamId: 2,
    to: '4369911221946',
    text: 'Hallo! Wie kann ich helfen?'
);
echo "Message ID: " . $result['id'] . "\n";

// Bild senden
$result = $client->sendImage(
    conversationId: 1,
    teamId: 2,
    to: '4369911221946',
    imageUrl: 'https://example.com/product.jpg',
    caption: 'Unser neues Produkt'
);

// PDF senden
$result = $client->sendDocument(
    conversationId: 1,
    teamId: 2,
    to: '4369911221946',
    docUrl: 'https://example.com/invoice.pdf',
    filename: 'Rechnung_2025.pdf',
    caption: 'Ihre Rechnung im Anhang'
);
```

---

## Weitere API Endpoints

### Konversationen abrufen

```
GET /v1/conversations?team_id=2
```

**Response:**
```json
{
  "conversations": [
    {
      "id": 1,
      "team_id": 2,
      "contact_id": 1,
      "channel": "whatsapp",
      "state": "open",
      "created_at": "2025-12-02T14:56:58+01:00",
      "contact": {
        "id": 1,
        "wa_id": "4369911221946",
        "display_name": "Max Mustermann",
        "profile_photo_url": "https://...",
        "last_interaction_at": "2025-12-02T15:40:38+01:00"
      }
    }
  ]
}
```

### Nachrichten abrufen

```
GET /v1/messages?team_id=2&conversation_id=1
```

**Response:**
```json
{
  "messages": [
    {
      "id": 11,
      "conversation_id": 1,
      "team_id": 2,
      "direction": "INBOUND",
      "type": "IMAGE",
      "body": "",
      "status": "RECEIVED",
      "payload_json": { ... },
      "sent_at": "2025-12-02T15:40:38+01:00"
    }
  ]
}
```

### Kontakte abrufen

```
GET /v1/contacts?team_id=2
```

### Sync-Status (für Delta-Sync)

```
GET /v1/sync/status?team_id=2
```

**Response:**
```json
{
  "last_message_id": 15,
  "last_conversation_id": 3,
  "last_contact_id": 5,
  "timestamp": "2025-12-02T15:45:00+01:00"
}
```

Mit `since_id` können nur neue Datensätze abgerufen werden:
```
GET /v1/messages?team_id=2&since_id=10
```

---

## Datei-Anforderungen

| Typ | Max. Größe | Formate |
|-----|------------|---------|
| Bild | 5 MB | JPEG, PNG |
| Dokument | 100 MB | PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, TXT |
| Video | 16 MB | MP4, 3GPP |
| Audio | 16 MB | AAC, MP4, MPEG, AMR, OGG |

**Wichtig:** Alle Dateien müssen über eine **öffentlich zugängliche HTTPS-URL** bereitgestellt werden.

---

## Status-Workflow

```
PENDING → SENT → DELIVERED → READ
              ↘ FAILED
```

Status-Updates werden per Webhook an Partner gesendet:

```json
{
  "event": "message.status_updated",
  "team_id": 2,
  "data": {
    "message_id": 15,
    "status": "DELIVERED",
    "delivered_at": "2025-12-02T15:46:00+01:00"
  }
}
```

---

## 24-Stunden-Regel

WhatsApp erlaubt Freitext-Nachrichten nur innerhalb von **24 Stunden** nach der letzten Kundeninteraktion.

Außerhalb dieses Fensters müssen **Template-Nachrichten** verwendet werden:
- Müssen von Meta genehmigt sein
- Haben vordefinierte Struktur
- Können Parameter enthalten

---

## Fehler-Codes

| HTTP Code | Bedeutung |
|-----------|-----------|
| 200 | Erfolgreich |
| 400 | Fehlende Pflichtfelder |
| 404 | Konversation/Kontakt nicht gefunden |
| 500 | Interner Fehler |

---

## Zusammenfassung

| Aktion | Endpoint | Methode |
|--------|----------|---------|
| Text senden | `/v1/messages/send` | POST |
| Bild senden | `/v1/messages/send` | POST |
| Dokument senden | `/v1/messages/send` | POST |
| Antworten | `/v1/conversations/{id}/reply` | POST |
| Konversationen | `/v1/conversations` | GET |
| Nachrichten | `/v1/messages` | GET |
| Kontakte | `/v1/contacts` | GET |
