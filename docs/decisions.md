# Decision notebook

One entry per decision: what was decided, what lost, why, and what was surprising.

## Skeleton

### Docker Compose with two containers

- **Decision:** one container for Apache with PHP, one for PostgreSQL with PostGIS.
- **Lost:** installing PHP and PostGIS directly on the computer. Every reviewer would then need the same versions.
- **Surprise:** PostgreSQL 18 images keep their data in a different folder than older ones, so the volume is mounted at `/var/lib/postgresql`.

### Composer without any runtime library

- **Decision:** Composer provides class autoloading and two development tools, PHPUnit and PHPStan. The application itself uses no PHP package.
- **Lost:** a framework or a routing package. The application has only four kinds of URL, and the router is one short class.

### A copy of MapLibre in the repository

- **Decision:** the library files are committed in `public/vendor/maplibre-gl/`.
- **Lost:** loading from a CDN, which makes the demo depend on another server, and npm, which adds a tool only to copy three files.

### Database password in compose.yaml

- **Decision:** the password `parcels` is written openly in the file.
- **Why:** the database has no port open to the computer or the network, so only the app container can reach it. A real deployment would need a secret.
