# What every file in the skeleton is for

## How a request travels

1. The browser asks for `http://localhost:8080/`. Docker passes port 8080 of the computer to port 80 of the `app` container.
2. Apache looks for a real file in `public/`. If there is one, such as a CSS file, Apache returns it and PHP never runs.
3. Otherwise `FallbackResource` in `docker/apache.conf` hands the request to `public/index.php`.
4. `index.php` loads `bootstrap.php`, which creates all objects, and takes the router from them.
5. The router compares the URL with its routes and calls the matching controller method.
6. The controller returns a `Response`, and `index.php` sends it to the browser.

## Docker

| File | Purpose |
|---|---|
| `compose.yaml` | Describes the two containers, their network, ports and stored data |
| `Dockerfile` | Builds the `app` image: official PHP with Apache, plus two PHP extensions and Composer |
| `docker/apache.conf` | Publishes only `public/`, sends other URLs to `index.php`, compresses tiles and JSON |
| `.dockerignore` | Keeps everything the image does not need out of the build |
| `.env.example` | Optional settings: port, and the Linux user id |

Four details worth being able to explain:

- **The code is mounted, not copied.** The container sees the project folder itself, so an edit is live at once.
- **The database has a named volume, `db-data`.** Containers can be deleted and recreated. The volume keeps the data.
- **The healthcheck** makes the app wait until the database really accepts connections, not only until its container has started.
- **The `user` line** runs the app under your user id. On Linux, files created by PHP or Composer would otherwise belong to root.

## Database

| File | Purpose |
|---|---|
| `database/schema.sql` | Creates the tables `cadastral_unit` and `parcel` and their indexes |
| `database/002-administrative-levels.sql` | Adds `region`, `district` and `municipality`, and two columns in `cadastral_unit`. Run after `schema.sql` |

`compose.yaml` mounts the folder `database/` into the `db` container, so that `psql` can read the file there.
Each file is one transaction: if any part fails, nothing changes.

## PHP

| File | Purpose |
|---|---|
| `composer.json` | Required PHP version and extensions, development tools, and the rule that class `App\Http\Router` is in `src/Http/Router.php` |
| `composer.lock` | Exact versions of the tools. Commit it, so everyone installs the same ones |
| `bootstrap.php` | Creates every object and connects them. Returns those that `public/index.php` and `bin/import.php` need |
| `public/index.php` | The only PHP file the web server runs |
| `src/Http/Request.php` | What came in: method, path, query |
| `src/Http/Response.php` | What goes out: body, status, content type |
| `src/Http/Router.php` | Matches a URL to a handler |
| `src/Http/StatusController.php` | The temporary start page. It proves that PHP reaches PostGIS |
| `src/Http/ParcelController.php` | Answers `/api/parcels/{id}`: one parcel as JSON |
| `src/Http/TileController.php` | Answers `/tiles/{z}/{x}/{y}.mvt`: one map square |
| `src/Tile/TileCoordinate.php` | Zoom, column and row of a square. Refuses impossible ones |
| `src/Tile/TileCache.php` | Saves finished tiles in `var/tiles/` and finds them again |
| `src/Repository/TileRepository.php` | The SQL that builds a tile |
| `bin/import.php` | The import command: reads the arguments, prints the results |
| `bin/import-unit-list.php` | Loads the names of all units, municipalities, districts and regions |
| `config/cadastral-units.php` | Units imported when no code is given |
| `src/Import/ParcelImporter.php` | Updates one unit: decides what happens and in which order |
| `src/Import/UnitListImporter.php` | Updates the levels above the units, in one transaction |
| `src/Import/UnitListReader.php`, `UnitListRow.php` | Turns the CSV list into objects |
| `src/Import/CuzkClient.php` | Downloads one ZIP from a folder on the ČÚZK server |
| `src/Import/DownloadedFile.php` | Where that ZIP is, and its version |
| `src/Import/GmlReader.php` | Turns the XML into objects |
| `src/Import/ImportResult.php`, `ImportStatus.php` | How the import ended: imported, unchanged or failed |
| `src/Domain/CadastralUnit.php`, `Parcel.php`, `LandType.php` | The data itself, without SQL or XML |
| `src/Repository/CadastralUnitRepository.php`, `ParcelRepository.php` | All SQL for the two tables |
| `src/Repository/UnitListRepository.php` | All SQL that saves the unit list |
| `tests/Http/RouterTest.php` | Unit tests of the router |
| `tests/Tile/TileCoordinateTest.php` | Unit tests of the limits of zoom, column and row |
| `tests/Import/GmlReaderTest.php` | Unit tests of the reader, on `valdice-sample.xml` cut from the real file |
| `tests/Import/UnitListReaderTest.php` | Unit tests of the list reader, on two rows from the real list |
| `phpunit.xml`, `phpstan.neon` | Settings of the two development tools |
### Extensions

| Extension | Used for | Where it comes from |
|---|---|---|
| `pdo_pgsql` | Talking to the database | Added in the `Dockerfile` |
| `zip` | Opening the ČÚZK ZIP files | Added in the `Dockerfile` |
| `curl` | Downloading them | Already in the PHP image |
| `xmlreader`, `dom` | Reading the large XML piece by piece | Already in the PHP image |
| `iconv` | Turning the Windows-1250 list into UTF-8 | Already in the PHP image |

## Git

| File | Purpose |# What every file in the skeleton is for

## How a request travels

1. The browser asks for `http://localhost:8080/`. Docker passes port 8080 of the computer to port 80 of the `app` container.
2. Apache looks for a real file in `public/`. If there is one, such as a CSS file, Apache returns it and PHP never runs.
3. Otherwise `FallbackResource` in `docker/apache.conf` hands the request to `public/index.php`.
4. `index.php` loads `bootstrap.php`, which creates all objects, and takes the router from them.
5. The router compares the URL with its routes and calls the matching controller method.
6. The controller returns a `Response`, and `index.php` sends it to the browser.

