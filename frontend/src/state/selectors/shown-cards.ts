/**
 * Which items a list view shows as cards right now (REQUIREMENTS X-09, X-10): the cards of the list and of its
 * section "Grenzgebiet". The overview and a list shown as table have none.
 */
import type { LayerId } from '../../contract/types';
import type { AppState } from '../app-state';
import type { ListSelectors } from './list-selectors';

export interface ShownCards {
  layer: LayerId;
  itemIds: readonly string[];
}

export function shownCards(state: AppState, list: ListSelectors['list']): ShownCards | null {
  const view = state.selection.view;
  if (view === 'overview') return null;
  if (state.selection.tableMode && view === 'measurements') return null;
  const model = list(state, view);
  const main = model.empty === null ? model.views : [];
  return { layer: model.layer, itemIds: [...main, ...model.border].map((card) => card.base.id) };
}
