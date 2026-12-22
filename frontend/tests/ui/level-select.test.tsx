// @vitest-environment jsdom
/**
 * The selector "Warnstufe" of the views "Warnungen" and "IT-Security" (U-39), with the test cases of
 * doc/testcases/U-39.testcases.md. The ID of a test case leads its test.
 */
import { cleanup, fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { startRouteSync } from '../../src/application/route-sync';
import type {
  AdvisoryItem,
  Country,
  Item,
  Severity,
  Snapshot,
  StatusResponse,
} from '../../src/contract/types';
import { filterByLevel, levelRank } from '../../src/domain/level-filter';
import { parseRoute } from '../../src/domain/route';
import type { BrowserLocation } from '../../src/infrastructure/browser-location';
import { createInitialState } from '../../src/state/initial-state';
import { createSelectors } from '../../src/state/selectors';
import type { AppStoreBundle } from '../../src/state/store';
import { createAppStore } from '../../src/state/store';
import { ListView } from '../../src/ui/lists/ListView';
import { formats, NOW, t } from '../support/deps';
import { snapshot, statusFor } from '../support/fixtures';
import { renderWithServices } from '../support/render';
import { loadInto } from '../support/store';

afterEach(cleanup);

const selectors = createSelectors({ t, format: formats }, new Intl.Collator('de'));

/** The page as it starts with this address. */
function pageAt(search: string): AppStoreBundle {
  return createAppStore(
    createInitialState({
      country: 'AT',
      route: parseRoute(search),
      embedded: false,
      themeAttribute: null,
      themeChoice: null,
      settings: {},
      environment: { online: true, visible: true, systemDark: false, nowMs: NOW },
    }),
  );
}

/** Warnings of AT, one per severity, with the severity as id and the given areas. */
function warnings(severities: readonly Severity[], area = 'Wien'): Snapshot {
  const base = snapshot('warnings-AT');
  const first = base.items[0]!;
  const items = severities.map((severity) => ({
    ...first,
    id: severity,
    title: `Warnung ${severity}`,
    severity,
    area,
    regionIds: ['AT-9'],
    sections: [],
  }));
  return { ...base, scope: 'AT', items } as Snapshot;
}

const ALL_SEVERITIES: readonly Severity[] = ['Minor', 'Moderate', 'Severe', 'Extreme', 'Unknown'];

/** An advisory with the rank as id; rank 0: without a level. */
function advisory(rank: number, title = 'Google Chrome: Mehrere Schwachstellen'): AdvisoryItem {
  return {
    kind: 'advisory',
    id: `rank-${rank}`,
    title: `${title} (${rank})`,
    url: `https://wid.cert-bund.de/portal/wid/securityadvisory?name=rank-${rank}`,
    source: 'CERT-Bund',
    time: `2026-09-2${rank}T10:00:00Z`,
    regionIds: [],
    regionMatch: 'none',
    lang: 'de',
    category: 'browser',
    ...(rank === 0 ? {} : { level: { rank, label: `Stufe ${rank}` } }),
  };
}

const ALL_RANKS = [0, 1, 2, 3, 4].map((rank) => advisory(rank));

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

/** The status of a country with the layer `itsecurity`, which the fixture does not have. */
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
        itemCount: 5,
        issues: [],
        stale: false,
        intervalSec: 1800,
        lastError: null,
      },
    },
  };
}

/** "Warnungen" of AT with one warning per severity. */
function warningsPage(search: string, severities = ALL_SEVERITIES): AppStoreBundle {
  const bundle = pageAt(search);
  loadInto(bundle, statusFor('AT'), [warnings(severities)]);
  return bundle;
}

/** "IT-Security" of AT with one advisory per rank and one without a level. */
function advisoriesPage(search: string, items = ALL_RANKS): AppStoreBundle {
  const bundle = pageAt(search);
  loadInto(bundle, statusWithAdvisories('AT'), [advisories('AT', items)]);
  return bundle;
}

