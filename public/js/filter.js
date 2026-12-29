// The legend with checkboxes: lets the user choose which parcels are drawn.
// It asks the server for nothing, because the type and area of each parcel are already in the tiles.

import { landTypes } from './names.js';

const SQUARE_METRES_IN_HECTARE = 10_000;

const list = document.getElementById('land-types');
const minArea = document.getElementById('min-area');

/** Fills the list and calls onChange with a new condition after every change. */
export function startFilter(onChange) {
    for (const [code, { name, color }] of Object.entries(landTypes)) {
        list.append(createRow(code, name, color));
    }

    const apply = () => onChange(createCondition(checkedTypes(), minAreaInSquareMetres()));

    // The event "input" travels up from each checkbox, so one listener is enough for all of them.
    list.addEventListener('input', apply);
    minArea.addEventListener('input', apply);

    document.getElementById('all-types').addEventListener('click', () => { checkAll(true); apply(); });
    document.getElementById('no-types').addEventListener('click', () => { checkAll(false); apply(); });
}

/** Builds a MapLibre expression: the type is one of the checked ones, and the area is large enough. */
function createCondition(types, squareMetres) {
    return [
        'all',
        ['in', ['get', 'land_type'], ['literal', types]],
        ['>=', ['get', 'area_m2'], squareMetres],
    ];
}

function checkedTypes() {
    return checkboxes().filter((checkbox) => checkbox.checked).map((checkbox) => checkbox.value);
}

function minAreaInSquareMetres() {
    const hectares = minArea.valueAsNumber; // NaN, "not a number", if the field is empty

    return Number.isNaN(hectares) ? 0 : Math.round(hectares * SQUARE_METRES_IN_HECTARE);
}

/** Changing "checked" from code causes no event, so the caller has to apply the filter. */
function checkAll(checked) {
    for (const checkbox of checkboxes()) {
        checkbox.checked = checked;
    }
}

function checkboxes() {
    return [...list.querySelectorAll('input')];
}

/** One row: checkbox, coloured square, name. A click on any of them changes the checkbox. */
function createRow(code, name, color) {
    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.value = code;
    checkbox.checked = true;

    const square = document.createElement('span');
    square.style.background = color;

    const label = document.createElement('label');
    label.append(checkbox, square, name);

    const row = document.createElement('li');
    row.append(label);

    return row;
}
