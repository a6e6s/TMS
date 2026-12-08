## Getting started

Follow these steps to create tickets from your app and track them through the API. Requests and responses use JSON over HTTPS. The base URL is `{base_url}`.

### 1. Get an API token

Open **Source Apps** in the admin panel, choose your app, and click **Issue token**. Copy the token right away, because it is shown only once. Send it on every source-app request:

```http
Authorization: Bearer <token>
```

### 2. Create a ticket

`POST /tickets` with a unique `Idempotency-Key` for each new report, so retries never create duplicates. Include `device_metadata.user_id` so you can list that user's tickets later.

```bash
curl -X POST {base_url}/tickets \
  -H "Authorization: Bearer <token>" \
  -H "Idempotency-Key: $(uuidgen)" \
  -H "Content-Type: application/json" \
  -d '{"title": "Crash on login", "description": "App closes after tapping Sign in", "device_metadata": {"user_id": "u-123"}}'
```

A new ticket returns `202` with a `ticket_number` and a `tracking_token`. The tracking token is shown only once, so store it with the ticket. Repeating a request with the same `Idempotency-Key` returns `200`.

### 3. Track the ticket

Share the `ticket_number` and `tracking_token` with the reporter, or keep them in your app. `GET /tickets/{ticketNumber}` with the `X-Tracking-Token` header returns the current status. Internal notes are never included.

```bash
curl {base_url}/tickets/TCK-48213 \
  -H "X-Tracking-Token: <tracking_token>"
```

### 4. Add a comment

`POST /tickets/{ticketNumber}/comments` with the `X-Tracking-Token` header and a `body` field adds a public reply.

```bash
curl -X POST {base_url}/tickets/TCK-48213/comments \
  -H "X-Tracking-Token: <tracking_token>" \
  -H "Content-Type: application/json" \
  -d '{"body": "Still happening on Android 15"}'
```

### 5. List a user's tickets

`GET /source/tickets?user_id=...` with your bearer token returns the tickets your app created for that user. Use the same `user_id` you sent when creating the ticket.

```bash
curl "{base_url}/source/tickets?user_id=u-123" \
  -H "Authorization: Bearer <token>"
```

### 6. Explore the full reference

Every endpoint, parameter, header, and error response is listed below. Errors use RFC 9457 Problem Details (`application/problem+json`).
