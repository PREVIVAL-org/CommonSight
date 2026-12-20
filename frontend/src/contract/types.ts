/**
 * Names the contract types generated from the schema and derives the frontend's base types from them.
 */
import type { Item, LayerStatus, Msg, Snapshot, StatusResponse } from './generated';

export type {
  ActionDescription,
  ActionErrorAnswer,
  ActionPreviewAnswer,
  ActionStateAnswer,
  AdvisoryItem,
  Assessment,
  EarthquakeItem,
  Fact,
  Geometry,
  IndexItem,
  Item,
  LayerStatus,
  MeasurementItem,
  ModelValueItem,
  Msg,
  NewsItem,
  Position,
  RadiationStats,
  Snapshot,
  SpaceStats,
  StatusResponse,
  TrafficNoticeItem,
  WarningItem,
  WarningSection,
} from './generated';

export type LayerId = Snapshot['layer'];
export type Scope = Snapshot['scope'];
export type Country = StatusResponse['scope'];

/** The result of a done action (X-04): each part optional; a result link is always http(s). */
export interface ActionResult {
  confirmationMessage: Msg | null;
  resultLink: string | null;
  linkText: Msg | null;
}

/** Which action for which item, as `api/action.php` is asked; the server takes the item from its snapshot (X-05). */
export interface ActionRef {
  action: string;
  layer: LayerId;
  scope: Scope;
  item: string;
}
export type LayerStatusValue = LayerStatus['status'];
export type Level = Extract<Item, { kind: 'measurement' }>['assessment']['level'];
export type Severity = Extract<Item, { kind: 'warning' }>['severity'];
export type NewsCategory = Extract<Item, { kind: 'news' }>['category'];
export type NewsFeed = Extract<Item, { kind: 'news' }>['feed'];
