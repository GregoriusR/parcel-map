// Czech names for the code words that ČÚZK uses, from its own lists:
// https://services.cuzk.cz/registry/codelist/LandTypeValue
// https://services.cuzk.cz/registry/codelist/LandUseValue

/** Druh pozemku, with the colour used on the map. */
export const landTypes = {
    ArableGround: { name: 'orná půda', color: '#e3c27a' },
    Hopgarden: { name: 'chmelnice', color: '#b5b34a' },
    Vineyard: { name: 'vinice', color: '#b58ab5' },
    Garden: { name: 'zahrada', color: '#a9cf8a' },
    Orchard: { name: 'ovocný sad', color: '#7fb35a' },
    Grassland: { name: 'trvalý travní porost', color: '#cfe5a8' },
    Forest: { name: 'lesní pozemek', color: '#4f8a55' },
    WaterArea: { name: 'vodní plocha', color: '#8fc1e0' },
    BuiltUpArea: { name: 'zastavěná plocha a nádvoří', color: '#cf8f80' },
    OtherArea: { name: 'ostatní plocha', color: '#cfcac2' },
};

/** Způsob využití. */
export const landUses = {
    ArtificialWatercourse: 'koryto vodního toku umělé',
    ArtificialWaterTank: 'vodní nádrž umělá',
    Cemetery: 'hřbitov, urnový háj',
    CulturalArea: 'kulturní a osvětová plocha',
    Dump: 'skládka',
    ForestedAreaWithBuilding: 'lesní pozemek, na kterém je budova',
    ForestTreeNursery: 'školka',
    Greenery: 'zeleň',
    Greenhouse: 'skleník, pařeniště',
    HandlingArea: 'manipulační plocha',
    Highway: 'dálnice',
    InfertileLand: 'neplodná půda',
    MiningArea: 'dobývací prostor',
    NaturalWatercourse: 'koryto vodního toku přirozené nebo upravené',
    NaturalWaterTank: 'vodní nádrž přírodní',
    NonProductionForest: 'les jiný než hospodářský',
    OtherArea: 'jiná plocha',
    OtherRoads: 'ostatní komunikace',
    OtherTrafficAreas: 'ostatní dopravní plocha',
    PhotovoltaicPowerPlant: 'fotovoltaická elektrárna',
    Pond: 'rybník',
    Railway: 'dráha',
    RecreationArea: 'sportoviště a rekreační plocha',
    Road: 'silnice',
    Ruins: 'zbořeniště',
    SharedYard: 'společný dvůr',
    TreePlantation: 'plantáž dřevin',
    WaterloggedArea: 'zamokřená plocha',
    WaterSurfaceWithBuilding: 'vodní plocha, na které je budova',
};
