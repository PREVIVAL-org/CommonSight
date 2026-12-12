/**
 * The address follows the selection (Architecture 9.9): written at the start and on every change of country,
 * region or view, without history entries; an older entry of the page gets the current address.
 */
import { describe, expect, it } from 'vitest';
import { startRouteSync } from '../../src/application/route-sync';
import type { BrowserLocation } from '../../src/infrastructure/browser-location';
import { createTestStore } from '../support/store';

/** Address double: the query, how often it was replaced, and "back" to an entry with another query. */
class FakeLocation implements BrowserLocation {
  replaced = 0;
  private listener: (() => void) | null = null;

  constructor(public query = '') {}

  search(): string {
    return this.query;
  }

  replace(search: string): void {
    this.query = search;
    this.replaced++;
  }

  onPop(listener: () => void): () => void {
    this.listener = listener;
    return () => {
      this.listener = null;
    };
  }

  /** The browser moved to an entry of this page that still has an older address. */
  popTo(query: string): void {
    this.query = query;
    this.listener?.();
  }
}

describe('route sync', () => {
  it('writes the selection to the address at the start and keeps the parameters of the host page', () => {
    const { store } = createTestStore('AT');
    const location = new FakeLocation('?thread=42');
    startRouteSync(store, location);
    expect(location.query).toBe('?thread=42&country=AT');
  });

  it('follows country, region and view, and nothing else', () => {
    const { store, actions } = createTestStore('AT');
    const location = new FakeLocation();
    startRouteSync(store, location);
    actions.choosePlace('AT:AT-9');
    expect(location.query).toBe('?country=AT&region=AT-9');
    actions.setView('events');
    expect(location.query).toBe('?country=AT&region=AT-9&view=events');
    actions.setCountry('CH');
    expect(location.query).toBe('?country=CH&view=events');
    const writes = location.replaced;
    actions.toggleLayer('air');
    actions.setQuery('wien');
    expect(location.replaced).toBe(writes);
  });

  it('gives an older entry of the page the current address instead of bringing its selection back', () => {
    const { store, actions } = createTestStore('AT');
    const location = new FakeLocation();
    startRouteSync(store, location);
    actions.setCountry('DE');
    location.popTo('?country=AT');
    expect(location.query).toBe('?country=DE');
    expect(store.getState().selection.country).toBe('DE');
  });

  it('stops with the element', () => {
    const { store, actions } = createTestStore('AT');
    const location = new FakeLocation();
    const stop = startRouteSync(store, location);
    stop();
    actions.setCountry('DE');
    expect(location.query).toBe('?country=AT');
  });
});
