# IoT Weather Station Dashboard

PHP dashboard connected to the MongoDB database `IoTWheatherStation` and its `IoTWheatherStation` collection.

## Features

- PHP + MongoDB connection
- Authenticated POST endpoint for sensor readings
- Average temperature, humidity, and pressure metrics
- Responsive grid layout for reading cards
- Recent sensor readings from MongoDB

## Run locally

1. Install PHP with the MongoDB extension enabled (`extension=mongodb` in `php.ini`).
2. Install Composer and the project dependency:

```bash
composer install
```

3. Create a local config file from the example:

```powershell
Copy-Item mongodb.config.example.php mongodb.config.local.php
```

Edit `mongodb.config.local.php` with your MongoDB URI. This file is excluded from Git; do not remove it from `.gitignore`.

4. Start the local development server:

```bash
php -S localhost:8000
```

5. Open the browser at `http://localhost:8000`.

For automatic offline detection during local development, start the worker in a second terminal:

```powershell
php scripts/device-presence-worker.php
```

The Docker deployment starts this worker and Apache together under Supervisor.

## Receive readings

Set `TOKEN` and `DELETE_TOKEN` in Render (each at least 32 characters). For local development, set them in `mongodb.config.local.php`. Generate each secret locally with:

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Copy the result into the `apiToken` setting. Send a `POST` request to `/api/readings.php` with a Bearer token and JSON body:

```powershell
$headers = @{ Authorization = "Bearer <your-local-api-token>" }
$body = @{
	idDevice = 1
	temp = 23.7
	humity = 51
	pressure = 25.4
	timestamp = (Get-Date).ToUniversalTime().ToString("o")
} | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/readings.php" `
	-Method Post -Headers $headers -ContentType "application/json" -Body $body
```

`idDevice`, `temp`, `humity`, and `pressure` are required. `timestamp` defaults to the current UTC time. The server assigns `idLecture` with an atomic counter initialized from the largest existing reading ID, so do not include it in the request. The endpoint rejects device IDs without a descriptive device record and returns HTTP `201` when the reading is stored. Use HTTPS when exposing the endpoint beyond local development.

## Validate a device

Use the same Bearer token to check whether a device is registered:

```powershell
$headers = @{ Authorization = "Bearer <your-local-api-token>" }
Invoke-RestMethod -Uri "http://localhost:8000/api/readings.php?idDevice=1" `
	-Method Get -Headers $headers
```

`idDevice` is required and must be a positive integer. A registered device returns HTTP `200` with `{"ok":true,"exists":true,"idDevice":1}`; an unregistered device returns HTTP `404` with `{"ok":true,"exists":false}`. This endpoint does not return sensor readings.

## Manage devices

Both device endpoints use the same Bearer token as the readings API and store device metadata in the configured collection. Device IDs are supplied by the client. `descripcion` is required and must contain 1 to 200 characters.

Register a device with `POST /api/create-device.php`:

```powershell
$headers = @{ Authorization = "Bearer <your-local-api-token>" }
$body = @{ idDevice = 2; descripcion = "Sensor exterior" } | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/create-device.php" `
	-Method Post -Headers $headers -ContentType "application/json" -Body $body
```

Update a registered device's description or status with `PUT /api/update-device.php`:

```powershell
$body = @{ idDevice = 2; status = $false } | ConvertTo-Json

Invoke-RestMethod -Uri "http://localhost:8000/api/update-device.php" `
	-Method Put -Headers $headers -ContentType "application/json" -Body $body
```

For updates, send `idDevice` and at least one of `descripcion`, `status`, or `enLinea`. `status` must be a boolean (`$true` for active, `$false` for inactive); status and connectivity may be updated together. Creation returns HTTP `201`; an already registered ID returns `409`. Updating returns HTTP `200`, or `404` if no device metadata exists for that ID.
New devices are registered as active by default (`status: true`).
New devices start offline (`enLinea: false`). Send a heartbeat to `/api/device-heartbeat.php` every minute. A background worker checks every five seconds and stores `enLinea: false` when a device has not notified in the last three minutes.

Deleting a reading from the dashboard requires the separate `DELETE_TOKEN`. The delete endpoint also validates a session CSRF token and only removes documents that match a reading's shape.

## Project structure

- `index.php` - Main dashboard page
- `api/readings.php` - Authenticated reading ingestion (`POST`) and device query (`GET`) endpoint
- `api/create-device.php` - Authenticated device registration (`POST`)
- `api/update-device.php` - Authenticated device update (`PUT`)
- `api/device-heartbeat.php` - Authenticated device heartbeat (`POST`)
- `api/delete-reading.php` - Protected reading deletion endpoint
- `api/device-common.php` - Shared device API authorization and input validation
- `includes/device-status.php` - Device heartbeat and online timeout helpers
- `docs/API.md` - Complete reference for the available endpoints
- `includes/db.php` - MongoDB connection helper
- `mongodb.config.example.php` - Safe MongoDB config template
- `mongodb.config.local.php` - Local MongoDB credentials (not committed)
- `assets/style.css` - Dashboard styling

## Notes

The dashboard uses the collection fields `temp`, `humity`, `pressure`, `timestamp`, and `idDevice`. The collection does not currently include a weather-condition field, so the dashboard shows sensor readings and metrics instead.
