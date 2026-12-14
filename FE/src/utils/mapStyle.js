// Style bản đồ vector (OpenFreeMap / OpenMapTiles schema) với bảng màu kiểu Google Maps.
// Nguồn dữ liệu: OpenStreetMap, miễn phí, không cần API key.

export const VECTOR_TILE_SOURCE = 'https://tiles.openfreemap.org/planet'
export const VECTOR_GLYPHS = 'https://tiles.openfreemap.org/fonts/{fontstack}/{range}.pbf'
export const MAP_ATTRIBUTION =
  '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> · <a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a>'

const PALETTES = {
  light: {
    land: '#f1f3f4',
    urban: '#e8eaed',
    park: '#c3ecd0',
    green: '#d4ecd5',
    sand: '#f6efd9',
    airport: '#e6e9f8',
    runway: '#d3d8f0',
    water: '#90daee',
    building: '#e3e5e8',
    buildingLine: '#d9dce0',
    road: '#ffffff',
    roadCase: '#d6d9dd',
    highway: '#a9bbd9',
    highwayCase: '#8ea3c6',
    rail: '#c4c8ce',
    label: '#5f6368',
    roadLabel: '#70757a',
    waterLabel: '#3c8ea6',
    halo: '#ffffff',
  },
  dark: {
    land: '#1f2329',
    urban: '#242930',
    park: '#1b3328',
    green: '#1d2c25',
    sand: '#2a2a24',
    airport: '#262b3a',
    runway: '#323a52',
    water: '#0e2c3f',
    building: '#2a2f36',
    buildingLine: '#30363e',
    road: '#3a4049',
    roadCase: '#2a2f36',
    highway: '#4b5e82',
    highwayCase: '#3a4a68',
    rail: '#3a3f47',
    label: '#aeb4bd',
    roadLabel: '#8d949e',
    waterLabel: '#5fa8c4',
    halo: '#1f2329',
  },
}

const NAME = ['coalesce', ['get', 'name:vi'], ['get', 'name']]
const inClass = (list) => ['in', ['get', 'class'], ['literal', list]]
const width = (z1, w1, z2, w2) => ['interpolate', ['exponential', 1.5], ['zoom'], z1, w1, z2, w2]
// Độ rộng đường theo nhiều mốc zoom (đường lớn phải rõ ngay ở mức zoom thành phố 12–14)
const stops = (...pairs) => ['interpolate', ['exponential', 1.4], ['zoom'], ...pairs.flat()]

