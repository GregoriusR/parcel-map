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

## Data import

### Shapes stored in the projection of the web map

- **Decision:** `geom` uses EPSG:3857, and the import converts the coordinates once.
- **Lost:** keeping the original EPSG:4258. The conversion would then run for every map tile, while the user waits.
- **Consequence:** areas calculated from `geom` are about 2.5 times too large here, so the official `area_m2` is stored and shown.

### ČÚZK's parcel id as the primary key

- **Decision:** `parcel.id` is the number from the source, stored as `bigint` because it does not fit into `integer`.
- **Lost:** our own numbering. Ids would change with every import, and a link to a parcel would stop working.

### Downloading to a temporary name

- **Decision:** the file is saved as `776530.zip.part` and renamed when it is complete.
- **Lost:** writing directly to `776530.zip`. After a lost connection, half a file would look like a whole one.

### Reading the XML as a stream

- **Decision:** `XMLReader` walks through the file, and only one parcel at a time becomes a DOM tree.
- **Lost:** SimpleXML or DOM for the whole file. Jičín has 239 MB of XML, and a tree in memory is larger still.
- **Lost:** unpacking the ZIP to the disk. PHP can read the XML inside it through a `zip://` address.
- **Surprise:** `XMLReader::read()` returns `false` both at the end of the file and after an error. Without asking for the last error, half a file would look like a small unit.

### Swapping the coordinates

- **Decision:** the import turns "latitude longitude" into "longitude latitude".
- **Why:** ČÚZK follows the official definition of EPSG:4258, PostGIS always expects x (longitude) first. Without the swap, Jičín would lie in Yemen.

### One transaction for each unit

- **Decision:** delete the old parcels, insert the new ones, count them, and only then commit.
- **Lost:** saving each parcel immediately. A failure in the middle would leave a unit with half of its parcels.
- **Consequence:** the map shows the old data until the last moment, and then the new data.

### Updates ask first whether the file changed

- **Decision:** we store the ETag, a version mark that ČÚZK sends with each file, and send it back next time. The answer 304 means "not modified", and nothing is downloaded.
- **Lost:** comparing dates or downloading everything again. A daily run over 240 units would mostly repeat work.

### An update may not lose more than 20% of the parcels

- **Decision:** a bigger fall stops the import of that unit, and `--force` allows it.
- **Why:** a valid but incomplete file would otherwise quietly delete parcels. The limit of 20% is an estimate, not a measured value.

### A lock for each unit

- **Decision:** PostgreSQL holds an advisory lock while a unit is being imported. A second import of the same unit ends as failed.
- **Lost:** a lock file. It stays behind after a crash, while the database frees its lock when the connection ends.

### One class for every way of starting an import

- **Decision:** `ParcelImporter` takes a unit code and returns a result. It prints nothing and reads no arguments.
- **Why:** a daily scheduler can run `bin/import.php`, and a later admin page can call the same class.
