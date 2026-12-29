// Creates the map, says what to draw on it, and reacts to clicks.

import * as maplibregl from '/vendor/maplibre-gl/maplibre-gl.mjs';
import { startFilter } from './filter.js';
import { landTypes } from './names.js';
import { hidePanel, showParcel } from './panel.js';

// The server puts parcels into tiles from this zoom, and builds no tiles above the second one.
// The same numbers are in TileRepository.php and TileCoordinate.php.
const FIRST_PARCEL_ZOOM = 13;
const LAST_TILE_ZOOM = 16;

// The filter applies to these. The red outline stays, because the panel still shows that parcel.
const FILTERED_LAYERS = ['parcel-areas', 'parcel-borders', 'parcel-numbers'];

const NO_PARCEL = -1;

const CUZK_TERMS = 'https://www.cuzk.gov.cz/Predpisy/Podminky-poskytovani-prostor-dat-a-sitovych-sluzeb/'
    + 'Podminky-poskytovani-prostorovych-dat-CUZK.aspx';

const message = document.getElementById('message');
const filter = document.getElementById('filter');

start().catch((error) => {
    console.error(error);
    showMessage('Mapu se nepodařilo načíst.');
});

async function start() {
    const response = await fetch('/api/cadastral-units');
    if (!response.ok) {
        throw new Error(`The server answered ${response.status}`);
    }

    const { version, units } = await response.json();
    if (units.length === 0) {
        showMessage('V databázi zatím nejsou žádné parcely.');
        return;
    }

    filter.open = window.innerWidth > 600; // on a phone, it would cover most of the map

    const map = new maplibregl.Map({
        container: 'map',
        style: createStyle(version),
        bounds: boxAround(units),
        fitBoundsOptions: { padding: 40 },
        maxZoom: 20,
        dragRotate: false,
        maxPitch: 0,
        attributionControl: { compact: false },
        locale: { 'NavigationControl.ZoomIn': 'Přiblížit', 'NavigationControl.ZoomOut': 'Oddálit' },
    });
    map.touchZoomRotate.disableRotation();
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }));

    // Filters can be set only after the map has read the list of layers.
    map.once('style.load', () => startFilter((condition) => {
        FILTERED_LAYERS.forEach((layer) => map.setFilter(layer, condition));
    }));

    showHelpForZoom(map);
    map.on('zoom', () => showHelpForZoom(map));

    map.on('click', 'parcel-areas', (event) => {
        // More shapes can lie under the mouse on a border. The first one is enough.
        const id = event.features[0].id;
        map.setFilter('selected-parcel', ['==', ['id'], id]);
        showParcel(id);
    });
    map.on('mouseenter', 'parcel-areas', () => { map.getCanvas().style.cursor = 'pointer'; });
    map.on('mouseleave', 'parcel-areas', () => { map.getCanvas().style.cursor = ''; });

    document.getElementById('panel-close').addEventListener('click', () => {
        map.setFilter('selected-parcel', ['==', ['id'], NO_PARCEL]);
        hidePanel();
    });
}

/** Sources say where the data comes from. Layers say how to draw it, from the bottom up. */
function createStyle(version) {
    // The version is a time in microseconds, JavaScript counts in milliseconds.
    const dataYear = new Date(Number(version) / 1000).getFullYear();

    return {
        version: 8, // of the style format, not of our data
        sources: {
            streets: {
                type: 'raster',
                tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                tileSize: 256,
                maxzoom: 19,
                attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
            },
            cadastre: {
                type: 'vector',
                tiles: [`${location.origin}/tiles/{z}/{x}/{y}.mvt?v=${version}`],
                maxzoom: LAST_TILE_ZOOM,
                attribution: `© <a href="${CUZK_TERMS}">ČÚZK</a>, ${dataYear}`,
            },
        },
        layers: [
            { id: 'streets', type: 'raster', source: 'streets' },
            {
                id: 'unit-areas',
                type: 'fill',
                source: 'cadastre',
                'source-layer': 'units', // the name given in ST_AsMVT
                maxzoom: FIRST_PARCEL_ZOOM,
                paint: { 'fill-color': '#2f6ea8', 'fill-opacity': 0.15 },
            },
            {
                id: 'unit-borders',
                type: 'line',
                source: 'cadastre',
                'source-layer': 'units',
                maxzoom: FIRST_PARCEL_ZOOM,
                paint: { 'line-color': '#2f6ea8', 'line-width': 2 },
            },
            {
                id: 'parcel-areas',
                type: 'fill',
                source: 'cadastre',
                'source-layer': 'parcels',
                minzoom: FIRST_PARCEL_ZOOM,
                paint: { 'fill-color': colorByLandType(), 'fill-opacity': 0.6 },
            },
            {
                id: 'parcel-borders',
                type: 'line',
                source: 'cadastre',
                'source-layer': 'parcels',
                minzoom: FIRST_PARCEL_ZOOM,
                paint: {
                    'line-color': '#555',
                    // Thin when zoomed out, so that the borders do not cover the colours.
                    'line-width': ['interpolate', ['linear'], ['zoom'], 13, 0.2, 17, 1],
                },
            },
            {
                id: 'selected-parcel',
                type: 'line',
                source: 'cadastre',
                'source-layer': 'parcels',
                minzoom: FIRST_PARCEL_ZOOM,
                filter: ['==', ['id'], NO_PARCEL],
                paint: { 'line-color': '#d00000', 'line-width': 3 },
            },
            {
                id: 'parcel-numbers',
                type: 'symbol',
                source: 'cadastre',
                'source-layer': 'parcels',
                minzoom: 17,
                layout: { 'text-field': ['get', 'label'], 'text-font': ['sans-serif'], 'text-size': 12 },
                paint: { 'text-halo-color': '#fff', 'text-halo-width': 1.5 },
            },
        ],
    };
}

/** Builds ['match', land_type, 'ArableGround', '#e3c27a', 'Forest', '#4f8a55', …, colour for the rest]. */
function colorByLandType() {
    const pairs = Object.entries(landTypes).flatMap(([code, { color }]) => [code, color]);

    return ['match', ['get', 'land_type'], ...pairs, '#ffffff'];
}

/** The smallest box around all units: [west, south, east, north] in degrees. */
function boxAround(units) {
    return [
        Math.min(...units.map((unit) => unit.west)),
        Math.min(...units.map((unit) => unit.south)),
        Math.max(...units.map((unit) => unit.east)),
        Math.max(...units.map((unit) => unit.north)),
    ];
}

function showHelpForZoom(map) {
    const parcelsAreVisible = map.getZoom() >= FIRST_PARCEL_ZOOM;

    filter.hidden = !parcelsAreVisible;
    showMessage(parcelsAreVisible ? '' : 'Parcely se zobrazí po přiblížení mapy.');
}

function showMessage(text) {
    message.textContent = text;
    message.hidden = text === '';
}
