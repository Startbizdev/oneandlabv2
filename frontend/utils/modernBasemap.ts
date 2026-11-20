import type { Map as LeafletMap } from 'leaflet';
import {
  COVERAGE_MAP_TILE_ATTRIBUTION,
  COVERAGE_MAP_TILE_MAX_ZOOM,
  COVERAGE_MAP_TILE_SUBDOMAINS,
  COVERAGE_MAP_TILE_URL,
} from '@oneandlab/shared-utils';

/**
 * Fond de carte vectoriel moderne (OpenFreeMap, style « Positron » : clair et sobre), rendu par MapLibre GL
 * sous Leaflet — les tracés et poignées Leaflet restent inchangés. Open source, sans clé, usage commercial permis.
 * Si le rendu vectoriel échoue (WebGL indisponible…), on revient aux tuiles OpenStreetMap classiques.
 */
export const MODERN_BASEMAP_STYLE_URL = 'https://tiles.openfreemap.org/styles/positron';
export const MODERN_BASEMAP_ATTRIBUTION =
  '<a href="https://openfreemap.org" target="_blank" rel="noopener">OpenFreeMap</a> · <a href="https://www.openmaptiles.org/" target="_blank" rel="noopener">© OpenMapTiles</a> · <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap</a>';

/** Couleurs des zones (valeurs hex : les attributs SVG de Leaflet n'acceptent pas les variables CSS). */
export const MAP_ZONE_STYLE = {
  color: '#0f766e',
  fillColor: '#2dd4bf',
  fillOpacity: 0.16,
  weight: 2,
} as const;
export const MAP_CENTER_STYLE = {
  radius: 7,
  color: '#ffffff',
  fillColor: '#0f1f1d',
  fillOpacity: 1,
  weight: 3,
} as const;

function supportsWebGl(): boolean {
  try {
    const canvas = document.createElement('canvas');
    return !!(canvas.getContext('webgl2') || canvas.getContext('webgl'));
  } catch {
    return false;
  }
}

export async function addModernBasemap(L: typeof import('leaflet'), map: LeafletMap): Promise<void> {
  if (supportsWebGl()) {
    try {
      await import('maplibre-gl/dist/maplibre-gl.css');
      const { maplibreGL } = await import('@maplibre/maplibre-gl-leaflet');
      const layer = maplibreGL({ style: MODERN_BASEMAP_STYLE_URL, attribution: MODERN_BASEMAP_ATTRIBUTION } as never).addTo(map);
      const gl = layer.getMaplibreMap();
      if (gl) useFrenchPlaceNames(gl);
      return;
    } catch {
      // repli sur les tuiles raster ci-dessous
    }
  }
  L.tileLayer(COVERAGE_MAP_TILE_URL, {
    attribution: COVERAGE_MAP_TILE_ATTRIBUTION,
    subdomains: COVERAGE_MAP_TILE_SUBDOMAINS,
    maxZoom: COVERAGE_MAP_TILE_MAX_ZOOM,
  }).addTo(map);
}

/** Noms de lieux en français quand ils existent (sinon le nom local). Sans effet en cas d'erreur. */
function useFrenchPlaceNames(gl: import('maplibre-gl').Map): void {
  const apply = () => {
    try {
      // Seuls les libellés de noms sont modifiés (les numéros de route restent).
      for (const layer of gl.getStyle()?.layers ?? []) {
        if (layer.type !== 'symbol') continue;
        const field = gl.getLayoutProperty(layer.id, 'text-field');
        if (field && JSON.stringify(field).includes('name')) {
          gl.setLayoutProperty(layer.id, 'text-field', ['coalesce', ['get', 'name:fr'], ['get', 'name']]);
        }
      }
    } catch {
      // libellés d'origine
    }
  };
  if (gl.isStyleLoaded()) apply();
  else gl.once('style.load', apply);
}
