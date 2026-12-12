/**
 * Routes of the element (Architecture 9.9): what an address means, which address stands for a state, and that
 * values which are not allowed are ignored.
 */
import { describe, expect, it } from 'vitest';
import { parseRoute, writeRoute } from '../../src/domain/route';

describe('parseRoute', () => {
  it('reads country, region and view, whatever their case', () => {
    expect(parseRoute('?country=at&region=at-9&view=events')).toEqual({
      page: 'map',
      country: 'AT',
      regionId: 'AT-9',
      view: 'events',
    });
    expect(parseRoute('?country=ALL')).toMatchObject({ country: 'ALL', regionId: null, view: 'overview' });
    expect(parseRoute('?view=Events')).toMatchObject({ view: 'events' });
  });

  it('names no country when the address has none, so the saved selection decides (U-10)', () => {
    expect(parseRoute('')).toEqual({ page: 'map', country: null, regionId: null, view: 'overview' });
    expect(parseRoute('?region=AT-9')).toMatchObject({ country: null, regionId: null });
  });

  it('ignores what is not allowed instead of failing', () => {
    expect(parseRoute('?country=FR&view=admin&page=nowhere')).toEqual({
      page: 'map',
      country: null,
      regionId: null,
      view: 'overview',
    });
    expect(parseRoute('?country=DE&region=AT-9')).toMatchObject({ country: 'DE', regionId: null });
    expect(parseRoute('?country=ALL&region=AT-9')).toMatchObject({ country: 'ALL', regionId: null });
    expect(parseRoute('?country=DE&region=DE-XX')).toMatchObject({ regionId: null });
  });
});

describe('writeRoute', () => {
  it('leaves defaults out and reads its own addresses back', () => {
    const route = { page: 'map', country: 'AT', regionId: 'AT-9', view: 'events' } as const;
    expect(writeRoute('', route)).toBe('?country=AT&region=AT-9&view=events');
    expect(parseRoute(writeRoute('', route))).toEqual(route);
    expect(writeRoute('', { page: 'map', country: 'DE', regionId: null, view: 'overview' })).toBe(
      '?country=DE',
    );
    expect(writeRoute('', { page: 'map', country: null, regionId: null, view: 'overview' })).toBe('');
  });

  it('replaces its own parameters and keeps those of the host page', () => {
    const route = { page: 'map', country: 'CH', regionId: null, view: 'overview' } as const;
    expect(writeRoute('?thread=42&country=DE&region=DE-BY&view=events', route)).toBe('?thread=42&country=CH');
    // A page number of the host page is not one of the router's pages.
    expect(writeRoute('?page=3&country=DE', route)).toBe('?page=3&country=CH');
  });

  it('leaves a query alone that already says the route, with the spelling of the host page', () => {
    const route = { page: 'map', country: 'CH', regionId: null, view: 'overview' } as const;
    expect(writeRoute('?debug&q=a%20b&country=CH', route)).toBe('?debug&q=a%20b&country=CH');
  });
});
