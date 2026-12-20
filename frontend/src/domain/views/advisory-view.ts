/**
 * Turns an advisory into the view model with its category and, where it has them, the level, the short text and the number of the issuer (U-38).
 */
import type { AdvisoryItem, Severity } from '../../contract/types';
import { SEVERITY_COLORS } from '../../theme/fixed';
import type { BadgeView } from './badge-view';
import type { CardBaseView } from './card-base-view';
import { cardBase, layerCategory } from './card-base-view';
import type { LayerContext, ViewDeps } from './view-deps';

export interface AdvisoryView {
  kind: 'advisory';
  base: CardBaseView;
  /** Short text of the source; null where the source gives none or its terms do not cover it. */
  summary: string | null;
  /** The number the issuer gives the advisory, e.g. "WID-TW-2026-0413". */
  reference: string | null;
  /** What of a private person the advisory concerns; the layer delivers none without it. */
  badge: BadgeView | null;
  /** The level of the issuer, worded and coloured like the severity of a warning; null where it gives none. */
  levelBadge: BadgeView | null;
}

/** The rank of a level, 4 the highest, as the severity whose word and colour its badge takes (U-38). */
const SEVERITY_OF_RANK: Readonly<Record<number, Severity | undefined>> = {
  1: 'Minor',
  2: 'Moderate',
  3: 'Severe',
  4: 'Extreme',
};

function levelBadge(level: AdvisoryItem['level'], deps: ViewDeps): BadgeView | null {
  const severity = level === undefined ? undefined : SEVERITY_OF_RANK[level.rank];
  return severity === undefined
    ? null
    : { color: SEVERITY_COLORS[severity], label: deps.t.ui(`severity.${severity}`), dashed: false };
}

/** The category in the colour of the layer: it says what is affected, not how badly (U-38). */
function categoryBadge(item: AdvisoryItem, deps: ViewDeps): BadgeView | null {
  return item.category === undefined
    ? null
    : { color: null, label: deps.t.ui(`advisory.category.${item.category}`), dashed: false };
}

export function toAdvisoryView(item: AdvisoryItem, context: LayerContext, deps: ViewDeps): AdvisoryView {
  return {
    kind: 'advisory',
    base: cardBase(item, context, layerCategory(context.layer, deps), deps),
    summary: item.summary ?? null,
    reference: item.reference ?? null,
    badge: categoryBadge(item, deps),
    levelBadge: levelBadge(item.level, deps),
  };
}
