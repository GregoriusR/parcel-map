-- Adds the levels above a cadastral unit: region > district > municipality > cadastral unit.
-- Run once, after schema.sql. Works on an empty database and on one with imported parcels:
--   docker compose exec db psql -U parcels -f database/002-administrative-levels.sql

\set ON_ERROR_STOP on

BEGIN;

-- One row per region (kraj).
CREATE TABLE region (
    code integer PRIMARY KEY,                   -- official code, e.g. 86
    name text NOT NULL
);

-- One row per district (okres).
CREATE TABLE district (
    code        integer PRIMARY KEY,            -- e.g. 3604
    name        text NOT NULL,
    region_code integer NOT NULL REFERENCES region (code),
    UNIQUE (code, region_code)                  -- lets municipality refer to the pair below
);

-- One row per municipality (obec).
CREATE TABLE municipality (
    code          integer PRIMARY KEY,          -- e.g. 573701
    name          text NOT NULL,
    district_code integer,                      -- empty only for Prague, which has no district
    region_code   integer NOT NULL REFERENCES region (code),

    -- The region must be the one the district lies in. Not checked when district_code is empty.
    -- CASCADE: if a district ever moves to another region, its municipalities move with it.
    FOREIGN KEY (district_code, region_code) REFERENCES district (code, region_code) ON UPDATE CASCADE
);

ALTER TABLE cadastral_unit
    ADD COLUMN municipality_code integer REFERENCES municipality (code), -- empty until the unit list is imported
    ADD COLUMN is_tracked boolean NOT NULL DEFAULT false;                -- true: we keep its parcels up to date

-- The units that are already here were imported on purpose.
UPDATE cadastral_unit SET is_tracked = true;

-- Until now a row meant "imported". From now on a unit can also be only listed:
-- we know its name and municipality, but have not downloaded its outline and parcels.
ALTER TABLE cadastral_unit
    ALTER COLUMN geom DROP NOT NULL,
    ALTER COLUMN imported_at DROP NOT NULL,
    ALTER COLUMN imported_at DROP DEFAULT,
    ALTER COLUMN checked_at DROP NOT NULL,
    ALTER COLUMN checked_at DROP DEFAULT,
    ADD CONSTRAINT cadastral_unit_listed_or_imported CHECK ((geom IS NULL) = (imported_at IS NULL));

COMMIT;
