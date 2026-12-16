// @vitest-environment jsdom
/**
 * The buttons of the actions in the detail sheet and their dialog (X-02 to X-04, X-08; doc/testcases/X-0*).
 */
import { act, cleanup, fireEvent, screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';
import type { ActionDescription } from '../../src/contract/types';
import { actionKey } from '../../src/domain/item-actions';
import { catalogsFor } from '../../src/i18n/catalogs';
import { createTranslator } from '../../src/i18n/translator';
import type { ActionStatus } from '../../src/state/app-state';
import type { AppStoreBundle } from '../../src/state/store';
import { App } from '../../src/ui/App';
import { PageContext, DEFAULT_PAGE } from '../../src/ui/services';
import { ItemSheet } from '../../src/ui/sheet/ItemSheet';
import { ACTION_TEXTS, NOTE, W1, result, withActions } from '../support/actions';
import { formats } from '../support/deps';
import { snapshot, statusAT } from '../support/fixtures';
import { renderWithServices } from '../support/render';
import { createTestStore, loadInto } from '../support/store';

afterEach(cleanup);

const REF = { action: 'note', layer: 'warnings', scope: 'AT', item: W1 } as const;
const KEY = actionKey(REF);
const catalogs = catalogsFor('de');
const t = createTranslator({
  ...catalogs,
  contractMessages: { ...catalogs.contractMessages, ...ACTION_TEXTS },
  locale: 'de-DE',
  formatNumber: (value) => formats.number(value),
});

function sheet(state: ActionStatus | null, action: ActionDescription = NOTE): AppStoreBundle {
  const bundle = createTestStore('AT');
  loadInto(bundle, withActions(statusAT(), [action]), [snapshot('warnings-AT')]);
  if (state !== null) bundle.actions.actionStateReceived(KEY, state);
  renderWithServices(<ItemSheet layer="warnings" itemId={W1} />, bundle, t);
  return bundle;
}

/** The links of the actions; the sheet's own link to the original source is not one. */
function actionLinks(container: HTMLElement): HTMLAnchorElement[] {
  return [...container.querySelectorAll<HTMLAnchorElement>('.item-actions a')];
}

function openDialog(bundle: AppStoreBundle): void {
  fireEvent.click(screen.getByRole('button', { name: 'Testaktion' }));
  act(() => bundle.actions.actionPreviewReceived({ title: 'Testtitel', lines: ['Zeile 1', 'Zeile 2'] }));
}

describe('action buttons in the detail sheet', () => {
  it('X-02.AC01.TC01 one button with the label of an available action', () => {
    sheet({ state: 'available' });
    expect(screen.getAllByRole('button', { name: 'Testaktion' })).toHaveLength(1);
  });

  it('X-02.AC02.TC01 no button while the state is asked', () => {
    sheet({ state: 'loading' });
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
  });

  it('X-02.AC01.TC02 a visitor the start page does not admit sees no detail sheet at all', () => {
    const bundle = createTestStore('AT');
    loadInto(bundle, withActions(statusAT()), [snapshot('warnings-AT')]);
    bundle.actions.actionStateReceived(KEY, { state: 'available' });
    bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    renderWithServices(
      <PageContext.Provider value={{ ...DEFAULT_PAGE, access: { ...DEFAULT_PAGE.access, admitted: false } }}>
        <App />
      </PageContext.Provider>,
      bundle,
      t,
    );
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
  });

  it('X-03.AC03.TC01 a done action links to its result with its link text in a new tab', () => {
    sheet({
      state: 'done',
      result: result({
        resultLink: 'https://forum.example/thread/1',
        linkText: { key: 'integration.test-actions.toThread' },
      }),
    });
    const link = screen.getByRole('link', { name: 'Zum Thema im Forum' });
    expect(link).toHaveAttribute('href', 'https://forum.example/thread/1');
    expect(link).toHaveAttribute('target', '_blank');
    expect(link.getAttribute('rel')).toContain('noopener');
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
  });

  it('X-03.AC04.TC01 without link text the link reads its address', () => {
    sheet({ state: 'done', result: result({ resultLink: 'https://forum.example/thread/1' }) });
    expect(screen.getByRole('link', { name: 'https://forum.example/thread/1' })).toHaveAttribute(
      'href',
      'https://forum.example/thread/1',
    );
  });

  it('X-03.AC05.TC01 done without result link shows neither button nor link', () => {
    sheet({ state: 'done', result: result() });
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
    expect(actionLinks(document.body)).toEqual([]);
  });

  it('X-03.AC02.TC01 no button for an unavailable action', () => {
    sheet({ state: 'unavailable' });
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
    expect(screen.queryByRole('link', { name: 'Zur Testaktion' })).toBeNull();
  });
});

describe('action dialog', () => {
  it('X-04.AC10.TC01 shows preview, cancel and confirm, and no comment field', () => {
    const bundle = sheet({ state: 'available' });
    openDialog(bundle);
    const dialog = screen.getByRole('dialog', { name: 'Testaktion' });
    expect(within(dialog).getByText('Testtitel')).toBeInTheDocument();
    expect(within(dialog).getByText('Zeile 1')).toBeInTheDocument();
    expect(within(dialog).getByText('Zeile 2')).toBeInTheDocument();
    expect(within(dialog).queryByRole('textbox')).toBeNull();
    expect(within(dialog).getByRole('button', { name: 'Abbrechen' })).toBeInTheDocument();
    expect(within(dialog).getByRole('button', { name: 'Ausführen' })).toBeEnabled();
  });

  it('X-04.AC11.TC01 with nothing to carry out the dialog only closes', () => {
    const bundle = sheet({ state: 'available' });
    fireEvent.click(screen.getByRole('button', { name: 'Testaktion' }));
    act(() =>
      bundle.actions.actionPreviewReceived({
        title: 'Kein Plugin verfügbar',
        lines: ['Für diese Meldung ist noch kein Plugin eingerichtet, das eine Aktion ausführt.'],
        runnable: false,
      }),
    );
    const dialog = screen.getByRole('dialog', { name: 'Testaktion' });
    expect(within(dialog).getByText('Kein Plugin verfügbar')).toBeInTheDocument();
    expect(
      within(dialog).getByText(
        'Für diese Meldung ist noch kein Plugin eingerichtet, das eine Aktion ausführt.',
      ),
    ).toBeInTheDocument();
    expect(within(dialog).queryByRole('button', { name: 'Ausführen' })).toBeNull();
    expect(within(dialog).queryByRole('button', { name: 'Abbrechen' })).toBeNull();
    fireEvent.click(within(dialog).getByRole('button', { name: 'Schließen' }));
    expect(bundle.store.getState().actions.dialog).toBeNull();
  });

  it('X-04.AC06.TC01 without confirm label the confirm button reads "Absenden"', () => {
    const bundle = sheet({ state: 'available' }, { ...NOTE, confirmLabel: undefined });
    openDialog(bundle);
    expect(screen.getByRole('button', { name: 'Absenden' })).toBeEnabled();
  });

  it('X-04.AC07.TC01 after success shows the message and link of the result, and the sheet the link', () => {
    const bundle = sheet({ state: 'available' });
    openDialog(bundle);
    const dialog = screen.getByRole('dialog', { name: 'Testaktion' });
    fireEvent.click(within(dialog).getByRole('button', { name: 'Ausführen' }));
    expect(bundle.store.getState().actions.dialog).toMatchObject({ phase: 'sending' });
    act(() =>
      bundle.actions.actionSucceeded(
        result({
          confirmationMessage: { key: 'integration.test-actions.created' },
          resultLink: 'https://forum.example/thread/7',
          linkText: { key: 'integration.test-actions.openShort' },
        }),
      ),
    );
    expect(within(dialog).getByText('Thema erstellt')).toBeInTheDocument();
    const link = within(dialog).getByRole('link', { name: 'Öffnen' });
    expect(link).toHaveAttribute('href', 'https://forum.example/thread/7');
    expect(link).toHaveAttribute('target', '_blank');
    act(() => bundle.actions.closeActionDialog());
    expect(screen.getByRole('link', { name: 'Öffnen' })).toHaveAttribute(
      'href',
      'https://forum.example/thread/7',
    );
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
  });

  it('X-04.AC08.TC01 a result without message and link shows the default message and no link', () => {
    const bundle = sheet({ state: 'available' });
    openDialog(bundle);
    fireEvent.click(screen.getByRole('button', { name: 'Ausführen' }));
    act(() => bundle.actions.actionSucceeded(result()));
    const dialog = screen.getByRole('dialog', { name: 'Testaktion' });
    expect(within(dialog).getByText('Die Aktion wurde durchgeführt.')).toBeInTheDocument();
    expect(within(dialog).queryByRole('link')).toBeNull();
    act(() => bundle.actions.closeActionDialog());
    expect(screen.queryByRole('button', { name: 'Testaktion' })).toBeNull();
    expect(actionLinks(document.body)).toEqual([]);
  });

  it('X-04.AC09.TC01 a result link without link text shows its address', () => {
    const bundle = sheet({ state: 'available' });
    openDialog(bundle);
    fireEvent.click(screen.getByRole('button', { name: 'Ausführen' }));
    act(() =>
      bundle.actions.actionSucceeded(
        result({
          confirmationMessage: { key: 'integration.test-actions.created' },
          resultLink: 'https://forum.example/thread/7',
        }),
      ),
    );
    const dialog = screen.getByRole('dialog', { name: 'Testaktion' });
    expect(within(dialog).getByText('Thema erstellt')).toBeInTheDocument();
    expect(within(dialog).getByRole('link', { name: 'https://forum.example/thread/7' })).toBeInTheDocument();
  });

  it('X-04.AC04.TC01 cancel closes the dialog without carrying out', () => {
    const bundle = sheet({ state: 'available' });
    openDialog(bundle);
    fireEvent.click(screen.getByRole('button', { name: 'Abbrechen' }));
    expect(screen.queryByRole('dialog', { name: 'Testaktion' })).toBeNull();
    expect(bundle.store.getState().actions.dialog).toBeNull();
    expect(screen.getByRole('button', { name: 'Testaktion' })).toBeInTheDocument();
  });

  it.each([
    ['X-05.AC05.TC01', { key: 'action.error.gone' } as const, 'Diese Meldung ist nicht mehr aktuell.'],
    [
      'X-08.AC01.TC01',
      { key: 'action.error.failed' } as const,
      'Aktion fehlgeschlagen. Bitte später erneut versuchen.',
    ],
    [
      'refused by the integration',
      { message: { key: 'integration.test-actions.refused' } } as const,
      'Das darfst du nicht.',
    ],
  ])('%s: the dialog stays open with the message', (_id, error, text) => {
    const bundle = sheet({ state: 'available' });
    openDialog(bundle);
    fireEvent.click(screen.getByRole('button', { name: 'Ausführen' }));
    act(() => bundle.actions.actionFailed(error));
    const dialog = screen.getByRole('dialog', { name: 'Testaktion' });
    expect(within(dialog).getByText(text)).toBeInTheDocument();
    expect(within(dialog).getByRole('button', { name: 'Ausführen' })).toBeEnabled();
  });
});
