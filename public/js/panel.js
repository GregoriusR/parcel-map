// Shows the details of one parcel.

import { landTypes, landUses } from './names.js';

const panel = document.getElementById('panel');
const title = document.getElementById('panel-title');
const details = document.getElementById('panel-details');
const link = document.getElementById('panel-link');

// Which parcel the user wants to see now. An answer for any other one comes too late.
let wantedId = null;

export async function showParcel(id) {
    wantedId = id;
    title.textContent = 'Načítám…';
    details.replaceChildren();
    link.hidden = true;
    panel.hidden = false;

    try {
        const response = await fetch(`/api/parcels/${id}`);
        if (!response.ok) {
            throw new Error(`The server answered ${response.status}`);
        }

        const parcel = await response.json();
        if (id === wantedId) {
            fill(parcel);
        }
    } catch (error) {
        console.error(error);
        if (id === wantedId) {
            title.textContent = 'Údaje se nepodařilo načíst';
        }
    }
}

export function hidePanel() {
    wantedId = null;
    panel.hidden = true;
}

function fill(parcel) {
    title.textContent = `Parcela ${parcel.label}`;

    addRow('Výměra', `${parcel.area_m2.toLocaleString('cs-CZ')} m²`);
    addRow('Druh pozemku', landTypes[parcel.land_type]?.name ?? parcel.land_type);
    addRow('Způsob využití', landUses[parcel.land_use] ?? parcel.land_use);
    addRow('Katastrální území', parcel.cadastral_unit);
    addRow('Obec', parcel.municipality);
    addRow('Okres', parcel.district);
    addRow('Poslední změna', new Date(parcel.changed_on).toLocaleDateString('cs-CZ'));

    link.href = `https://nahlizenidokn.cuzk.gov.cz/ZobrazObjekt.aspx?typ=parcela&id=${parcel.id}`;
    link.hidden = false;
}

/** Leaves the row out if there is no value. */
function addRow(name, value) {
    if (value === null) {
        return;
    }

    const term = document.createElement('dt');
    const description = document.createElement('dd');
    term.textContent = name;
    description.textContent = value;
    details.append(term, description);
}
