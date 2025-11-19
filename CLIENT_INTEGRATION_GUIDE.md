# WhatsApp API - Client Integration Guide

## 1. Einführung

Dieses Dokument beschreibt, wie Sie Ihre Client-Anwendung (CRM, ERP, Helpdesk, etc.) mit unserem WhatsApp-Service verbinden.

**Das Ziel:**
- Sie können Nachrichten an WhatsApp-Nutzer senden.
- Sie empfangen Nachrichten von WhatsApp-Nutzern in Echtzeit.
- Sie erhalten Status-Updates (Gesendet, Gelesen, Fehler).
- Sie können Medien (Bilder, Dokumente) einfach empfangen und senden.

## 2. Architektur-Überblick

Die Kommunikation erfolgt über zwei Wege:

1.  **REST API (Outbound):** Sie rufen unsere API auf, um Nachrichten zu senden oder Daten abzufragen.
2.  **Webhooks (Inbound):** Wir rufen Ihre URL auf, wenn neue Nachrichten oder Status-Updates eintreffen.

**Empfohlener Workflow:**
- Nutzen Sie **Webhooks** als primäre Quelle für neue Nachrichten. Das ist schneller und effizienter als ständiges Abfragen (Polling).
- Nutzen Sie die **REST API** zum Senden von Antworten und zum initialen Laden von Verläufen.

---

## 3. Datenbank-Schema (Empfehlung für Clients)

Damit Sie die Daten sauber verarbeiten können, empfehlen wir folgende Tabellenstruktur in Ihrer Datenbank:

### Tabelle: `whatsapp_contacts`
Speichert die WhatsApp-Nutzer, mit denen Sie kommunizieren.

| Spalte | Typ | Beschreibung |
|--------|-----|--------------|
| `id` | INT (PK) | Ihre interne ID |
| `wa_id` | VARCHAR(50) | Die WhatsApp-ID (Telefonnummer, z.B. `491701234567`). **Wichtig:** Dies ist der eindeutige Identifier. |
| `name` | VARCHAR(255) | Anzeigename des Nutzers (kommt aus dem Webhook) |
| `profile_pic_url` | TEXT | Link zum Profilbild (optional) |
| `last_active_at` | DATETIME | Wann hat der Nutzer zuletzt geschrieben? |

### Tabelle: `whatsapp_messages`
Speichert alle Nachrichten (Ein- und Ausgehend).

| Spalte | Typ | Beschreibung |
|--------|-----|--------------|
| `id` | INT (PK) | Ihre interne ID |
| `wa_message_id` | VARCHAR(100) | Die ID von unserem Service (oder Meta ID). Dient zur Deduplizierung. |
| `contact_id` | INT (FK) | Verweis auf `whatsapp_contacts` |
| `direction` | ENUM | `INBOUND` (vom Kunden) oder `OUTBOUND` (von Ihnen) |
| `type` | VARCHAR(20) | `text`, `image`, `document`, `location`, etc. |
| `body` | TEXT | Der Textinhalt oder die Bildunterschrift |
| `media_url` | TEXT | **Wichtig:** Der Link zum Bild/Dokument (siehe Abschnitt Medien) |
| `status` | VARCHAR(20) | `received`, `sent`, `delivered`, `read`, `failed` |
| `created_at` | DATETIME | Zeitstempel der Erstellung |

---

## 4. Empfangen von Nachrichten (Webhook)

Sie müssen einen HTTP-Endpunkt bereitstellen (z.B. `https://ihre-crm.de/api/whatsapp/webhook`), der POST-Requests akzeptiert.

### Beispiel-Payload (Textnachricht)
```json
{
  "event": "message.received",
  "team_id": 1,
  "data": {
    "message_id": 12345,
    "conversation_id": 987,
    "contact_id": 55,
    "from": "491701234567",
    "type": "text",
    "body": "Hallo, ich habe eine Frage zum Produkt.",
    "timestamp": "2025-11-19T14:30:00+01:00"
  }
}
```

### Beispiel-Payload (Bild/Medien) - **NEU!**
Wenn ein Bild gesendet wird, erhalten Sie jetzt einen **direkten Download-Link**. Sie müssen sich nicht mehr um die WhatsApp-API-Authentifizierung kümmern.

```json
{
  "event": "message.received",
  "team_id": 1,
  "data": {
    "message_id": 12346,
    "conversation_id": 987,
    "contact_id": 55,
    "from": "491701234567",
    "type": "image",
    "body": "Hier ist ein Foto des Schadens",
    "timestamp": "2025-11-19T14:35:00+01:00",
    "payload": {
      "type": "image",
      "image": {
        "id": "987654321",
        "mime_type": "image/jpeg",
        "link": "https://whatsapp.example.com/media/987654321.jpeg"  <-- IHR DOWNLOAD-LINK
      }
    }
  }
}
```

**Ihre Aufgabe im Client:**
1.  Prüfen Sie, ob `payload.image.link` (oder `document.link`) existiert.
2.  Speichern Sie diesen Link in Ihrer Datenbank (`media_url`).
3.  Zeigen Sie das Bild in Ihrer UI direkt über diesen Link an.

---

## 5. Senden von Nachrichten (API)

Um zu antworten, senden Sie einen POST-Request an unseren Service.

**Endpoint:** `POST https://whatsapp.example.com/v1/messages/send`

**Body:**
```json
{
  "team_id": 1,
  "to": "491701234567",
  "body": "Vielen Dank für das Foto. Wir prüfen das.",
  "conversation_id": 987  // Optional, falls bekannt
}
```

---

## 6. Status-Updates (Gelesen-Bestätigung)

Sie erhalten Webhooks, wenn sich der Status Ihrer gesendeten Nachricht ändert.

**Event:** `message.status_updated`

```json
{
  "event": "message.status_updated",
  "data": {
    "message_id": 12346,
    "status": "READ",  // SENT -> DELIVERED -> READ
    "read_at": "2025-11-19T14:40:00+01:00"
  }
}
```

**Ihre Aufgabe:**
Suchen Sie die Nachricht in Ihrer Datenbank anhand der `message_id` und aktualisieren Sie den Status (z.B. für blaue Häkchen in Ihrer UI).

---

## 7. FAQ & Best Practices

**Muss ich Polling (regelmäßiges Abfragen) implementieren?**
Nein, im Normalfall nicht. Das Webhook-System ist zuverlässig und sendet fehlgeschlagene Versuche erneut.
*Optional:* Sie können einmal täglich (z.B. nachts) `/v1/messages` abrufen, um sicherzugehen, dass keine Nachricht durch einen Server-Ausfall verloren ging ("Sync").

**Wie authentifiziere ich den Webhook?**
Jeder Request enthält einen Header `X-Webhook-Signature`. Berechnen Sie den HMAC-SHA256 Ihres Webhook-Secrets mit dem Body und vergleichen Sie ihn. (Siehe `WEBHOOK_DOCUMENTATION.md` für Code-Beispiele).

**Was passiert bei Fehlern?**
Wenn Ihr Server nicht mit HTTP 200 antwortet, versuchen wir es später erneut (Exponential Backoff). Stellen Sie sicher, dass Ihr Webhook-Endpunkt schnell antwortet.
