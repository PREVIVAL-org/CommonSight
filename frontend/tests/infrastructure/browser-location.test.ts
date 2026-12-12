/**
 * The address of the page: its query is replaced in place, with path, fragment and the state of the history entry
 * kept (Architecture 9.9).
 */
import { describe, expect, it, vi } from 'vitest';
import { createBrowserLocation } from '../../src/infrastructure/browser-location';

describe('browser location', () => {
  it('replaces the query and keeps path, fragment and the state of the entry', () => {
    const replaceState = vi.fn();
    const win = {
      location: { href: 'https://example.org//lagezentrum/?country=AT#karte', search: '?country=AT' },
      history: { state: { commonsightSheet: 1 }, replaceState },
    } as unknown as Window;
    const location = createBrowserLocation(win);
    expect(location.search()).toBe('?country=AT');
    location.replace('?country=DE');
    expect(replaceState).toHaveBeenCalledWith(
      { commonsightSheet: 1 },
      '',
      'https://example.org//lagezentrum/?country=DE#karte',
    );
    location.replace('');
    expect(replaceState).toHaveBeenLastCalledWith(
      { commonsightSheet: 1 },
      '',
      'https://example.org//lagezentrum/#karte',
    );
  });

  it('reports back and forward until it is stopped', () => {
    const listeners = new Set<() => void>();
    const win = {
      addEventListener: (_type: string, listener: () => void) => listeners.add(listener),
      removeEventListener: (_type: string, listener: () => void) => listeners.delete(listener),
    } as unknown as Window;
    const listener = vi.fn();
    const stop = createBrowserLocation(win).onPop(listener);
    for (const each of listeners) each();
    expect(listener).toHaveBeenCalledTimes(1);
    stop();
    expect(listeners.size).toBe(0);
  });
});
