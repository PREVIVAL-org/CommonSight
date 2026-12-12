/**
 * The query of the page's address: read it, replace it without loading the page or adding a history entry, and
 * hear when the browser moved to another entry (back, forward).
 */

export type Unsubscribe = () => void;

export interface BrowserLocation {
  /** The query of the address, '' or starting with '?'. */
  search(): string;
  /** Puts another query in the place of the current one; path, fragment and the state of the entry stay. */
  replace(search: string): void;
  onPop(listener: () => void): Unsubscribe;
}

export function createBrowserLocation(win: Window): BrowserLocation {
  return {
    search: () => win.location.search,
    replace: (search) => {
      // The state of the entry is kept: the detail sheets count their entries in it (browser-history).
      // A full address, not path + query: a path starting with '//' would be read as another host.
      const url = new URL(win.location.href);
      url.search = search;
      win.history.replaceState(win.history.state, '', url.href);
    },
    onPop: (listener) => {
      win.addEventListener('popstate', listener);
      return () => win.removeEventListener('popstate', listener);
    },
  };
}
