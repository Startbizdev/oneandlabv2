<template>
  <!-- Remplit son conteneur : la hauteur est donnée par le parent. -->
  <div ref="mapEl" class="cary-map isolate z-0 h-full w-full bg-mist" />
</template>

<script setup lang="ts">
import type { Map as LeafletMap } from 'leaflet';
import { defaultSquareVertices, type CoverageVertex } from '@oneandlab/shared-utils';
import { addModernBasemap, MAP_CENTER_STYLE, MAP_ZONE_STYLE } from '~/utils/modernBasemap';

const props = defineProps<{
  lat: number;
  lng: number;
  halfSideKm: number;
  vertices?: CoverageVertex[] | null;
}>();

const mapEl = ref<HTMLDivElement | null>(null);
let map: LeafletMap | null = null;
let resizeObserver: ResizeObserver | null = null;

onMounted(async () => {
  if (!mapEl.value || !props.lat || !props.lng || !props.halfSideKm) return;
  const L = (await import('leaflet')).default;
  if (!mapEl.value) return;

  const verts =
    props.vertices && props.vertices.length >= 3
      ? props.vertices
      : defaultSquareVertices({ lat: props.lat, lng: props.lng }, props.halfSideKm);
  const latLngs = verts.map((v) => [v.lat, v.lng] as [number, number]);

  // Carte de présentation : pas de zoom à la molette (la page doit pouvoir défiler), zoom par boutons.
  map = L.map(mapEl.value, { scrollWheelZoom: false, zoomControl: true, attributionControl: false });
  map.zoomControl.setPosition('topright');
  // Crédits en haut : la pastille d'adresse occupe le bas de la carte.
  L.control.attribution({ position: 'topleft', prefix: false }).addTo(map);
  // La vue doit exister avant d'ajouter le fond (MapLibre se cale dessus).
  const zone = L.polygon(latLngs, MAP_ZONE_STYLE);
  const fit = () => map?.fitBounds(zone.getBounds(), { padding: [32, 32] });
  fit();
  await addModernBasemap(L, map);
  if (!map || !mapEl.value) return;
  zone.addTo(map);
  L.circleMarker([props.lat, props.lng], MAP_CENTER_STYLE).addTo(map);
  // Le cadre peut changer de taille (chargement, rotation) : la carte suit.
  resizeObserver = new ResizeObserver(() => {
    map?.invalidateSize();
    fit();
  });
  resizeObserver.observe(mapEl.value);
});

onBeforeUnmount(() => {
  resizeObserver?.disconnect();
  map?.remove();
  map = null;
});
</script>
