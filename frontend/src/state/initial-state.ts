/**
 * Creates the initial state from the address of the page (where the element routes, Architecture 9.9), the host
 * page configuration, stored settings and environment values (U-10, U-20, U-60).
 */
import type { ListViewId } from '../contract/master-data';
import { LAYER_IDS, layerMeta, layerRegistry } from '../contract/master-data';
import type { LayerId } from '../contract/types';
import type { CountryChoice } from '../domain/country-choice';
import { hasLevelFilter } from '../domain/layer-slots';
import type { MinLevel } from '../domain/level-filter';
import type { PersistedSettings } from '../domain/persisted-state';
import type { Route } from '../domain/route';
import type { ThemeMode } from '../theme/theme-mode';
import type { AppState, EnvironmentState, SelectionState } from './app-state';

/**
 * The first layer of the registry with this list view; the list starts with it. Without one the view has no tab
 * (`LIST_VIEWS`), and any layer stands in so that the selection stays complete.
 */
function firstLayerOf(view: ListViewId): LayerId {
  return LAYER_IDS.find((id) => layerMeta(id).view === view) ?? LAYER_IDS[0] ?? '';
}

export interface EnvironmentSnapshot {
  online: boolean;
  visible: boolean;
  systemDark: boolean;
  nowMs: number;
}

export interface StartConfig {
  country: CountryChoice;
  /** The route of the address the page was opened with; absent or null where the element does not route. */
  route?: Route | null;
  embedded: boolean;
  themeAttribute: ThemeMode | null;
  themeChoice: ThemeMode | null;
  settings: PersistedSettings;
  environment: EnvironmentSnapshot;
}

export const LIST_PAGE_SIZE = 60;

const DEFAULT_ACTIVE = layerRegistry.filter((layer) => layer.defaultActive).map((layer) => layer.id);

/**
 * Country and region at the start. A country in the address is what this visit asks for: it comes before the saved
 * selection, and its region (or none) with it. Otherwise the saved selection, then the host page (U-10).
 */
function startPlace(config: StartConfig): Pick<SelectionState, 'country' | 'regionId'> {
  const { settings } = config;
  const route = config.route ?? null;
  if (route !== null && route.country !== null) return { country: route.country, regionId: route.regionId };
  const country = settings.country ?? config.country;
  return { country, regionId: settings.country === country ? (settings.regionId ?? null) : null };
}

/** A link may carry the lowest level of its list (U-39); it counts where the layer of that list has levels. */
function startLevel(config: StartConfig, listLayers: SelectionState['listLayers']): MinLevel {
  const route = config.route ?? null;
  if (route === null || route.view === 'overview') return 'all';
  return hasLevelFilter(listLayers[route.view]) ? route.minLevel : 'all';
}

function initialSelection(config: StartConfig): SelectionState {
  const { settings } = config;
  const listLayers = {
    measurements: firstLayerOf('measurements'),
    events: firstLayerOf('events'),
    itsecurity: firstLayerOf('itsecurity'),
  };
  return {
    ...startPlace(config),
    view: config.route?.view ?? 'overview',
    activeLayers: settings.activeLayers ?? DEFAULT_ACTIVE,
    listLayers,
    // A link may carry the filter of its list (U-62).
    query: config.route?.query ?? '',
    minLevel: startLevel(config, listLayers),
    listLimit: LIST_PAGE_SIZE,
    borderLimit: LIST_PAGE_SIZE,
    tableMode: false,
    newsTopic: 'all',
    mapNoticeHidden: settings.mapNoticeHidden ?? false,
    // The credits of the map behind its "i": closed at every start, not saved.
    attributionHidden: true,
    borderZone: settings.borderZone ?? true,
    mapView: settings.mapView ?? null,
  };
}

function initialEnvironment(config: StartConfig): EnvironmentState {
  const { environment } = config;
  return {
    online: environment.online,
    visible: environment.visible,
    systemDark: environment.systemDark,
    themeAttribute: config.themeAttribute,
    themeChoice: config.themeChoice,
    embedded: config.embedded,
    clockMs: environment.nowMs,
    evaluationMs: environment.nowMs,
  };
}

export function createInitialState(config: StartConfig): AppState {
  return {
    selection: initialSelection(config),
    data: {
      statuses: {},
      statusFailed: [],
      snapshots: {},
      failed: [],
      syncing: false,
      syncStartedAtMs: null,
    },
    env: initialEnvironment(config),
    map: { tilesUrl: undefined, mapError: null, focus: null, outline: { state: 'idle' } },
    ui: {
      sheet: null,
      toasts: [],
      commands: { locate: 0, fullscreen: 0, resetView: 0, retryOutline: 0 },
    },
    actions: { byKey: {}, dialog: null },
  };
}
