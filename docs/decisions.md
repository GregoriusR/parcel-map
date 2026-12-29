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

## Administrative levels

### Region, district and municipality as three tables

- **Decision:** each level is a table with official codes as keys, and `cadastral_unit` gets `municipality_code`. `parcel` stays as it is.
- **Lost:** a district code on every parcel. It would repeat the same fact millions of times and could contradict the unit.
- **Lost:** one table for all levels with a `parent` column. The database could then not stop a unit from pointing directly to a region.

### Prague has no district

- **Decision:** `district_code` may be empty, and `municipality` also holds `region_code`, so Prague's region is still known.
- **Risk:** the two columns could disagree. A foreign key over both of them prevents it: a municipality can only have the region of its district.
- **Surprise:** the ČÚZK list leaves the district empty for all 112 units in Prague.

### A unit can be listed without being imported

- **Decision:** `cadastral_unit` holds all 13,073 units, but only some have an outline and parcels. A check allows both `geom` and `imported_at`, or neither.
- **Lost:** a separate table for listed units. Importing a unit would then mean moving it between tables.
- **Consequence:** the map and the API must ask only for units with `imported_at`.

### `is_tracked` marks the units we keep up to date

- **Decision:** importing a unit sets it to `true`. Later, a district can be switched on before its files are downloaded.
- **Used by:** `bin/track-district.php` sets it for a district, and `bin/import.php` imports the units that have it.

### Units that disappear from the list stay

- **Decision:** the list import adds and changes rows, and never deletes.
- **Why:** a unit may still have parcels here, and an incomplete list must not remove them.

### A second SQL file instead of a changed schema.sql

- **Decision:** each change of the tables is a new numbered file, and the files run in order.
- **Lost:** editing `schema.sql`. A database that already holds parcels would then have to be deleted and imported again.

## Parcel details

### Parcel details have their own URL

- **Decision:** `/api/parcels/{id}` returns the details of one parcel as JSON. The map will ask for them after a click.
- **Lost:** sending all details with the map itself. Every tile would carry text that hardly anyone reads.

### The database joins the names

- **Decision:** one SQL query returns the parcel together with its unit, municipality, district and region.
- **Lost:** a separate query for each level, which means five trips to the database instead of one.

## Map tiles

### PostGIS builds the tiles

- **Decision:** one SQL query returns a finished vector tile. PHP only passes it on.
- **Lost:** reading the shapes into PHP and encoding them there. It would be slower and much more code.
- **Lost:** sending all parcels as one GeoJSON file. The browser would have to load the whole district before drawing anything.

### Units up to zoom 12, parcels from zoom 13

- **Decision:** the content of a tile depends on its zoom.
- **Why:** further out, a typical building plot is smaller than one pixel, but it would still have to be sent.

### Finished tiles are saved on the disk

- **Decision:** a tile is built once and saved in a folder named after the time of the last import.
- **Lost:** deleting the tiles at the end of an import. A tile built during the import could then be saved after the deletion and stay wrong.
- **Limit:** this expects imports to run one after another. With parallel imports, the latest time may not change when the slower one ends.

## Map page

### Plain JavaScript in three files

- **Decision:** `map.js`, `panel.js` and `names.js` are JavaScript modules that the browser loads directly.
- **Lost:** React or Vue. They need a build step, and the page has only one map and one panel.

### OpenStreetMap as the background

- **Decision:** the street images come from OpenStreetMap's own server.
- **Lost:** Mapy.cz and Mapbox, which need a key.
- **Limit:** there is no guarantee that the server is available. A real product would need another provider.

### Czech page, English code

- **Decision:** all visible words are Czech. The names of land types and uses come from ČÚZK's code lists.
- **Why:** the users are Czech, and these terms are official.

### Browsers keep tiles for a year

- **Decision:** the tile URL contains the time of the last import. The browser may keep such a tile, because after an import the URL is different.
- **Lost:** a short time limit, such as one hour. Tiles would be loaded again without need, and could still be old.
- **Detail:** the server allows this only for the current version. A page opened before an import cannot store new data under the old version.

### No owner in the panel

- **Decision:** the panel links to the parcel in Nahlížení do KN.
- **Why:** the open data of ČÚZK contains no owners.

## Whole district

### The database decides which units are imported

- **Decision:** `bin/import.php` without codes takes the units marked with `is_tracked`. `config/cadastral-units.php` is gone.
- **Lost:** 240 codes in a file. The database already knows which units belong to the district, and two lists could disagree.

### Marking and importing are two commands

- **Decision:** `bin/track-district.php` only marks, `bin/import.php` only imports.
- **Why:** marking is done once, importing is repeated. A scheduler needs just the second command.

### Units are imported one after another

- **Decision:** one process, one unit at a time.
- **Lost:** several imports at once. Three were about three times faster in a trial, but the saved tiles depend on imports not overlapping, and 10 minutes are needed only for the first import.

### Is any parcel missing?

- **Check:** we have 271,496 parcels (29 December 2026). ČÚZK's overview of land types has 271,995 for the same 240 units on 1 October 2026, a difference of 0.2%. In 147 units the numbers are identical.
- **Surprise:** the number of parcels falls: 279,123 on 1 January 2025 and 276,683 on 1 January 2026. The likely reason is land consolidation (pozemkové úpravy), which joins small fields into larger ones.
- **Source:** <https://services.cuzk.cz/sestavy/uhdp/>

## Filter

### The browser filters, not the server

- **Decision:** the type and area of each parcel are already in the tiles, so MapLibre only leaves out the parcels that do not match.
- **Lost:** a filter in SQL. Every combination of choices would need its own tiles, and the saved ones could not be used.
- **Limit:** it works from zoom 13, where the tiles contain parcels. A list of all matching parcels in the district would need the server.

### The legend is the filter

- **Decision:** each colour in the legend has a checkbox.
- **Lost:** a separate filter box. It would repeat the same ten names.

### Parcels that do not match are hidden

- **Decision:** they disappear completely and cannot be clicked.
- **Lost:** drawing them faded. The map stays full, and a click could still open a parcel that the user has filtered out.
- **Exception:** the red outline of an open parcel stays, because the panel still describes it.
