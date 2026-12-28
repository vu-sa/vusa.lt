import { usePage } from '@inertiajs/vue3';
import { flushPromises, mount } from '@vue/test-utils';
import { LeafletMap, Marker } from 'leaflet';
import { MarkerClusterGroup } from 'leaflet.markercluster';
import { describe, expect, it, vi } from 'vite-plus/test';

import { useAccessibilityPreferences } from '@/Composables/useAccessibilityPreferences';
import { createMockPage } from '@/tests/helpers/createMockPage';

import PadalinysMap from '../PadalinysMap.vue';

vi.mock('@inertiajs/vue3', () => import('@/mocks/inertia.mock'));

vi.mock('leaflet', () => {
  class Control {
    addAttribution = vi.fn(() => this);
    addTo = vi.fn(() => this);
  }

  class Layer {
    addTo = vi.fn(() => this);
    remove = vi.fn();
    on = vi.fn();
    bindTooltip = vi.fn();
  }

  return {
    AttributionControl: Control,
    DivIcon: class {},
    FeatureGroup: class {
      getBounds = vi.fn();
    },
    LeafletMap: vi.fn(
      class {
        addLayer = vi.fn();
        fitBounds = vi.fn();
        invalidateSize = vi.fn();
        remove = vi.fn();
        setView = vi.fn(() => this);
        getCenter = () => [54.68, 25.28];
        getZoom = () => 13;
        stop = vi.fn();
      },
    ),
    Marker: vi.fn(class extends Layer {}),
    TileLayer: Layer,
    ZoomControl: Control,
  };
});

vi.mock('leaflet.markercluster', () => ({
  MarkerClusterGroup: vi.fn(
    class {
      addLayer = vi.fn();
      clearLayers = vi.fn();
      on = vi.fn();
    },
  ),
}));

describe('PadalinysMap.vue', () => {
  it('recreates map and cluster motion options when the preference changes', async () => {
    const preferences = useAccessibilityPreferences();
    preferences.reset();
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { path: 'lt' } }));
    const wrapper = mount(PadalinysMap, {
      attachTo: document.body,
      props: { faculties: [], facultyLocations: {}, onFacultySelect: vi.fn(), searchQuery: '' },
    });
    try {
      await vi.dynamicImportSettled();
      await flushPromises();
      expect(LeafletMap).toHaveBeenLastCalledWith(
        'padalinys-leaflet-map',
        expect.objectContaining({ zoomAnimation: true }),
      );
      expect(MarkerClusterGroup).toHaveBeenLastCalledWith(
        expect.objectContaining({ animate: true }),
      );
      preferences.reduceMotion.value = true;
      await vi.dynamicImportSettled();
      await flushPromises();
      expect(LeafletMap).toHaveBeenLastCalledWith(
        'padalinys-leaflet-map',
        expect.objectContaining({
          zoomAnimation: false,
          fadeAnimation: false,
          markerZoomAnimation: false,
          inertia: false,
        }),
      );
      expect(MarkerClusterGroup).toHaveBeenLastCalledWith(
        expect.objectContaining({ animate: false }),
      );
    } finally {
      wrapper.unmount();
      preferences.reset();
    }
  });

  it('reports the hovered unit and selects the clicked one', async () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { path: 'lt' } }));
    const onFacultySelect = vi.fn();
    const faculty = {
      key: 'mif',
      label: 'MIF',
      primary_institution: { short_name: 'VU SA MIF', image_url: '/mif.png' },
    };
    const wrapper = mount(PadalinysMap, {
      attachTo: document.body,
      props: {
        faculties: [faculty],
        facultyLocations: { mif: { lat: 54.67, lng: 25.27, city: 'vilnius' } },
        onFacultySelect,
        searchQuery: '',
      },
    });

    try {
      await vi.dynamicImportSettled();
      await flushPromises();
      const marker = vi.mocked(Marker).mock.instances.at(-1)!;
      const handlers = Object.fromEntries(vi.mocked(marker.on).mock.calls) as unknown as Record<
        string,
        () => void
      >;

      handlers.pointerover?.();
      handlers.pointerout?.();
      handlers.click?.();

      expect(wrapper.emitted('update:hoveredLocation')).toEqual([[faculty], [null]]);
      expect(onFacultySelect).toHaveBeenCalledExactlyOnceWith('mif');
    } finally {
      wrapper.unmount();
    }
  });

  it('uses the themed muted surface while map tiles load', async () => {
    vi.mocked(usePage).mockReturnValue(createMockPage({ app: { path: 'lt' } }));
    const wrapper = mount(PadalinysMap, {
      props: {
        faculties: [],
        facultyLocations: {},
        onFacultySelect: vi.fn(),
        searchQuery: '',
      },
    });

    expect(wrapper.get('#padalinys-leaflet-map').classes()).toContain('!bg-muted');

    // Leaflet generates the controls at runtime; jsdom cannot evaluate their scoped CSS or dark cascade.
    await flushPromises();
    wrapper.unmount();
  });
});