function shown(bundle: AppStoreBundle, view: 'events' | 'itsecurity'): string[] {
  return selectors
    .list(bundle.store.getState(), view)
    .views.map((card: { base: { id: Item['id'] } }) => card.base.id)
    .sort();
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

function levelSelect(): HTMLSelectElement {
  return screen.getByRole('combobox', { name: 'Warnstufe' });
}

describe('the selector "Warnstufe" (U-39)', () => {
  it('U-39.AC01.TC01: "Warnungen" offers the four choices, "Alle" selected', () => {
    renderWithServices(<ListView view="events" />, warningsPage('?country=AT&view=events'));
    expect(
      within(levelSelect())
        .getAllByRole('option')
        .map((option) => option.textContent),
    ).toEqual(['Alle', 'ab Mäßig', 'ab Schwer', 'nur Extrem']);
    expect(levelSelect().selectedOptions[0]?.textContent).toBe('Alle');
  });

  it('U-39.AC01.TC02: "IT-Security" offers the same choices, "Alle" selected', () => {
    renderWithServices(<ListView view="itsecurity" />, advisoriesPage('?country=AT&view=itsecurity'));
    expect(
      within(levelSelect())
        .getAllByRole('option')
        .map((option) => option.textContent),
    ).toEqual(['Alle', 'ab Mäßig', 'ab Schwer', 'nur Extrem']);
    expect(levelSelect().selectedOptions[0]?.textContent).toBe('Alle');
  });

  it('U-39.AC02.TC01: "Messwerte" has no selector', () => {
    renderWithServices(<ListView view="measurements" />, warningsPage('?country=AT&view=measurements'));
    expect(screen.queryByRole('combobox', { name: 'Warnstufe' })).not.toBeInTheDocument();
  });

  it.each(['nature', 'traffic'])(
    'U-39.AC02.TC02/TC03: "Warnungen" with the layer %s has no selector',
    (layer) => {
      const bundle = warningsPage('?country=AT&view=events');
      bundle.actions.setListLayer('events', layer);
      renderWithServices(<ListView view="events" />, bundle);
      expect(screen.queryByRole('combobox', { name: 'Warnstufe' })).not.toBeInTheDocument();
    },
  );

  it.each([
    ['U-39.AC03.TC01', 'all', ['Extreme', 'Minor', 'Moderate', 'Severe', 'Unknown']],
    ['U-39.AC03.TC02', 'Moderate', ['Extreme', 'Moderate', 'Severe']],
    ['U-39.AC03.TC03', 'Severe', ['Extreme', 'Severe']],
    ['U-39.AC03.TC04', 'Extreme', ['Extreme']],
  ] as const)('%s: warnings from the level %s', (_id, level, expected) => {
    const bundle = warningsPage('?country=AT&view=events');
    bundle.actions.setMinLevel(level);
    expect(shown(bundle, 'events')).toEqual(expected);
  });

  it.each([
    ['U-39.AC04.TC01', 'all', ['rank-0', 'rank-1', 'rank-2', 'rank-3', 'rank-4']],
    ['U-39.AC04.TC02', 'Moderate', ['rank-2', 'rank-3', 'rank-4']],
    ['U-39.AC04.TC03', 'Severe', ['rank-3', 'rank-4']],
    ['U-39.AC04.TC04', 'Extreme', ['rank-4']],
  ] as const)('%s: advisories from the level %s', (_id, level, expected) => {
    const bundle = advisoriesPage('?country=AT&view=itsecurity');
    bundle.actions.setMinLevel(level);
    expect(shown(bundle, 'itsecurity')).toEqual(expected);
  });

  it('U-39.AC03.TC05: choosing in the field filters the cards', () => {
    renderWithServices(<ListView view="events" />, warningsPage('?country=AT&view=events'));
    fireEvent.change(levelSelect(), { target: { value: 'Severe' } });
    const titles = screen
      .getAllByRole('article')
      .map((card) => within(card).getByRole('heading').textContent);
    expect([...titles].sort()).toEqual(['Warnung Extreme', 'Warnung Severe']);
  });

  it('U-39.AC05.TC01: level and text filter both count', () => {
    const bundle = advisoriesPage('?country=AT&view=itsecurity', [
      advisory(4, 'Google Chrome: Mehrere Schwachstellen'),
      advisory(3, 'Mozilla Firefox: Mehrere Schwachstellen'),
      advisory(1, 'Google Chrome: Schwachstelle'),
    ]);
    bundle.actions.setMinLevel('Severe');
    bundle.actions.setQuery('chrome');
    expect(shown(bundle, 'itsecurity')).toEqual(['rank-4']);
  });

  it('U-39.AC06.TC01: a level without entries shows "Keine passenden Einträge"', () => {
    const bundle = advisoriesPage('?country=AT&view=itsecurity', [advisory(0), advisory(2)]);
    renderWithServices(<ListView view="itsecurity" />, bundle);
    fireEvent.change(levelSelect(), { target: { value: 'Extreme' } });
    const empty = screen.getAllByRole('status').find((element) => element.classList.contains('empty'));
    expect(empty).toHaveTextContent('Keine passenden Einträge');
    expect(screen.queryByRole('article')).not.toBeInTheDocument();
  });

  it('U-39.AC07.TC01: the level of an item is the severity of a warning or the rank of an advisory', () => {
    const [minor, , , extreme, unknown] = warnings(ALL_SEVERITIES).items;
    expect([minor, extreme, unknown].map((item) => levelRank(item!))).toEqual([1, 4, null]);
    expect(ALL_RANKS.map(levelRank)).toEqual([null, 1, 2, 3, 4]);
    // What the section "Grenzgebiet" is filtered with: the same function as the list.
    expect(
      filterByLevel([...warnings(ALL_SEVERITIES).items, ...ALL_RANKS], 'Severe').map((item) => item.id),
    ).toEqual(['Severe', 'Extreme', 'rank-3', 'rank-4']);
  });
});

describe('the level in the address (U-39, U-62)', () => {
  it.each([
    ['U-39.AC08.TC01', '?country=AT&view=events&level=severe', 'Severe'],
    ['U-39.AC08.TC02', '?country=AT&view=events&level=moderate', 'Moderate'],
    ['U-39.AC08.TC03', '?country=AT&view=events&level=EXTREME', 'Extreme'],
    ['U-39.AC08.TC04', '?country=AT&view=events&level=minor', 'all'],
    ['U-39.AC08.TC05', '?country=AT&view=events&level=5', 'all'],
    ['U-39.AC08.TC06', '?country=AT&view=events', 'all'],
  ] as const)('%s: %s opens with the level %s', (_id, search, level) => {
    expect(pageAt(search).store.getState().selection.minLevel).toBe(level);
  });

  it('U-39.AC08.TC07: a link with a level opens the list filtered, in "IT-Security" too', () => {
    expect(shown(warningsPage('?country=AT&view=events&level=severe'), 'events')).toEqual([
      'Extreme',
      'Severe',
    ]);
    expect(shown(advisoriesPage('?country=AT&view=itsecurity&level=extreme'), 'itsecurity')).toEqual([
      'rank-4',
    ]);
  });

  it('U-39.AC09.TC01: the address follows the selector and has no level for "Alle"', () => {
    const bundle = warningsPage('?country=AT&view=events');
    const location = new FakeLocation('?country=AT&view=events');
    startRouteSync(bundle.store, location);

    bundle.actions.setMinLevel('Severe');
    expect(location.query).toBe('?country=AT&view=events&level=severe');
    bundle.actions.setQuery('Wien');
    expect(location.query).toBe('?country=AT&view=events&q=Wien&level=severe');
    bundle.actions.setMinLevel('all');
    expect(location.query).toBe('?country=AT&view=events&q=Wien');
  });

  it('U-39.AC10.TC01: another view resets the level, and the address loses it', () => {
    const bundle = warningsPage('?country=AT&view=events&level=severe');
    const location = new FakeLocation('?country=AT&view=events&level=severe');
    startRouteSync(bundle.store, location);

    bundle.actions.setView('itsecurity');

    expect(bundle.store.getState().selection.minLevel).toBe('all');
    expect(location.query).toBe('?country=AT&view=itsecurity');
  });

  it('U-39.AC10.TC02: another layer of the list resets the level', () => {
    const bundle = warningsPage('?country=AT&view=events&level=severe');
    const location = new FakeLocation('?country=AT&view=events&level=severe');
    startRouteSync(bundle.store, location);

    bundle.actions.setListLayer('events', 'nature');

    expect(bundle.store.getState().selection.minLevel).toBe('all');
    expect(location.query).toBe('?country=AT&view=events');
  });

  it('U-39.AC10.TC03: another country or region keeps the level', () => {
    const bundle = warningsPage('?country=AT&view=events&level=severe');
    const location = new FakeLocation('?country=AT&view=events&level=severe');
    startRouteSync(bundle.store, location);

    bundle.actions.setRegion('AT-9');
    expect(location.query).toBe('?country=AT&region=AT-9&view=events&level=severe');
    bundle.actions.setCountry('CH');
    expect(bundle.store.getState().selection.minLevel).toBe('Severe');
    expect(location.query).toBe('?country=CH&view=events&level=severe');
  });

  it.each([
    ['U-39.AC11.TC01', '?country=AT&level=severe', '?country=AT'],
    ['U-39.AC11.TC02', '?country=AT&view=measurements&level=severe', '?country=AT&view=measurements'],
  ])('%s: %s starts without a level, and the address drops it', (_id, search, cleaned) => {
    const bundle = pageAt(search);
    const location = new FakeLocation(search);
    startRouteSync(bundle.store, location);

    expect(bundle.store.getState().selection.minLevel).toBe('all');
    expect(location.query).toBe(cleaned);
  });
});
