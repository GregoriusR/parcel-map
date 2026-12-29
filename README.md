# Parcel map of the Jičín district

A web map of cadastral parcels in the Jičín district. Clicking a parcel shows its details.
The backend is plain PHP, the data lives in PostGIS and the map is drawn by MapLibre GL JS.

**Status:** the map works for four cadastral units. The whole district, a filter and a search come next.

## Requirements

- Docker with Docker Compose (Docker Desktop on Windows and macOS)
- Internet access for the first build

PHP, Composer and PostgreSQL do not have to be installed: they run in containers.

## Start

Run these in the project folder:

```bash
docker compose build
docker compose run --rm app composer install
docker compose up -d
docker compose exec db psql -U parcels -f database/schema.sql
docker compose exec db psql -U parcels -f database/002-administrative-levels.sql
docker compose exec app php bin/import-unit-list.php
docker compose exec app php bin/import.php
```

The two `psql` commands create the tables. Run each only once, in this order. The next command loads the
names of all 13,073 Czech cadastral units with their municipality, district and region. The last one downloads
Valdice, Jičín, Robousy and Holín from ČÚZK and saves their 17,577 parcels (28 December 2026).

Then open <http://localhost:8080>. The map starts over the imported units. Zoom in to see the parcels, and click one
for its details. The street background comes from OpenStreetMap and needs internet access.

If port 8080 is taken, or you use Linux and `id -u` does not print 1000, copy `.env.example`
to `.env` and change the values there.

## Everyday commands

| Command | What it does |
|---|---|
| `docker compose up -d` | Start |
| `docker compose down` | Stop. The database content stays |
| `docker compose down -v` | Stop and **delete the database content** |
| `docker compose logs -f app` | Follow the Apache and PHP log |
| `docker compose exec app composer test` | Run the unit tests |
| `docker compose exec app composer analyse` | Run the static analysis (PHPStan) |
| `docker compose exec db psql -U parcels` | Open the database console |

A change in a PHP, JS or CSS file is live after a page reload. If an old JS or CSS file stays, press Ctrl+F5. A change in `Dockerfile` or
`docker/` needs `docker compose up -d --build`.

## Import and update

The same command does the first import and every update.

| Command | What it does |
|---|---|
| `docker compose exec app php bin/import.php` | All units listed in `config/cadastral-units.php` |
| `docker compose exec app php bin/import.php 776530` | One unit, or more codes separated by spaces |
| `docker compose exec app php bin/import.php --force 776530` | Import even if the file is unchanged or has lost over 20% of its parcels |
| `docker compose exec app php bin/import-unit-list.php` | Refresh the list of units, municipalities, districts and regions. No parcels |

Each unit ends as `imported`, `unchanged` or `failed`. A failed unit keeps its old data and does not stop the others.

## Documentation

- [docs/setup.md](docs/setup.md): what every file in the skeleton is for
- [docs/decisions.md](docs/decisions.md): the decision notebook

## Data and licences

- Parcel data: ČÚZK, CC BY 4.0
- Street background: © OpenStreetMap contributors, loaded from their server by the browser
- MapLibre GL JS 6.23.1: BSD 3-Clause, copy in `public/vendor/maplibre-gl/`
