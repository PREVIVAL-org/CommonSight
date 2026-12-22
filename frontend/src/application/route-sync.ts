/**
 * Keeps the address of the page in step with the selection (Architecture 9.9): country, region, view, the text
 * filter of the list (U-62) and its lowest level (U-39) are always in the address, so every state can be linked and
 * survives a reload.
 *
 * The address is read once, when the element starts (initial state); from then on the state leads and the address
 * follows without a history entry of its own. "Back" therefore leaves the page as before, and when the browser
 * moves to an older entry of this page (the detail sheets add such entries), that entry gets the current address
 * instead of bringing an old selection back.
 */
import { writeRoute } from '../domain/route';
import type { BrowserLocation } from '../infrastructure/browser-location';
import type { AppStore } from '../state/store';

export function startRouteSync(store: AppStore, location: BrowserLocation): () => void {
  const write = (): void => {
    const { country, regionId, view, query, minLevel } = store.getState().selection;
    const current = location.search();
    const next = writeRoute(current, { page: 'map', country, regionId, view, query, minLevel });
    if (next !== current) location.replace(next);
  };

  write();
  const unsubscribe = store.subscribe((state, previous) => {
    const a = state.selection;
    const b = previous.selection;
    if (
      a.country !== b.country ||
      a.regionId !== b.regionId ||
      a.view !== b.view ||
      a.query !== b.query ||
      a.minLevel !== b.minLevel
    ) {
      write();
    }
  });
  const stopPop = location.onPop(write);

  return () => {
    unsubscribe();
    stopPop();
  };
}
