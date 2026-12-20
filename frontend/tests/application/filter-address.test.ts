/**
 * A link with a filter opens the list filtered, and the address follows the page (U-62, X-WT-14;
 * doc/testcases/X-WT-14.testcases.md).
 */
import { describe, expect, it } from 'vitest';
import { startRouteSync } from '../../src/application/route-sync';
import type { AdvisoryItem, Country, Item, Snapshot, StatusResponse } from '../../src/contract/types';
import { parseRoute } from '../../src/domain/route';
import type { BrowserLocation } from '../../src/infrastructure/browser-location';
import { createInitialState } from '../../src/state/initial-state';
import { createSelectors } from '../../src/state/selectors';
import type { AppStoreBundle } from '../../src/state/store';
import { createAppStore } from '../../src/state/store';
import { formats, NOW, t } from '../support/deps';
import { snapshot, statusFor } from '../support/fixtures';
import { loadInto } from '../support/store';

const selectors = createSelectors({ t, format: formats }, new Intl.Collator('de'));

/** The page as it starts with this address. */
function pageAt(search: string): AppStoreBundle {
  return createAppStore(
    createInitialState({
      country: 'DE',
      route: parseRoute(search),
      embedded: false,
      themeAttribute: null,
      themeChoice: null,
      settings: {},
      environment: { online: true, visible: true, systemDark: false, nowMs: NOW },
    }),
  );
}

/** Warnings of a country: copies of the first warning of the fixture with their own id, area and region. */
function warnings(country: Country, region: string, areas: Record<string, string>): Snapshot {
  const base = snapshot('warnings-AT');
  const first = base.items[0]!;
  const items = Object.entries(areas).map(([id, area]) => ({
    ...first,
    id,
    title: 'Warnung',
    area,
    regionIds: [region],
    sections: [],
  }));
  return { ...base, scope: country, items } as Snapshot;
}

function advisory(id: string, title: string): AdvisoryItem {
  return {
    kind: 'advisory',
    id,
    title,
    url: `https://wid.cert-bund.de/portal/wid/buergercert/details?id=${id}`,
    source: 'BSI Bürger-CERT',
    time: '2026-09-27T10:00:00Z',
    regionIds: [],
    regionMatch: 'none',
    lang: 'de',
    category: 'browser',
    reference: id,
  };
}

function advisories(country: Country, items: AdvisoryItem[]): Snapshot {
  return {
    schema: 1,
    layer: 'itsecurity',
    scope: country,
    status: 'ok',
    source: 'BSI',
    sourceUrl: 'https://www.bsi.bund.de/',
    generatedAt: '2026-09-28T11:58:00Z',
    updatedAt: '2026-09-28T11:58:00Z',
    note: { key: 'layer.itsecurity.note' },
    coverage: [],
    issues: [],
    stats: {},
    items,
  };
}

/** The status of a country with the layer `itsecurity`, which the fixture of AT does not have. */
function statusWithAdvisories(country: Country): StatusResponse {
  const status = statusFor(country);
  return {
    ...status,
    layers: {
      ...status.layers,
      itsecurity: {
        scope: country,
        status: 'ok',
        version: 'test0001',
        url: `data/v1/${country}/itsecurity.test0001.json`,
        checkedAt: '2026-09-28T11:58:00Z',
        generatedAt: '2026-09-28T11:58:00Z',
        sourceUpdatedAt: '2026-09-28T11:58:00Z',
        itemCount: 2,
        issues: [],
        stale: false,
        intervalSec: 1800,
        lastError: null,
      },
    },
  };
}

function shown(bundle: AppStoreBundle, view: 'events' | 'itsecurity'): string[] {
  return selectors
    .list(bundle.store.getState(), view)
    .views.map((card: { base: { id: Item['id'] } }) => card.base.id);
}

class FakeLocation implements BrowserLocation {
  constructor(public query: string) {}

  search(): string {
    return this.query;
  }

  replace(search: string): void {
    this.query = search;
  }

  onPop(): () => void {
    return () => undefined;
  }
}

describe('a link with a filter (U-62)', () => {
  it('U-62.AC01.TC02: opens "Warnungen" with the filter set and the list filtered', () => {
    const bundle = pageAt('?country=CH&view=events&q=Bregaglia');
    loadInto(bundle, statusFor('CH'), [warnings('CH', 'CH-GR', { w: 'Bregaglia', other: 'Val de Bagnes' })]);

    expect(bundle.store.getState().selection).toMatchObject({ view: 'events', query: 'Bregaglia' });
    expect(shown(bundle, 'events')).toEqual(['w']);
  });

  it('U-62.AC03.TC01: another view empties the filter, and the address loses it', () => {
    const bundle = pageAt('?country=CH&view=events&q=Bregaglia');
    const location = new FakeLocation('?country=CH&view=events&q=Bregaglia');
    startRouteSync(bundle.store, location);

    bundle.actions.setView('itsecurity');

    expect(bundle.store.getState().selection.query).toBe('');
    expect(location.query).toBe('?country=CH&view=itsecurity');
  });

  it('U-62.AC04.TC01: in the overview the page starts without a filter, and the address keeps none', () => {
    const bundle = pageAt('?country=CH&q=Bregaglia');
    const location = new FakeLocation('?country=CH&q=Bregaglia');
    startRouteSync(bundle.store, location);

    expect(bundle.store.getState().selection).toMatchObject({ view: 'overview', query: '' });
    expect(location.query).toBe('?country=CH');
  });

  it('U-62.AC06.TC01: the number of an entry finds it in "IT-Security"', () => {
    const bundle = pageAt('?country=DE&view=itsecurity&q=WID-TW-2026-0412');
    loadInto(bundle, statusWithAdvisories('DE'), [
      advisories('DE', [
        advisory('WID-TW-2026-0412', 'Google Chrome: Mehrere Schwachstellen'),
        advisory('WID-TW-2026-0413', 'DrayTek Vigor: Mehrere Schwachstellen'),
      ]),
    ]);

    expect(shown(bundle, 'itsecurity')).toEqual(['WID-TW-2026-0412']);
  });
});

describe('the link of a forum thread (X-WT-14)', () => {
  it('X-WT-14.AC01.TC03: finds the warning in the list', () => {
    const bundle = pageAt('?country=AT&region=AT-9&view=events&q=Wien%2C+Nieder%C3%B6sterreich');
    loadInto(bundle, statusFor('AT'), [
      warnings('AT', 'AT-9', { w1: 'Wien, Niederösterreich', other: 'Tirol' }),
    ]);

    expect(bundle.store.getState().selection).toMatchObject({
      country: 'AT',
      regionId: 'AT-9',
      view: 'events',
    });
    expect(shown(bundle, 'events')).toEqual(['w1']);
  });
});
