# Parcel map of the Jičín district

A web map of cadastral parcels in the Jičín district. Clicking a parcel shows its details.
The backend is plain PHP, the data lives in PostGIS and the map is drawn by MapLibre GL JS.

**Status:** the map works for the whole district: 240 cadastral units with about 271,500 parcels. They can be filtered
by type of land and by area. A search comes next.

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
docker compose exec app php bin/track-district.php 3604
docker compose exec app php bin/import.php
```

The two `psql` commands create the tables. Run each only once, in this order. The next command loads the
names of all 13,073 Czech cadastral units with their municipality, district and region. `track-district.php` marks
the 240 units of the Jičín district (code 3604), and `import.php` downloads the marked units from ČÚZK.
Expect the import to take 10 minutes or more. If it is interrupted, run it again: finished units are skipped.

For a quick look, leave out `track-district.php` and import only four units in about a minute:

```bash
docker compose exec app php bin/import.php 776530 659541 740225 641243
```

Then open <http://localhost:8080>. The map starts over the imported units. Zoom in to see the parcels, and click one
for its details. The box at the bottom left chooses which parcels are drawn, by type of land and minimum area. The street background comes from OpenStreetMap and needs internet access.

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
| `docker compose exec app php bin/track-district.php 3604` | Mark all units of a district. Downloads nothing |
| `docker compose exec app php bin/import.php` | Import or update all marked units |
| `docker compose exec app php bin/import.php 776530` | One unit, or more codes separated by spaces |
| `docker compose exec app php bin/import.php --force 776530` | Import even if the file is unchanged or has lost over 20% of its parcels |
| `docker compose exec app php bin/import-unit-list.php` | Refresh the list of units, municipalities, districts and regions. No parcels |

Each unit ends as `imported`, `unchanged` or `failed`. A failed unit keeps its old data and does not stop the others.
A unit imported by its code is also marked, so later updates include it.

## Speed

Measured with the whole district, on a Linux machine in the cloud. *New* means built by the database, *saved* means
read from the disk. Sizes are compressed, as they travel to the browser.

| Tile | Parcels in it | Size | New | Saved |
|---|---|---|---|---|
| Jičín, zoom 13 (`/tiles/13/4445/2762.mvt`) | about 10,700 | 416 kB | 0.12 s | 0.05 s |
| Jičín, zoom 14 (`/tiles/14/8890/5525.mvt`) | about 4,500 | 191 kB | 0.08 s | 0.03 s |
| Most of the district, zoom 10 (`/tiles/10/555/345.mvt`) | units only | 66 kB | 0.06 s | 0.02 s |

The database takes 138 MB.

## Documentation

- [docs/setup.md](docs/setup.md): what every file in the skeleton is for
- [docs/decisions.md](docs/decisions.md): the decision notebook

## Data and licences

- Parcel data: ČÚZK, CC BY 4.0
- Street background: © OpenStreetMap contributors, loaded from their server by the browser
- MapLibre GL JS 6.23.1: BSD 3-Clause, copy in `public/vendor/maplibre-gl/`
