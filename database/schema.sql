-- Tables of the application. Run once on an empty database:
--   docker compose exec db psql -U parcels -f database/schema.sql

\set ON_ERROR_STOP on

BEGIN;

CREATE EXTENSION IF NOT EXISTS postgis;

-- One row per cadastral unit (katastrální území).
CREATE TABLE cadastral_unit (
    code               integer PRIMARY KEY,                 -- official code, e.g. 776530
    name               text NOT NULL,
    geom               geometry(MultiPolygon, 3857) NOT NULL,
    parcel_count       integer NOT NULL DEFAULT 0,
    imported_at        timestamptz NOT NULL DEFAULT now(),  -- when our copy was made
    checked_at         timestamptz NOT NULL DEFAULT now(),  -- when we last asked ČÚZK
    source_modified_at timestamptz,                         -- date of the ČÚZK file
    source_etag        text                                 -- version mark of the ČÚZK file
);

-- One row per parcel. The id is ČÚZK's own number, not one we invent.
CREATE TABLE parcel (
    id                  bigint PRIMARY KEY,
    cadastral_unit_code integer NOT NULL REFERENCES cadastral_unit (code),
    label               text NOT NULL,                      -- "123/4" or "st. 466"
    area_m2             integer NOT NULL,                   -- official area, never calculated from geom
    land_type           text NOT NULL,                      -- druh pozemku, e.g. ArableGround
    land_use            text,                               -- způsob využití, empty for most parcels
    changed_on          date NOT NULL,
    geom                geometry(MultiPolygon, 3857)        -- empty if ČÚZK has no digital shape
);

-- Spatial indexes: find what lies in a map tile without reading the whole table.
CREATE INDEX cadastral_unit_geom_idx ON cadastral_unit USING gist (geom);
CREATE INDEX parcel_geom_idx ON parcel USING gist (geom);

-- Finds all parcels of a unit, or one parcel by its number.
CREATE INDEX parcel_unit_label_idx ON parcel (cadastral_unit_code, label);

COMMIT;
