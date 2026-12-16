/**
 * When the detail sheet of an item opens, asks the state of the actions that apply to it; loads the preview of an
 * opened dialog and carries out a confirmed one (X-01 to X-04, doc/testcases/X-0*).
 */
import { afterEach, describe, expect, it } from 'vitest';
import { startActionSync } from '../../src/application/action-sync';
import { actionKey } from '../../src/domain/item-actions';
import type { AppStoreBundle } from '../../src/state/store';
import { FakeActionApi, NOTE, RESULT, W1, deferred, result, withActions } from '../support/actions';
import { settle } from '../support/doubles';
import { snapshot, snapshotFor, statusAT } from '../support/fixtures';
import { createTestStore, loadInto } from '../support/store';
import type { ActionRunResult, ActionStateResult } from '../../src/infrastructure/action-api';

const REF = { action: 'note', layer: 'warnings', scope: 'AT', item: W1 } as const;
const KEY = actionKey(REF);
let stop: (() => void) | null = null;

afterEach(() => {
  stop?.();
  stop = null;
});

function setUp(status = withActions(statusAT())): { bundle: AppStoreBundle; api: FakeActionApi } {
  const bundle = createTestStore('AT');
  loadInto(bundle, status, [snapshot('warnings-AT'), snapshotFor('water-DE', 'AT')]);
  const api = new FakeActionApi();
  stop = startActionSync(bundle.store, bundle.actions, api);
  return { bundle, api };
}

describe('startActionSync: state', () => {
  it('X-01.AC01.TC01 asks nothing without an integration', async () => {
    const { bundle, api } = setUp(statusAT());
    bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    expect(api.calls).toEqual([]);
  });

  it('X-01.AC01.TC02 asks nothing with an empty list of actions', async () => {
    const { bundle, api } = setUp(withActions(statusAT(), []));
    bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    expect(api.calls).toEqual([]);
  });

  it('X-01.AC02.TC01 asks nothing for an item of another layer', async () => {
    const { bundle, api } = setUp();
    const gauge = snapshotFor('water-DE', 'AT').items[0]!;
    bundle.actions.openSheet({ type: 'item', layer: 'water', itemId: gauge.id });
    await settle();
    expect(api.calls).toEqual([]);
  });

  it('X-01.AC02.TC02 asks nothing for an item of another kind in the layer', async () => {
    const { bundle, api } = setUp(withActions(statusAT(), [{ ...NOTE, kind: 'index' }]));
    bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    expect(api.calls).toEqual([]);
  });

  it('X-02.AC01.TC01 asks the state once with layer, scope and item, and keeps it', async () => {
    const { bundle, api } = setUp();
    bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    expect(api.calls).toEqual([{ op: 'state', ref: REF }]);
    expect(bundle.store.getState().actions.byKey[KEY]).toEqual({ state: 'available' });
    bundle.actions.closeSheet();
    bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    expect(api.calls).toHaveLength(2);
  });

  it('X-02.AC02.TC01 the state is loading while the answer is out', async () => {
    const { bundle, api } = setUp();
    const answer = deferred<ActionStateResult>();
    api.state$ = () => answer.promise;
    bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    expect(bundle.store.getState().actions.byKey[KEY]).toEqual({ state: 'loading' });
    answer.resolve({ state: 'available' });
    await settle();
    expect(bundle.store.getState().actions.byKey[KEY]).toEqual({ state: 'available' });
  });

  it('X-03.AC02.TC02 an error of the endpoint is unavailable', async () => {
    const { bundle, api } = setUp();
    api.state$ = () => Promise.reject(new Error('HTTP 500'));
    bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    expect(bundle.store.getState().actions.byKey[KEY]).toEqual({ state: 'unavailable' });
  });
});

