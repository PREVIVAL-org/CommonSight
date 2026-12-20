// @vitest-environment jsdom
/**
 * The buttons of the actions on the cards of a list view and their dialog (X-09; doc/testcases/X-09.testcases.md).
 * The states are set as the action flow would after its request (tests/application/card-actions-sync.test.ts).
 */
import { act, cleanup, fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import { actionKey } from '../../src/domain/item-actions';
import { catalogsFor } from '../../src/i18n/catalogs';
import { createTranslator } from '../../src/i18n/translator';
import type { ActionStatus } from '../../src/state/app-state';
import type { AppStoreBundle } from '../../src/state/store';
import { ListView } from '../../src/ui/lists/ListView';
import { ACTION_TEXTS, W1, result, withActions } from '../support/actions';
import { formats } from '../support/deps';
import { snapshot, statusAT } from '../support/fixtures';
import { renderWithServices } from '../support/render';
import { createTestStore, loadInto } from '../support/store';

afterEach(cleanup);

const W2 = 'geosphere:w124c1v1:2026-09-28T12:00:00Z:2026-09-28T20:00:00Z';
const W3 = 'geosphere:w125c1v1:2026-09-28T08:00:00Z:2026-09-28T22:00:00Z';
const catalogs = catalogsFor('de');
const t = createTranslator({
  ...catalogs,
  contractMessages: { ...catalogs.contractMessages, ...ACTION_TEXTS },
  locale: 'de-DE',
  formatNumber: (value) => formats.number(value),
});

function key(item: string): string {
  return actionKey({ action: 'note', layer: 'warnings', scope: 'AT', item });
}

/** The view "Warnungen" of AT with W1 to W3 and the given states of the test action. */
function list(states: Record<string, ActionStatus>): AppStoreBundle {
  const bundle = createTestStore('AT');
  loadInto(bundle, withActions(statusAT()), [snapshot('warnings-AT')]);
  bundle.actions.setView('events');
  bundle.actions.actionStatesReceived(
    Object.fromEntries(Object.entries(states).map(([item, status]) => [key(item), status])),
  );
  renderWithServices(<ListView view="events" />, bundle, t);
  return bundle;
}

function card(title: string): HTMLElement {
  const found = screen.getAllByRole('article').find((article) => within(article).queryByText(title) !== null);
  if (found === undefined) throw new Error(`no card "${title}"`);
  return found;
}

function openDialog(bundle: AppStoreBundle): void {
  fireEvent.click(within(card('Gewitterwarnung · Orange')).getByRole('button', { name: 'Testaktion' }));
  act(() => bundle.actions.actionPreviewReceived({ title: 'Vorschau W1', lines: ['Zeile 1'] }));
}

describe('action buttons on the cards of a list', () => {
  it('X-09.AC01.TC01 the card of an available action shows one button after the link to the source', () => {
    list({ [W1]: { state: 'available' } });
    const w1 = card('Gewitterwarnung · Orange');
    const buttons = within(w1).getAllByRole('button', { name: 'Testaktion' });
    expect(buttons).toHaveLength(1);
    const source = within(w1).getByRole('link', { name: /Originalquelle öffnen/ });
    expect(source.compareDocumentPosition(buttons[0]!) & Node.DOCUMENT_POSITION_FOLLOWING).not.toBe(0);
    expect(screen.getAllByRole('button', { name: 'Testaktion' })).toHaveLength(1);
  });

  it('X-09.AC01.TC02 every card with an available action shows its button', () => {
    list({ [W1]: { state: 'available' }, [W2]: { state: 'available' }, [W3]: { state: 'available' } });
    for (const article of screen.getAllByRole('article')) {
      expect(within(article).getAllByRole('button', { name: 'Testaktion' })).toHaveLength(1);
    }
    expect(screen.getAllByRole('article')).toHaveLength(3);
  });

  it('X-09.AC02.TC01 no button while the states are asked, the button after the answer', () => {
    const bundle = list({
      [W1]: { state: 'loading' },
      [W2]: { state: 'loading' },
      [W3]: { state: 'loading' },
    });
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
    act(() => bundle.actions.actionStatesReceived({ [key(W1)]: { state: 'available' } }));
    expect(
      within(card('Gewitterwarnung · Orange')).getByRole('button', { name: 'Testaktion' }),
    ).toBeInTheDocument();
  });

  it('X-09.AC03.TC01 a done action shows the link of its result instead of the button', () => {
    list({
      [W1]: {
        state: 'done',
        result: result({
          resultLink: 'https://forum.example/thread/1',
          linkText: { key: 'integration.test-actions.toThread' },
        }),
      },
    });
    const link = within(card('Gewitterwarnung · Orange')).getByRole('link', { name: /Zum Thema im Forum/ });
    expect(link).toHaveAttribute('href', 'https://forum.example/thread/1');
    expect(link).toHaveAttribute('target', '_blank');
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
  });

  it('X-09.AC03.TC02 a done action without result link shows neither button nor link', () => {
    list({ [W1]: { state: 'done', result: result() } });
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
    expect(document.body.querySelector('.item-actions')).toBeNull();
  });

  it('X-09.AC04.TC01 an unavailable action shows nothing on its card', () => {
    list({ [W1]: { state: 'unavailable' }, [W2]: { state: 'available' } });
    expect(within(card('Gewitterwarnung · Orange')).queryByRole('button', { name: 'Testaktion' })).toBeNull();
    expect(
      within(card('Windwarnung · Gelb')).getByRole('button', { name: 'Testaktion' }),
    ).toBeInTheDocument();
    expect(card('Gewitterwarnung · Orange').querySelector('.item-actions')).toBeNull();
  });

  it('X-09.AC05.TC01 the button on a card opens the dialog for its item', () => {
    const bundle = list({ [W1]: { state: 'available' } });
    openDialog(bundle);
    const dialog = screen.getByRole('dialog');
    expect(within(dialog).getByText('Vorschau W1')).toBeInTheDocument();
    expect(within(dialog).getByRole('button', { name: 'Abbrechen' })).toBeInTheDocument();
    expect(within(dialog).getByRole('button', { name: 'Ausführen' })).toBeInTheDocument();
    expect(bundle.store.getState().actions.dialog?.ref).toEqual({
      action: 'note',
      layer: 'warnings',
      scope: 'AT',
      item: W1,
    });
    expect(screen.getAllByRole('dialog')).toHaveLength(1);
  });

  it('X-09.AC05.TC02 after carrying out the card shows the link of the result', () => {
    const bundle = list({ [W1]: { state: 'available' }, [W2]: { state: 'available' } });
    openDialog(bundle);
    fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Ausführen' }));
    act(() =>
      bundle.actions.actionSucceeded(
        result({
          resultLink: 'https://forum.example/thread/7',
          linkText: { key: 'integration.test-actions.openShort' },
        }),
      ),
    );
    act(() => bundle.actions.closeActionDialog());
    const w1 = card('Gewitterwarnung · Orange');
    expect(within(w1).getByRole('link', { name: /^Öffnen/ })).toHaveAttribute(
      'href',
      'https://forum.example/thread/7',
    );
    expect(within(w1).queryByRole('button', { name: 'Testaktion' })).toBeNull();
    expect(
      within(card('Windwarnung · Gelb')).getByRole('button', { name: 'Testaktion' }),
    ).toBeInTheDocument();
  });

  it('X-09.AC05.TC03 "Abbrechen" carries out nothing and keeps the button', () => {
    const bundle = list({ [W1]: { state: 'available' } });
    openDialog(bundle);
    fireEvent.click(within(screen.getByRole('dialog')).getByRole('button', { name: 'Abbrechen' }));
    expect(bundle.store.getState().actions.dialog).toBeNull();
    expect(bundle.store.getState().actions.byKey[key(W1)]).toEqual({ state: 'available' });
    expect(
      within(card('Gewitterwarnung · Orange')).getByRole('button', { name: 'Testaktion' }),
    ).toBeInTheDocument();
  });

  it('X-09.AC07.TC01 without an integration no card has a button', () => {
    const bundle = createTestStore('AT');
    loadInto(bundle, statusAT(), [snapshot('warnings-AT')]);
    bundle.actions.setView('events');
    bundle.actions.actionStatesReceived({ [key(W1)]: { state: 'available' } });
    renderWithServices(<ListView view="events" />, bundle, t);
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
    expect(document.body.querySelector('.item-actions')).toBeNull();
  });
});
