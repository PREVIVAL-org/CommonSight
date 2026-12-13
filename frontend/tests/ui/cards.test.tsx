// @vitest-environment jsdom
/**
 * Cards per kind in both variants with a view model as input (U-80 to U-82, Architecture 12.4).
 */
import { cleanup, fireEvent, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it } from 'vitest';
import type { NewsItem, Snapshot } from '../../src/contract/types';
import type { ItemView } from '../../src/domain/views/item-view';
import { toItemView } from '../../src/domain/views/item-view';
import { ItemCard } from '../../src/ui/cards/ItemCard';
import { snapshot } from '../support/fixtures';
import { viewDeps } from '../support/deps';
import { renderWithServices } from '../support/render';

afterEach(cleanup);

function firstView(data: Snapshot, index = 0): ItemView {
  const item = data.items[index];
  if (item === undefined) throw new Error('fixture without item');
  return toItemView(item, { layer: data.layer, source: data.source }, viewDeps());
}

describe('ItemCard', () => {
  it('warning: compact shows level, hazard, area, validity and the shortened first section', () => {
    renderWithServices(<ItemCard view={firstView(snapshot('warnings-AT'))} variant="compact" />);
    expect(screen.getByText('Warnstufe Orange')).toBeInTheDocument();
    expect(screen.getByText('Gewitter')).toBeInTheDocument();
    expect(screen.getByText('Wien, Niederösterreich')).toBeInTheDocument();
    expect(screen.getByText('Gültig ab 28.09., 12:00 bis 29.09., 08:00')).toBeInTheDocument();
    expect(screen.queryByText('Empfehlungen')).not.toBeInTheDocument();
    expect(
      screen.getByRole('button', { name: 'Details öffnen: Gewitterwarnung · Orange' }),
    ).toBeInTheDocument();
  });

  it('warning: full shows all sections', () => {
    renderWithServices(<ItemCard view={firstView(snapshot('warnings-AT'))} variant="full" />);
    expect(screen.getByRole('heading', { name: 'Empfehlungen' })).toBeInTheDocument();
    expect(screen.getByText(/Gegenstände im Freien sichern/)).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Gewitterwarnung · Orange' })).toBeInTheDocument();
  });

  it('measurement: compact shows value and label, full adds basis, origin and facts', () => {
    const view = firstView(snapshot('water-DE'), 1);
    const { unmount } = renderWithServices(<ItemCard view={view} variant="compact" />);
    expect(screen.getByText('845,5 cm')).toBeInTheDocument();
    expect(screen.getByText('Datenstand veraltet')).toBeInTheDocument();
    expect(screen.queryByText(/höchster Schifffahrtswasserstand/)).not.toBeInTheDocument();
    unmount();
    renderWithServices(<ItemCard view={view} variant="full" />);
    expect(screen.getByText(/höchster Schifffahrtswasserstand/)).toBeInTheDocument();
    expect(screen.getByText('Einstufung der Quelle')).toBeInTheDocument();
    expect(screen.getByText('1.234,5 m³/s')).toBeInTheDocument();
  });

  it('model value, earthquake, traffic, index and news show their fields', () => {
    renderWithServices(
      <>
        <ItemCard view={firstView(snapshot('weather-AT'))} variant="compact" />
        <ItemCard view={firstView(snapshot('nature-AT'))} variant="compact" />
        <ItemCard view={firstView(snapshot('traffic-AT'))} variant="full" />
        <ItemCard view={firstView(snapshot('space-global'))} variant="full" />
        <ItemCard view={firstView(snapshot('news-global'))} variant="compact" />
      </>,
    );
    expect(screen.getByText('18,5 °C')).toBeInTheDocument();
    expect(screen.getByText('Modellwert, keine Messung')).toBeInTheDocument();
    expect(screen.getByText('M 3,2')).toBeInTheDocument();
    expect(screen.getByText('A1 Westautobahn')).toBeInTheDocument();
    expect(screen.getByText('Originaltext (en)')).toBeInTheDocument();
    expect(screen.getByText('Kp 5,33')).toBeInTheDocument();
    expect(screen.getByRole('img', { name: 'Verlauf' })).toBeInTheDocument();
    expect(screen.getByText('tagesschau.de')).toBeInTheDocument();
  });

  it('every card has the source link and "Auf Karte anzeigen" only with a location (U-81)', () => {
    const { bundle } = renderWithServices(
      <>
        <ItemCard view={firstView(snapshot('nature-AT'))} variant="compact" />
        <ItemCard view={firstView(snapshot('news-global'))} variant="compact" />
      </>,
    );
    expect(screen.getAllByRole('link', { name: /Originalquelle öffnen/ })).toHaveLength(2);
    const showOnMap = screen.getAllByRole('button', { name: 'Auf Karte anzeigen' });
    expect(showOnMap).toHaveLength(1);
    fireEvent.click(showOnMap[0]!);
    expect(bundle.store.getState().map.focus).toMatchObject({
      type: 'item',
      layer: 'nature',
      itemId: 'us7000abcd',
    });
    expect(document.querySelectorAll('[part="card"]')).toHaveLength(2);
  });
});