describe('startActionSync: dialog', () => {
  async function openDialog(): Promise<{ bundle: AppStoreBundle; api: FakeActionApi }> {
    const context = setUp();
    context.bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    context.bundle.actions.openActionDialog(REF);
    await settle();
    return context;
  }

  it('X-04.AC01.TC01 loads the preview', async () => {
    const { bundle, api } = await openDialog();
    expect(api.calls.at(-1)).toEqual({ op: 'preview', ref: REF });
    expect(bundle.store.getState().actions.dialog).toMatchObject({
      phase: 'ready',
      preview: { title: 'Testtitel', lines: ['Zeile 1', 'Zeile 2'] },
    });
  });

  it('X-04.AC07.TC01 carries out and keeps the result', async () => {
    const { bundle, api } = await openDialog();
    bundle.actions.confirmAction();
    await settle();
    expect(api.calls.at(-1)).toEqual({ op: 'run', ref: REF });
    expect(bundle.store.getState().actions.dialog).toMatchObject({ phase: 'done', result: RESULT });
    expect(bundle.store.getState().actions.byKey[KEY]).toEqual({ state: 'done', result: RESULT });
  });

  it('X-04.AC04.TC01 cancel sends nothing and keeps the state', async () => {
    const { bundle, api } = await openDialog();
    bundle.actions.closeActionDialog();
    await settle();
    expect(api.calls.filter((call) => call.op === 'run')).toEqual([]);
    expect(bundle.store.getState().actions.dialog).toBeNull();
    expect(bundle.store.getState().actions.byKey[KEY]).toEqual({ state: 'available' });
  });

  it.each([
    ['X-05.AC05.TC01 gone', { ok: false, error: 'gone', message: null }, { key: 'action.error.gone' }],
    ['X-08.AC01.TC01 failed', { ok: false, error: 'failed', message: null }, { key: 'action.error.failed' }],
    [
      'refused with a message of the integration',
      { ok: false, error: 'refused', message: { key: 'integration.test-actions.refused' } },
      { message: { key: 'integration.test-actions.refused' } },
    ],
  ] as const)('%s: the dialog stays open with the message', async (_name, result, error) => {
    const { bundle, api } = await openDialog();
    api.run$ = () => Promise.resolve(result);
    bundle.actions.confirmAction();
    await settle();
    expect(bundle.store.getState().actions.dialog).toMatchObject({ phase: 'ready', error });
    expect(bundle.store.getState().actions.byKey[KEY]).toEqual({ state: 'available' });
  });

  it('a result that arrives after the dialog was closed still turns the button into a link', async () => {
    const { bundle, api } = await openDialog();
    const run = deferred<ActionRunResult>();
    api.run$ = () => run.promise;
    bundle.actions.confirmAction();
    await settle();
    bundle.actions.closeActionDialog();
    run.resolve({ ok: true, result: result({ resultLink: 'https://forum.example/thread/8' }) });
    await settle();
    expect(bundle.store.getState().actions.dialog).toBeNull();
    expect(bundle.store.getState().actions.byKey[KEY]).toEqual({
      state: 'done',
      result: result({ resultLink: 'https://forum.example/thread/8' }),
    });
  });

  it('a late failure of an earlier dialog does not reach the dialog opened again for the same action', async () => {
    const { bundle, api } = await openDialog();
    const run = deferred<ActionRunResult>();
    api.run$ = () => run.promise;
    bundle.actions.confirmAction();
    await settle();
    bundle.actions.closeActionDialog();
    bundle.actions.openActionDialog(REF);
    await settle();
    run.resolve({ ok: false, error: 'failed', message: null });
    await settle();
    expect(bundle.store.getState().actions.dialog).toMatchObject({
      phase: 'ready',
      error: null,
      preview: { title: 'Testtitel' },
    });
  });

  it('opening another sheet closes the dialog', async () => {
    const { bundle } = await openDialog();
    bundle.actions.openSheet({ type: 'layer', layer: 'warnings' });
    await settle();
    expect(bundle.store.getState().actions.dialog).toBeNull();
  });

  it('X-04.AC11 does not carry out an action with nothing to carry out', async () => {
    const context = setUp();
    context.api.preview$ = () =>
      Promise.resolve({ title: 'Kein Plugin verfügbar', lines: [], runnable: false });
    context.bundle.actions.openSheet({ type: 'item', layer: 'warnings', itemId: W1 });
    await settle();
    context.bundle.actions.openActionDialog(REF);
    await settle();
    context.bundle.actions.confirmAction();
    await settle();
    expect(context.api.calls.filter((call) => call.op === 'run')).toEqual([]);
    expect(context.bundle.store.getState().actions.dialog).toMatchObject({ phase: 'ready' });
  });
});
