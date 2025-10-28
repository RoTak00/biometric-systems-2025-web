# Temporary README (AI-Generated)

This README was drafted automatically by an AI assistant to describe the current structure and purpose of the project.  
It is intended as a temporary document until a finalized version is written by the project maintainer.

---

# Signature Detection Research

A web-based system for collecting digitally written signatures for research on biometric recognition and handwriting dynamics.  
The platform records how users sign both on a computer (mouse or trackpad) and on a mobile device (touchscreen or stylus), allowing comparisons between devices.

---

## Overview

Participants draw their signatures on a fullscreen canvas.  
Each signature is stored as a timestamped series of `(x, y, t)` points — one JSON file per user, plus corresponding images.

Data is anonymous and contains no personal identifiers.  
Each participant is identified only by a randomly generated GUID.

---

## Features

- Collects multiple signature samples per user (default: 5)
- Exports structured JSON and PNG images
- Anonymous by design (no personal data, no login)
- PC-to-mobile continuation via secure QR code
- Smooth, real-time stroke rendering on canvas
- Server-side PNG rendering using the GD extension

---

## Data Flow

1. **Start on PC**  
   The user opens `/` on a desktop computer and provides several signature samples using a mouse or trackpad.  
   A unique GUID is generated and assigned to the session.

2. **Continue on Mobile**  
   After submitting, the thank-you page displays a QR code containing a secure link such as:  
   `/collect/signature?guid=<id>&m=1&exp=<timestamp>&sig=<hmac>`  
   Scanning it opens the mobile capture interface, linked to the same base GUID.

3. **Storage**
   - `/system/storage/signatures/<guid>.json` – desktop data
   - `/system/storage/signatures/<guid>-mobile.json` – mobile data
   - Each with rendered images: `<guid>-00.png`, `<guid>-mobile-00.png`, etc.

---

## Server Requirements

- PHP 8.1 or newer, with GD enabled
- Apache or Nginx
- Writable directory: `system/storage/signatures/`

Ensure that `system/storage/` is **not publicly accessible** from the web.

Example permissions:

```bash
mkdir -p system/storage/signatures
chown www-data:www-data system/storage/signatures
chmod 775 system/storage/signatures
```

---

## Privacy and Ethics

- No personal or identifying data is collected.
- A cookie is used only to store a local anonymous GUID.
- QR codes include a time-limited, HMAC-signed unlock token to allow secure continuation on mobile.
- Data is stored solely for research purposes.
- Users may view or delete their data using their submission ID.

---

## Configuration

### Environment Variable

Set a strong secret key in your environment or configuration file:

```
MOBILE_LINK_SECRET=d9e67a3afbbac95b5b8e23a56b35c4cfb24d776bcff2e9b36a1b2b715a3d8a7f
```

### QR Link Format

```
https://example.com/collect/signature?guid=abcd1234&m=1&exp=1730147200&sig=5f89...
```

- `guid` – base user identifier
- `m` – indicates a mobile capture link
- `exp` – expiration timestamp
- `sig` – HMAC signature for validation

---

## Testing Procedure

1. Open `/collect/signature` on a desktop.
2. Complete the sample submissions and submit.
3. On the thank-you page, scan the QR code using a mobile device.
4. Submit again from mobile — the system will save data as `<guid>-mobile.json`.

---

## Example JSON Structure

```json
{
  "createdAt": "2025-10-27T18:25:43Z",
  "device": {
    "userAgent": "...",
    "screen": {"w":1920,"h":1080,"dpr":1}
  },
  "targetSamples": 5,
  "samples": [
    {"startedAt":1234,"strokes":[{"points":[{"x":..., "y":..., "t":...}]}]}
  ]
}
```

---

## Author

Developed by **Robert Takacs**  
Faculty of Mathematics and Informatics, University of Bucharest
2025