// Derived from: doc/testcases/U-85.testcases.md (version 2)
describe('U-85 news box: why this topic', () => {
  const N1_TEXT = 'Als „Konflikte“ eingeordnet wegen: Riesen-Rakete, Angriffe';

  function newsView(category: NewsItem['category'], matches: NewsItem['matches']): ItemView {
    const data = snapshot('news-global');
    const base = data.items.find((item): item is NewsItem => item.kind === 'news');
    if (base === undefined) throw new Error('fixture without news item');
    return toItemView({ ...base, category, matches }, { layer: data.layer, source: data.source }, viewDeps());
  }

  const n1 = () =>
    newsView('conflict', [
      { word: 'Riesen-Rakete', in: 'title' },
      { word: 'Angriffe', in: 'description' },
    ]);
  const infoButton = () => screen.getByRole('button', { name: 'Warum dieses Thema?' });
  const tip = (text = N1_TEXT) => screen.getByText(text);

  // TC: U-85.AC07.TC01
  it('[U-85.AC07.TC01] hover shows the matches without a note where they occur', async () => {
    const user = userEvent.setup();
    renderWithServices(<ItemCard view={n1()} variant="compact" />);
    await user.hover(infoButton());
    expect(tip()).toBeVisible();
    expect(document.body.textContent).not.toContain('Anrisstext');
  });

  // TC: U-85.AC07.TC02
  it('[U-85.AC07.TC02] description matches carry no suffix', async () => {
    const user = userEvent.setup();
    renderWithServices(<ItemCard view={newsView('weather', [{ word: 'Schneefall', in: 'description' }])} variant="compact" />);
    await user.hover(infoButton());
    expect(tip('Als „Unwetter“ eingeordnet wegen: Schneefall')).toBeVisible();
  });

  // TC: U-85.AC07.TC03
  it('[U-85.AC07.TC03] the text hides when the pointer leaves', async () => {
    const user = userEvent.setup();
    renderWithServices(<ItemCard view={n1()} variant="compact" />);
    await user.hover(infoButton());
    await user.unhover(infoButton());
    expect(tip()).not.toBeVisible();
  });

  // TC: U-85.AC02.TC01, U-85.AC02.TC02
  it('[U-85.AC02.TC01] [U-85.AC02.TC02] keyboard focus shows the text, leaving hides it', async () => {
    const user = userEvent.setup();
    renderWithServices(<ItemCard view={n1()} variant="compact" />);
    for (let step = 0; step < 10 && document.activeElement !== infoButton(); step++) await user.tab();
    expect(infoButton()).toHaveFocus();
    expect(tip()).toBeVisible();
    await user.tab();
    expect(infoButton()).not.toHaveFocus();
    expect(tip()).not.toBeVisible();
  });

  // TC: U-85.AC03.TC01
  it('[U-85.AC03.TC01] a tap shows the text and opens neither the item nor the source', async () => {
    const user = userEvent.setup();
    const { bundle } = renderWithServices(<ItemCard view={n1()} variant="compact" />);
    const sheetBefore = bundle.store.getState().ui.sheet;
    await user.pointer({ keys: '[TouchA]', target: infoButton() });
    expect(tip()).toBeVisible();
    expect(bundle.store.getState().ui.sheet).toEqual(sheetBefore);
    expect(infoButton().closest('a')).toBeNull();
  });

  // TC: U-85.AC03.TC02
  it('[U-85.AC03.TC02] a second tap hides the text', async () => {
    const user = userEvent.setup();
    renderWithServices(<ItemCard view={n1()} variant="compact" />);
    await user.pointer({ keys: '[TouchA]', target: infoButton() });
    await user.pointer({ keys: '[TouchA]', target: infoButton() });
    expect(tip()).not.toBeVisible();
  });

  // TC: U-85.AC03.TC03
  it('[U-85.AC03.TC03] a tap outside hides the text', async () => {
    const user = userEvent.setup();
    renderWithServices(
      <>
        <ItemCard view={n1()} variant="compact" />
        <p>outside</p>
      </>,
    );
    await user.pointer({ keys: '[TouchA]', target: infoButton() });
    await user.pointer({ keys: '[TouchA]', target: screen.getByText('outside') });
    expect(tip()).not.toBeVisible();
  });

  // TC: U-85.AC04.TC01
  it('[U-85.AC04.TC01] compact and detailed box have the button in the header with the same text', () => {
    renderWithServices(
      <>
        <ItemCard view={n1()} variant="compact" />
        <ItemCard view={n1()} variant="full" />
      </>,
    );
    const cards = document.querySelectorAll<HTMLElement>('[part="card"]');
    expect(cards).toHaveLength(2);
    for (const card of cards) {
      const header = card.querySelector<HTMLElement>('.card-header');
      expect(header).not.toBeNull();
      const button = within(header!).getByRole('button', { name: 'Warum dieses Thema?' });
      expect(button).toHaveAccessibleDescription(N1_TEXT);
    }
  });

  // TC: U-85.AC06.TC01
  it('[U-85.AC06.TC01] a news item from before Q-NE-07 shows its box without the button', () => {
    const data = snapshot('news-global');
    const old: Partial<NewsItem> = { ...data.items.find((item): item is NewsItem => item.kind === 'news')! };
    delete old.matches;
    const view = toItemView(old as NewsItem, { layer: data.layer, source: data.source }, viewDeps());
    renderWithServices(<ItemCard view={view} variant="compact" />);
    expect(screen.getByRole('article')).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: 'Warum dieses Thema?' })).not.toBeInTheDocument();
  });

  // TC: U-85.AC05.TC01
  it('[U-85.AC05.TC01] screen readers get name and description', () => {
    renderWithServices(<ItemCard view={n1()} variant="compact" />);
    expect(infoButton()).toHaveAccessibleName('Warum dieses Thema?');
    expect(infoButton()).toHaveAccessibleDescription(N1_TEXT);
  });
});
