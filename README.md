# Parcel map of the Jičín district

A web map of cadastral parcels in the Jičín district. Clicking a parcel shows its details.
The backend is plain PHP, the data lives in PostGIS and the map is drawn by MapLibre GL JS.

**Status:** the project skeleton runs. The import, the tiles and the map come next.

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
```

The last command creates the tables. Run it only once.

Then open <http://localhost:8080>. The page lists the versions of PHP, PostgreSQL and PostGIS.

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

A change in a PHP, JS or CSS file is live after a page reload. A change in `Dockerfile` or
`docker/` needs `docker compose up -d --build`.

## Documentation

- [docs/setup.md](docs/setup.md): what every file in the skeleton is for
- [docs/decisions.md](docs/decisions.md): the decision notebook

## Data and licences

- Parcel data: ČÚZK, CC BY 4.0
- MapLibre GL JS 6.23.1: BSD 3-Clause, copy in `public/vendor/maplibre-gl/`