export function buildMapStyle(theme = 'light') {
  const c = PALETTES[theme] || PALETTES.light
  const road = (id, classes, caseW, fillW, fill, casing, extra = {}) => [
    {
      id: `${id}-case`,
      type: 'line',
      source: 'omt',
      'source-layer': 'transportation',
      filter: inClass(classes),
      layout: { 'line-cap': 'round', 'line-join': 'round' },
      paint: { 'line-color': casing, 'line-width': caseW },
      ...extra,
    },
    {
      id,
      type: 'line',
      source: 'omt',
      'source-layer': 'transportation',
      filter: inClass(classes),
      layout: { 'line-cap': 'round', 'line-join': 'round' },
      paint: { 'line-color': fill, 'line-width': fillW },
      ...extra,
    },
  ]

  return {
    version: 8,
    glyphs: VECTOR_GLYPHS,
    sources: { omt: { type: 'vector', url: VECTOR_TILE_SOURCE } },
    layers: [
      { id: 'background', type: 'background', paint: { 'background-color': c.land } },
      {
        id: 'landuse-urban',
        type: 'fill',
        source: 'omt',
        'source-layer': 'landuse',
        filter: inClass(['residential', 'suburb', 'neighbourhood', 'commercial', 'retail', 'industrial']),
        paint: { 'fill-color': c.urban, 'fill-opacity': 0.75 },
      },
      {
        id: 'landcover-green',
        type: 'fill',
        source: 'omt',
        'source-layer': 'landcover',
        filter: inClass(['grass', 'wood', 'forest', 'farmland', 'wetland']),
        paint: { 'fill-color': c.green, 'fill-opacity': 0.85 },
      },
      {
        id: 'landcover-sand',
        type: 'fill',
        source: 'omt',
        'source-layer': 'landcover',
        filter: inClass(['sand']),
        paint: { 'fill-color': c.sand },
      },
      { id: 'park', type: 'fill', source: 'omt', 'source-layer': 'park', paint: { 'fill-color': c.park } },
      {
        id: 'airport',
        type: 'fill',
        source: 'omt',
        'source-layer': 'aeroway',
        filter: ['==', ['geometry-type'], 'Polygon'],
        paint: { 'fill-color': c.airport },
      },
      {
        id: 'runway',
        type: 'line',
        source: 'omt',
        'source-layer': 'aeroway',
        filter: inClass(['runway', 'taxiway']),
        paint: { 'line-color': c.runway, 'line-width': width(11, 2, 17, 40) },
      },
      { id: 'water', type: 'fill', source: 'omt', 'source-layer': 'water', paint: { 'fill-color': c.water } },
      {
        id: 'waterway',
        type: 'line',
        source: 'omt',
        'source-layer': 'waterway',
        paint: { 'line-color': c.water, 'line-width': width(10, 0.8, 17, 6) },
      },
      {
        id: 'building',
        type: 'fill',
        source: 'omt',
        'source-layer': 'building',
        minzoom: 15,
        paint: { 'fill-color': c.building, 'fill-outline-color': c.buildingLine },
      },
      ...road('road-minor', ['minor', 'service', 'track'], width(13, 0.8, 18, 15), width(13, 0.4, 18, 12), c.road, c.roadCase, { minzoom: 13 }),
      ...road('road-tertiary', ['tertiary'], stops([11, 0.8], [14, 3.2], [18, 18]), stops([11, 0.4], [14, 2.2], [18, 15]), c.road, c.roadCase),
      ...road('road-major', ['primary', 'secondary'], stops([9, 1], [12, 2.6], [14, 5], [18, 24]), stops([9, 0.6], [12, 1.8], [14, 3.8], [18, 20]), c.road, c.roadCase),
      ...road('road-highway', ['motorway', 'trunk'], stops([7, 1.2], [11, 3], [14, 6.5], [18, 26]), stops([7, 0.8], [11, 2], [14, 5], [18, 22]), c.highway, c.highwayCase),
      {
        id: 'rail',
        type: 'line',
        source: 'omt',
        'source-layer': 'transportation',
        filter: inClass(['rail']),
        paint: { 'line-color': c.rail, 'line-width': 1.2, 'line-dasharray': [3, 2] },
      },
      {
        id: 'water-name',
        type: 'symbol',
        source: 'omt',
        'source-layer': 'water_name',
        layout: { 'text-field': NAME, 'text-font': ['Noto Sans Italic'], 'text-size': 12, 'symbol-placement': 'point' },
        paint: { 'text-color': c.waterLabel, 'text-halo-color': c.halo, 'text-halo-width': 1 },
      },
      {
        id: 'road-name',
        type: 'symbol',
        source: 'omt',
        'source-layer': 'transportation_name',
        minzoom: 14,
        layout: {
          'symbol-placement': 'line',
          'text-field': NAME,
          'text-font': ['Noto Sans Regular'],
          'text-size': ['interpolate', ['linear'], ['zoom'], 14, 10, 18, 13],
        },
        paint: { 'text-color': c.roadLabel, 'text-halo-color': c.halo, 'text-halo-width': 1.4 },
      },
      {
        id: 'place-name',
        type: 'symbol',
        source: 'omt',
        'source-layer': 'place',
        filter: inClass(['city', 'town', 'suburb', 'quarter', 'neighbourhood', 'village']),
        layout: {
          'text-field': ['case', ['==', ['get', 'class'], 'city'], NAME, ['upcase', NAME]],
          'text-font': ['Noto Sans Bold'],
          'text-size': ['match', ['get', 'class'], 'city', 20, 'town', 14, 11],
          'text-letter-spacing': ['case', ['==', ['get', 'class'], 'city'], 0, 0.08],
          'text-max-width': 8,
        },
        paint: { 'text-color': c.label, 'text-halo-color': c.halo, 'text-halo-width': 1.5 },
      },
    ],
  }
}
