/**
 * Describes the entire state of the element: selection, data, environment, map and UI (Architecture 9.2).
 */
import type { SavedMapView } from '../domain/map-camera';
import type { GeoJSON } from 'geojson';
import type {
  ActionPreviewAnswer,
  ActionRef,
  ActionResult,
  Country,
  LayerId,
  Msg,
  Snapshot,
  StatusResponse,
} from '../contract/types';
import type { CountryChoice } from '../domain/country-choice';
import type { MinLevel } from '../domain/level-filter';
import type { SnapshotKey } from '../domain/snapshot-key';
import type { ListLayers, NewsTopic, SheetState, ViewId } from '../domain/selection';
import type { UiTextKey } from '../i18n/ui-texts.de';
import type { ThemeMode } from '../theme/theme-mode';

export interface SelectionState {
  /** One country or "Alle" (all) (ADR 0037). */
  country: CountryChoice;
  regionId: string | null;
  view: ViewId;
  activeLayers: LayerId[];
  listLayers: ListLayers;
  query: string;
  /** The lowest level the list shows (U-39); 'all' wherever the layer of the list has no levels. */
  minLevel: MinLevel;
  listLimit: number;
  /** Entries shown in the section "Grenzgebiet" of the list, paged on its own. */
  borderLimit: number;
  tableMode: boolean;
  newsTopic: NewsTopic;
  mapNoticeHidden: boolean;
  attributionHidden: boolean;
  /** Border zone beyond DACH on the map and in the lists (switch "Grenzgebiet", ADR 0038). */
  borderZone: boolean;
  /** Last map section with its place, stored for the next visit (U-60); not used for drawing. */
  mapView: SavedMapView | null;
}

export interface StatusState {
  response: StatusResponse;
  receivedAtMs: number;
  clockOffsetMs: number;
}

export interface LoadedSnapshot {
  version: string;
  snapshot: Snapshot;
}

export interface DataState {
  /** Latest status per country; with "Alle" all three are fetched. */
  statuses: Partial<Record<Country, StatusState>>;
  /** Countries whose latest status fetch failed (U-54). */
  statusFailed: Country[];
  snapshots: Partial<Record<SnapshotKey, LoadedSnapshot>>;
  /** Snapshots whose latest load attempt failed (U-54). */
  failed: SnapshotKey[];
  syncing: boolean;
  /** Browser time at which the latest status fetch started; the next one follows one interval later. */
  syncStartedAtMs: number | null;
}

export interface EnvironmentState {
  online: boolean;
  visible: boolean;
  systemDark: boolean;
  themeAttribute: ThemeMode | null;
  themeChoice: ThemeMode | null;
  embedded: boolean;
  /** Browser time of the clock, every second. */
  clockMs: number;
  /** Browser time of the latest re-evaluation (at least every minute, U-53). */
  evaluationMs: number;
}

export type FocusRequest =
  | { seq: number; type: 'item'; layer: LayerId; itemId: string }
  | { seq: number; type: 'point'; lon: number; lat: number };

export type OutlineState =
  | { state: 'idle' }
  | { state: 'loading'; regionId: string }
  | { state: 'ready'; regionId: string; data: GeoJSON }
  | { state: 'error'; regionId: string };

/** Why the map is missing: the browser offers no WebGL2, or anything else (chunk, basemap). */
export type MapError = 'no-webgl' | 'failed';

export interface MapState {
  /** URL of the PMTiles archive; `undefined` = not yet known, `null` = not available (K-12). */
  tilesUrl: string | null | undefined;
  mapError: MapError | null;
  focus: FocusRequest | null;
  outline: OutlineState;
}

export type CommandName = 'locate' | 'fullscreen' | 'resetView' | 'retryOutline';

/** A short notice: a text of the core with its values, or a message of a layer package. */
export type Toast = {
  id: number;
  tone: 'info' | 'error';
} & (
  | {
      key: UiTextKey;
      /** Values for the placeholders of the text, e.g. `count`. */
      params?: Readonly<Record<string, string | number>>;
    }
  | { message: Msg }
);

export interface UiState {
  sheet: SheetState | null;
  toasts: Toast[];
  /** Counter per command; flow control and map react to every increment. */
  commands: Record<CommandName, number>;
}

/** State of an action for an item and this visitor (X-03); `loading` while it is asked. */
export type ActionStatus =
  | { state: 'loading' }
  | { state: 'available' }
  | { state: 'done'; result: ActionResult }
  | { state: 'unavailable' };

/** A message in the dialog: a text of the element or one of the integration. */
export type ActionErrorText = { key: UiTextKey } | { message: Msg };

/** The dialog of an action (X-04): preview, carrying out and its outcome. */
export interface ActionDialog {
  key: string;
  /** counts the opened dialogs: a dialog opened anew for the same action is another one */
  serial: number;
  ref: ActionRef;
  phase: 'loading' | 'ready' | 'sending' | 'done';
  preview: ActionPreviewAnswer | null;
  /** the result once done */
  result: ActionResult | null;
  error: ActionErrorText | null;
}

export interface ActionsState {
  /** by actionKey (domain/item-actions) */
  byKey: Record<string, ActionStatus>;
  dialog: ActionDialog | null;
}

export interface AppState {
  selection: SelectionState;
  data: DataState;
  env: EnvironmentState;
  map: MapState;
  ui: UiState;
  actions: ActionsState;
}
