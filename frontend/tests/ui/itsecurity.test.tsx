// @vitest-environment jsdom
/**
 * View "IT-Security" and the box of the kind advisory, with the test cases of doc/testcases/Q-IT.testcases.md
 * (Q-IT-01, U-37, U-38), including those of changes 1 to 4 (level, category). The ID of a test case leads its test.
 */
import { cleanup, fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { LAYER_IDS, layerMeta } from '../../src/contract/master-data';
import type { AdvisoryItem, Country, Snapshot, StatusResponse } from '../../src/contract/types';
import { LAYER_LIST_IDS, NOTICE_SLOT, TILE_SLOTS, TOAST_SLOTS } from '../../src/domain/layer-slots';
import { parseRoute, writeRoute } from '../../src/domain/route';
import { layerRenderers } from '../../src/map/layers/renderers';
import { SEVERITY_COLORS } from '../../src/theme/fixed';
import { createInitialState } from '../../src/state/initial-state';
import type { AppStoreBundle } from '../../src/state/store';
import { createAppStore } from '../../src/state/store';
import { App } from '../../src/ui/App';
import { ListView } from '../../src/ui/lists/ListView';
import { statusFor } from '../support/fixtures';
import { renderWithServices } from '../support/render';
import { loadInto } from '../support/store';

afterEach(cleanup);

/** Now of the test cases. */
const NOW_ISO = '2026-12-20T10:00:00Z';
const NOW_MS = Date.parse(NOW_ISO);

function advisory(
  fields: Pick<AdvisoryItem, 'id' | 'title' | 'url' | 'source' | 'time'> & Partial<AdvisoryItem>,
): AdvisoryItem {
  return { kind: 'advisory', regionIds: [], regionMatch: 'none', lang: 'de', category: 'browser', ...fields };
}

const CSW1 = advisory({
  id: 'https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/DE/2026/2026-315732-1032_bits.html',
  title: 'Version 1.0: Google Chrome - Neue Schwachstelle wird aktiv ausgenutzt',
  url: 'https://www.bsi.bund.de/SharedDocs/Cybersicherheitswarnungen/DE/2026/2026-315732-1032_bits.html',
  source: 'BSI',
  time: '2026-12-11T11:25:00Z',
});
const BC1 = advisory({
  id: 'WID-TW-2026-0413',
  title: 'DrayTek Vigor: Mehrere Schwachstellen',
  category: 'network',
  url: 'https://wid.cert-bund.de/portal/wid/buergercert/details?uuid=ebc4a292-5318-41ee-b336-31c5a5bb0e68',
  source: 'BSI Bürger-CERT',
  time: '2026-12-18T12:40:46Z',
  summary:
    'Ein Angreifer mit gültigen Zugangsdaten kann über das Netzwerk mehrere Schwachstellen in DrayTek Vigor ausnutzen, um schädliche Befehle auf dem Router auszuführen.',
  reference: 'WID-TW-2026-0413',
});
const BC2 = advisory({
  id: 'WID-TW-2026-0412',
  title: 'Google Chrome: Mehrere Schwachstellen',
  url: 'https://wid.cert-bund.de/portal/wid/buergercert/details?uuid=566a1606-6fa0-42d7-b446-bf8952c7de3b',
  source: 'BSI Bürger-CERT',
  time: '2026-12-14T11:05:00Z',
  summary:
    'Ein Angreifer kann mehrere Schwachstellen in Google Chrome ausnutzen, um schädlichen Programmcode auszuführen.',
  reference: 'WID-TW-2026-0412',
});
const CA1 = advisory({
  id: 'https://www.cert.at/de/warnungen/2026/12/weitere-kritische-sicherheitslucke-in-microsoft-internet-information-services-iis-aktiv-ausgenutzt-updates-verfugbar',
  title: 'Kritische Sicherheitslücke in Google Chrome - aktiv ausgenutzt - Updates verfügbar',
  url: 'https://www.cert.at/de/warnungen/2026/12/weitere-kritische-sicherheitslucke-in-microsoft-internet-information-services-iis-aktiv-ausgenutzt-updates-verfugbar',
  source: 'CERT.at',
  time: '2026-12-10T22:01:17Z',
});

const CB1 = advisory({
  id: 'WID-SEC-2026-5413',
  title: 'Apple iOS: Mehrere Schwachstellen',
  category: 'mobile',
  url: 'https://wid.cert-bund.de/portal/wid/securityadvisory?name=WID-SEC-2026-5413',
  source: 'CERT-Bund',
  time: '2026-12-18T12:20:47Z',
  reference: 'WID-SEC-2026-5413',
  level: { rank: 4, label: 'kritisch' },
});

const SOURCES: Record<Country, [name: string, url: string]> = {
  DE: ['BSI', 'https://www.bsi.bund.de/'],
  AT: ['CERT.at', 'https://www.cert.at/de/warnungen/'],
  CH: ['BACS', 'https://www.bacs.admin.ch/de/aktuelle-vorfaelle'],
};

function advisories(country: Country, items: AdvisoryItem[]): Snapshot {
  return {
    schema: 1,
    layer: 'itsecurity',
    scope: country,
    status: 'ok',
    source: SOURCES[country][0],
    sourceUrl: SOURCES[country][1],
    generatedAt: '2026-12-20T09:58:00Z',
    updatedAt: '2026-12-20T09:58:00Z',
    note: { key: 'layer.itsecurity.note' },
    coverage: [],
    issues: [],
    stats: {},
    items,
  };
}

/** The status of a country as the server gives it at the time of the test cases, with the layer itsecurity. */
function statusWith(country: Country, itemCount: number): StatusResponse {
  const status = statusFor(country);
  return {
    ...status,
    serverTime: NOW_ISO,
    layers: {
      ...status.layers,
      itsecurity: {
        scope: country,
        status: 'ok',
        version: 'test0001',
        url: `data/v1/${country}/itsecurity.test0001.json`,
        checkedAt: '2026-12-20T09:58:00Z',
        generatedAt: '2026-12-20T09:58:00Z',
        sourceUpdatedAt: '2026-12-20T09:58:00Z',
        itemCount,
        issues: [],
        stale: false,
        intervalSec: 1800,
        lastError: null,
      },
    },
  };
}

/** A store as the page builds it from its address, with the advisories of the given countries loaded. */
function storeWith(search: string, loaded: Partial<Record<Country, AdvisoryItem[]>>): AppStoreBundle {
  const bundle = createAppStore(
    createInitialState({
      country: 'DE',
      route: parseRoute(search),
      embedded: false,
      themeAttribute: null,
      themeChoice: null,
      settings: {},
      environment: { online: true, visible: true, systemDark: false, nowMs: NOW_MS },
    }),
  );
  for (const [country, items] of Object.entries(loaded) as [Country, AdvisoryItem[]][]) {
    bundle.actions.statusReceived(statusWith(country, items.length), NOW_MS);
    loadInto(bundle, null, [advisories(country, items)]);
  }
  return bundle;
}

function titles(): (string | null)[] {
  return screen.getAllByRole('article').map((card) => within(card).getByRole('heading').textContent);
}

describe('layer itsecurity outside its view (Q-IT-01)', () => {
  it('Q-IT-01.AC01.TC01: the layer list has no entry "IT-Security" and counts only its own layers', () => {
    renderWithServices(<App />, storeWith('?country=DE', { DE: [CSW1, BC1] }));
    const layers = screen.getByRole('region', { name: 'Ebenen' });
    expect(within(layers).queryByText('IT-Security')).not.toBeInTheDocument();
    expect(LAYER_LIST_IDS).not.toContain('itsecurity');
    const listed = LAYER_LIST_IDS.filter((id) => layerMeta(id).onMap).length;
    expect(listed).toBe(LAYER_IDS.filter((id) => layerMeta(id).onMap).length);
    expect(within(layers).getByText(new RegExp(`^\\d+ / ${listed} aktiv$`))).toBeInTheDocument();
  });

  it('Q-IT-01.AC01.TC02: "Messwerte im Überblick" has no tile of the layer', () => {
    renderWithServices(<App />, storeWith('?country=DE', { DE: [CSW1, BC1] }));
    const metrics = screen.getByRole('region', { name: 'Messwerte im Überblick' });
    expect(within(metrics).queryByText(/IT-Security/)).not.toBeInTheDocument();
    expect(TILE_SLOTS.map((slot) => slot.layer)).not.toContain('itsecurity');
  });

  it('Q-IT-01.AC01.TC03: the map has no source and no layer of itsecurity', () => {
    expect(layerMeta('itsecurity').onMap).toBe(false);
    expect(layerRenderers.itsecurity).toBeUndefined();
  });

  it('brings no map notice and no short notice about new entries', () => {
    expect(NOTICE_SLOT?.layer).not.toBe('itsecurity');
    expect(TOAST_SLOTS.map((slot) => slot.layer)).not.toContain('itsecurity');
  });
});

describe('view "IT-Security" (U-37)', () => {
  it('U-37.AC01.TC01: is the fourth tab', () => {
    renderWithServices(<App />, storeWith('?country=DE', { DE: [CSW1, BC1] }));
    const names = ['Lagekarte', 'Messwerte', 'Warnungen', 'IT-Security'];
    const tabs = screen.getAllByRole('tab');
    expect(tabs).toHaveLength(names.length);
    tabs.forEach((tab, index) => {
      expect(tab).toHaveAccessibleName(names[index]);
    });
  });

  it('U-37.AC02.TC01: a link opens the view for its country, without a selection of a layer', () => {
    const search = '?country=AT&view=itsecurity';
    expect(parseRoute(search)).toMatchObject({ country: 'AT', view: 'itsecurity' });
    expect(writeRoute('', parseRoute(search))).toBe(search);
    renderWithServices(<App />, storeWith(search, { AT: [CA1], DE: [BC1] }));
    expect(screen.getByRole('tab', { name: /IT-Security/, selected: true })).toBeInTheDocument();
    const view = screen.getByRole('tabpanel');
    expect(within(view).getByRole('heading', { name: CA1.title })).toBeInTheDocument();
    expect(within(view).queryByText(BC1.title)).not.toBeInTheDocument();
    expect(within(view).queryByRole('combobox', { name: 'Datenquelle auswählen' })).not.toBeInTheDocument();
    expect(within(view).getByRole('searchbox', { name: /Einträge filtern/ })).toBeInTheDocument();
  });

  it('U-37.AC03.TC01: the region selection has no effect', () => {
    const bundle = storeWith('?country=DE&region=DE-BY', { DE: [BC1, BC2, CSW1] });
    expect(bundle.store.getState().selection.regionId).toBe('DE-BY');
    renderWithServices(<ListView view="itsecurity" />, bundle);
    expect(titles()).toEqual([BC1.title, BC2.title, CSW1.title]);
  });

  it('U-37.AC04.TC01: the text filter matches the title', () => {
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=DE', { DE: [BC1, BC2] }));
    fireEvent.change(screen.getByRole('searchbox', { name: /Einträge filtern/ }), {
      target: { value: 'chrome' },
    });
    expect(titles()).toEqual([BC2.title]);
  });

  it('U-37.AC04.TC02: the text filter matches the short text', () => {
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=DE', { DE: [BC1, BC2] }));
    fireEvent.change(screen.getByRole('searchbox', { name: /Einträge filtern/ }), {
      target: { value: 'Router' },
    });
    expect(titles()).toEqual([BC1.title]);
  });

  it('U-37.AC05.TC01: a country without advisories shows the empty state and the layer notice', () => {
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=AT', { AT: [] }));
    // The status line is a live region too; the empty state is the one with the cause.
    const empty = screen.getAllByRole('status').find((element) => element.classList.contains('empty'));
    expect(empty).toHaveTextContent('Keine Einträge im abgefragten Umfang');
    expect(empty).toHaveTextContent(
      /Warnungen und Sicherheitshinweise der nationalen Stellen für IT-Sicherheit/,
    );
    expect(screen.queryByRole('article')).not.toBeInTheDocument();
  });
});

describe('box of the kind advisory (U-38)', () => {
  function expectBoxOfBc1(box: HTMLElement): void {
    expect(within(box).getByText('IT-Security')).toBeInTheDocument();
    expect(box.querySelector('time')).toHaveAttribute('datetime', '2026-12-18T12:40:46Z');
    expect(box.querySelector('time')).toHaveTextContent('18.12.');
    expect(
      within(box).getByRole('heading', { name: 'DrayTek Vigor: Mehrere Schwachstellen' }),
    ).toBeInTheDocument();
    expect(within(box).getByText(BC1.summary ?? '')).toBeInTheDocument();
    expect(within(box).getByText('WID-TW-2026-0413')).toBeInTheDocument();
    expect(
      within(box).getByRole('link', { name: /Originalquelle öffnen · BSI Bürger-CERT/ }),
    ).toHaveAttribute('href', BC1.url);
    expect(within(box).queryByRole('button', { name: /Auf Karte anzeigen/ })).not.toBeInTheDocument();
  }

  it('U-38.AC01.TC01: the compact box shows header, time, title, short text, number and source link', () => {
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=DE', { DE: [BC1] }));
    expectBoxOfBc1(screen.getByRole('article'));
  });

  it('U-38.AC01.TC02: the detail sheet shows the same content as the box', () => {
    const bundle = storeWith('?country=DE&view=itsecurity', { DE: [BC1] });
    renderWithServices(<App />, bundle);
    fireEvent.click(screen.getByRole('button', { name: `Details öffnen: ${BC1.title}` }));
    expect(bundle.store.getState().ui.sheet).toEqual({ type: 'item', layer: 'itsecurity', itemId: BC1.id });
    const sheet = screen.getByRole('dialog');
    expectBoxOfBc1(within(sheet).getByRole('article'));
  });

  it('U-38.AC02.TC01: an advisory without short text and number shows neither', () => {
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=AT', { AT: [CA1] }));
    const box = screen.getByRole('article');
    expect(within(box).getByText('IT-Security')).toBeInTheDocument();
    expect(box.querySelector('time')).toHaveAttribute('datetime', '2026-12-10T22:01:17Z');
    expect(within(box).getByRole('heading', { name: CA1.title })).toBeInTheDocument();
    expect(within(box).getByRole('link', { name: /Originalquelle öffnen · CERT.at/ })).toHaveAttribute(
      'href',
      CA1.url,
    );
    expect(box.querySelector('.card-text')).toBeNull();
    expect(box.querySelector('.card-sub')).toBeNull();
  });

  function badgesOf(box: HTMLElement): HTMLElement[] {
    return [...box.querySelectorAll<HTMLElement>('.badge')];
  }

  /** An advisory on a browser that its issuer rates as critical. */
  const CRITICAL_BROWSER: AdvisoryItem = { ...BC2, level: { rank: 4, label: 'kritisch' } };

  function expectLevelThenCategory(box: HTMLElement): void {
    expect(badgesOf(box).map((badge) => badge.textContent)).toEqual(['Extrem', 'Browser']);
    expect(within(box).queryByText(/kritisch/)).not.toBeInTheDocument();
  }

  it('U-38.AC12.TC01: the compact box shows the level and the category', () => {
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=DE', { DE: [CRITICAL_BROWSER] }));
    expectLevelThenCategory(screen.getByRole('article'));
  });

  it('U-38.AC12.TC02: the detail sheet shows the level and the category', () => {
    renderWithServices(<App />, storeWith('?country=DE&view=itsecurity', { DE: [CRITICAL_BROWSER] }));
    fireEvent.click(screen.getByRole('button', { name: `Details öffnen: ${BC2.title}` }));
    expectLevelThenCategory(within(screen.getByRole('dialog')).getByRole('article'));
  });

  it('U-38.AC13.TC01: an advisory without a level shows only its category', () => {
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=DE', { DE: [BC1] }));
    expect(badgesOf(screen.getByRole('article')).map((badge) => badge.textContent)).toEqual([
      'Router & Heimnetz',
    ]);
  });

  it('U-38.AC14.TC01: the level badge has the word and the colour of the warning severity of its rank', () => {
    const ranked = ([1, 2, 3, 4] as const).map((rank) =>
      advisory({
        id: `rank-${rank}`,
        title: `Hinweis der Stufe ${rank}`,
        url: `https://www.example.org/${rank}`,
        source: 'BSI',
        time: `2026-12-1${9 - rank}T08:00:00Z`,
        level: { rank, label: `Stufe ${rank}` },
      }),
    );
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=DE', { DE: ranked }));
    const levels = screen
      .getAllByRole('article')
      .map((box) => badgesOf(box)[0])
      .map((badge) => [badge?.textContent, badge?.style.getPropertyValue('--badge-color')]);
    expect(levels).toEqual([
      ['Gering', SEVERITY_COLORS.Minor],
      ['Mäßig', SEVERITY_COLORS.Moderate],
      ['Schwer', SEVERITY_COLORS.Severe],
      ['Extrem', SEVERITY_COLORS.Extreme],
    ]);
  });

  it('U-38.AC05.TC01: the level does not change the order', () => {
    const later: AdvisoryItem = { ...BC1, time: '2026-12-19T09:00:00Z' };
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=DE', { DE: [later, CB1] }));
    expect(titles()).toEqual([BC1.title, CB1.title]);
  });

  it('lists the advisories of all countries together newest first (Q-IT-07, found in review)', () => {
    const austrian: AdvisoryItem = { ...CA1, time: '2026-12-19T09:00:00Z' };
    renderWithServices(
      <ListView view="itsecurity" />,
      storeWith('?country=ALL', { DE: [BC1, BC2], AT: [austrian], CH: [] }),
    );
    expect(titles()).toEqual([CA1.title, BC1.title, BC2.title]);
  });

  it('U-38.AC11.TC01: every category has its name, all in the same colour', () => {
    const categories = [
      'mobile',
      'computer',
      'browser',
      'apps',
      'network',
      'smarthome',
      'payment',
      'accounts',
    ] as const;
    const items = categories.map((category, index) =>
      advisory({
        id: `category-${category}`,
        title: `Hinweis ${index + 1}`,
        url: `https://www.example.org/${category}`,
        source: 'BSI',
        time: `2026-12-1${9 - index}T08:00:00Z`,
        category,
      }),
    );
    renderWithServices(<ListView view="itsecurity" />, storeWith('?country=DE', { DE: items }));
    const badges = screen.getAllByRole('article').map((box) => badgesOf(box)[0]);
    expect(badges.map((badge) => badge?.textContent)).toEqual([
      'Smartphone & Tablet',
      'Computer & Betriebssystem',
      'Browser',
      'Apps & Programme',
      'Router & Heimnetz',
      'Smart Home',
      'Online-Banking & Bezahlen',
      'Konten & Online-Dienste',
    ]);
    expect(new Set(badges.map((badge) => badge?.getAttribute('style'))).size).toBe(1);
  });
});
