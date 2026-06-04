# MEO GeoSys Mobile Backend

Separate mobile backend for the client polygon-capture application flow.

## Features
- Token-based authentication
- Walk-and-capture lot corner polygon submission
- Polygon centroid and area calculation
- Attachment upload endpoint
- Automatic bridge sync into the existing host `applications` table

## Routes
- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `GET /api/v1/me`
- `GET /api/v1/applications`
- `POST /api/v1/applications`
- `GET /api/v1/applications/{id}`
- `POST /api/v1/applications/{id}/attachments`