## Docker

| File | Purpose |
|---|---|
| `compose.yaml` | Describes the two containers, their network, ports and stored data |
| `Dockerfile` | Builds the `app` image: official PHP with Apache, plus two PHP extensions and Composer |
| `docker/apache.conf` | Publishes only `public/`, sends other URLs to `index.php`, compresses tiles and JSON |
| `.dockerignore` | Keeps everything the image does not need out of the build |
| `.env.example` | Optional settings: port, and the Linux user id |

Four details worth being able to explain:

- **The code is mounted, not copied.** The container sees the project folder itself, so an edit is live at once.
- **The database has a named volume, `db-data`.** Containers can be deleted and recreated. The volume keeps the data.
- **The healthcheck** makes the app wait until the database really accepts connections, not only until its container has started.
- **The `user` line** runs the app under your user id. On Linux, files created by PHP or Composer would otherwise belong to root.

## Database

| File | Purpose |
|---|---|
| `database/schema.sql` | Creates the tables `cadastral_unit` and `parcel` and their indexes |
| `database/002-administrative-levels.sql` | Adds `region`, `district` and `municipality`, and two columns in `cadastral_unit`. Run after `schema.sql` |

`compose.yaml` mounts the folder `database/` into the `db` container, so that `psql` can read the file there.
Each file is one transaction: if any part fails, nothing changes.

## PHP

| File | Purpose |
|---|---|
| `composer.json` | Required PHP version and extensions, development tools, and the rule that class `App\Http\Router` is in `src/Http/Router.php` |
| `composer.lock` | Exact versions of the tools. Commit it, so everyone installs the same ones |
| `bootstrap.php` | Creates every object and connects them. Returns those that `public/index.php` and `bin/import.php` need |
| `public/index.php` | The only PHP file the web server runs |
| `src/Http/Request.php` | What came in: method, path, query |
| `src/Http/Response.php` | What goes out: body, status, content type |
| `src/Http/Router.php` | Matches a URL to a handler |
| `src/Http/StatusController.php` | The temporary start page. It proves that PHP reaches PostGIS |
| `src/Http/ParcelController.php` | Answers `/api/parcels/{id}`: one parcel as JSON |
| `bin/import.php` | The import command: reads the arguments, prints the results |
| `bin/import-unit-list.php` | Loads the names of all units, municipalities, districts and regions |
| `config/cadastral-units.php` | Units imported when no code is given |
| `src/Import/ParcelImporter.php` | Updates one unit: decides what happens and in which order |
| `src/Import/UnitListImporter.php` | Updates the levels above the units, in one transaction |
| `src/Import/UnitListReader.php`, `UnitListRow.php` | Turns the CSV list into objects |
| `src/Import/CuzkClient.php` | Downloads one ZIP from a folder on the ČÚZK server |
| `src/Import/DownloadedFile.php` | Where that ZIP is, and its version |
| `src/Import/GmlReader.php` | Turns the XML into objects |
| `src/Import/ImportResult.php`, `ImportStatus.php` | How the import ended: imported, unchanged or failed |
| `src/Domain/CadastralUnit.php`, `Parcel.php`, `LandType.php` | The data itself, without SQL or XML |
| `src/Repository/CadastralUnitRepository.php`, `ParcelRepository.php` | All SQL for the two tables |
| `src/Repository/UnitListRepository.php` | All SQL that saves the unit list |
| `tests/Http/RouterTest.php` | Unit tests of the router |
| `tests/Import/GmlReaderTest.php` | Unit tests of the reader, on `valdice-sample.xml` cut from the real file |
| `tests/Import/UnitListReaderTest.php` | Unit tests of the list reader, on two rows from the real list |
| `phpunit.xml`, `phpstan.neon` | Settings of the two development tools |

### Extensions

| Extension | Used for | Where it comes from |
|---|---|---|
| `pdo_pgsql` | Talking to the database | Added in the `Dockerfile` |
| `zip` | Opening the ČÚZK ZIP files | Added in the `Dockerfile` |
| `curl` | Downloading them | Already in the PHP image |
| `xmlreader`, `dom` | Reading the large XML piece by piece | Already in the PHP image |
| `iconv` | Turning the Windows-1250 list into UTF-8 | Already in the PHP image |

## Git

| File | Purpose |
|---|---|
| `.gitignore` | Leaves out what can be recreated: `vendor/`, downloads and tiles in `var/`, local `.env` |
| `.gitattributes` | Linux line endings everywhere, because the files run in a Linux container |
| `.editorconfig` | The same indentation in every editor |

`var/` is in the repository as an empty folder. Downloaded files and the tile cache will go there.

## Two folders called vendor

- `vendor/` is created by Composer and is **not** in Git.
- `public/vendor/maplibre-gl/` is our fixed copy of the map library and **is** in Git: the library, its worker (which decodes tiles in the background), its stylesheet and its licence.

|---|---|
| `.gitignore` | Leaves out what can be recreated: `vendor/`, downloads and tiles in `var/`, local `.env` |
| `.gitattributes` | Linux line endings everywhere, because the files run in a Linux container |
| `.editorconfig` | The same indentation in every editor |

`var/` is in the repository as an empty folder. Downloaded files and the tile cache will go there.

## Two folders called vendor

- `vendor/` is created by Composer and is **not** in Git.
- `public/vendor/maplibre-gl/` is our fixed copy of the map library and **is** in Git: the library, its worker (which decodes tiles in the background), its stylesheet and its licence.
