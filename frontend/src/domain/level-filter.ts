/**
 * Filters items by the level of their source: the severity of a warning, the level of an advisory (U-39).
 */
import type { Item, Severity } from '../contract/types';

/** The lowest level a list shows; 'all' also shows the items without a level. */
export type MinLevel = 'all' | 'Moderate' | 'Severe' | 'Extreme';

/** The choices of the selector, lowest first. */
export const MIN_LEVELS: readonly MinLevel[] = ['all', 'Moderate', 'Severe', 'Extreme'];

/** One scale for warnings and advisories, 4 the highest (U-38); a severity that is not known has no rank. */
const RANK_OF_SEVERITY: Readonly<Record<Severity, number | null>> = {
  Minor: 1,
  Moderate: 2,
  Severe: 3,
  Extreme: 4,
  Unknown: null,
};

/** The rank of the level of an item, 1 to 4; null for an item without a level. */
export function levelRank(item: Item): number | null {
  switch (item.kind) {
    case 'warning':
      return RANK_OF_SEVERITY[item.severity];
    case 'advisory':
      return item.level?.rank ?? null;
    default:
      return null;
  }
}

/** The items of this level and higher; with a level chosen, an item without one is left out. */
export function filterByLevel(items: readonly Item[], min: MinLevel): Item[] {
  if (min === 'all') return [...items];
  const lowest = RANK_OF_SEVERITY[min] ?? 0;
  return items.filter((item) => (levelRank(item) ?? 0) >= lowest);
}

/** The level as the address names it (`level=severe`); '' for all. */
export function levelParam(min: MinLevel): string {
  return min === 'all' ? '' : min.toLowerCase();
}

/** The level an address names; anything else is all (a broken link still opens the page). */
export function parseLevel(value: string | null): MinLevel {
  const named = value?.toLowerCase();
  return MIN_LEVELS.find((level) => level !== 'all' && level.toLowerCase() === named) ?? 'all';
}
