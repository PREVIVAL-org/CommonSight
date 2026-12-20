/**
 * The states of the actions for the cards of a list view: one request per action and scope for the shown items
 * (X-09, X-10; doc/testcases/X-09.testcases.md).
 */
import { afterEach, describe, expect, it } from 'vitest';
import { startActionSync } from '../../src/application/action-sync';
import type { Snapshot, StatusResponse } from '../../src/contract/types';
import type { CountryChoice } from '../../src/domain/country-choice';
import { ALL_COUNTRIES } from '../../src/domain/country-choice';
import { actionKey } from '../../src/domain/item-actions';
import { createSelectors } from '../../src/state/selectors';
import { shownCards } from '../../src/state/selectors/shown-cards';
import type { AppStoreBundle } from '../../src/state/store';
import { FakeActionApi, NOTE, W1, withActions } from '../support/actions';
import { formats, t } from '../support/deps';
import { settle } from '../support/doubles';
import { snapshot, statusAT, statusFor } from '../support/fixtures';
import { createTestStore, loadInto } from '../support/store';

let stop: (() => void) | null = null;

afterEach(() => {
  stop?.();
  stop = null;
});

/** A snapshot of warnings of a country: copies of W1 with the given ids. */
function warnings(ids: readonly string[], scope: 'AT' | 'DE' = 'AT', change: object = {}): Snapshot {
  const base = snapshot('warnings-AT');
  const first = base.items[0]!;
  return { ...base, scope, items: ids.map((id) => ({ ...first, id, ...change })) } as Snapshot;
}

function ids(count: number, from = 1): string[] {
  return Array.from({ length: count }, (_, index) => `geosphere-warnings:aw-${1000 + from + index}`);
}

interface Setup {
  bundle: AppStoreBundle;
  api: FakeActionApi;
}

function setUp(
  snapshots: Snapshot[],
  status: StatusResponse[] = [withActions(statusAT())],
  country: CountryChoice = 'AT',
): Setup {
  const bundle = createTestStore(country);
  status.forEach((one) => loadInto(bundle, one, []));
  loadInto(bundle, null, snapshots);
  const api = new FakeActionApi();
  const selectors = createSelectors({ t, format: formats }, new Intl.Collator('de'));
  stop = startActionSync(bundle.store, bundle.actions, api, (state) => shownCards(state, selectors.list));
  return { bundle, api };
}

async function open(setup: Setup, view: 'events' | 'itsecurity' | 'measurements' = 'events'): Promise<void> {
  setup.bundle.actions.setView(view);
  await settle();
}

function key(item: string, scope: 'AT' | 'DE' = 'AT'): string {
  return actionKey({ action: 'note', layer: 'warnings', scope, item });
}

describe('states of the actions for the cards of a list', () => {
  it('X-10.AC01.TC01 one request with action, layer, scope and the shown items', async () => {
    const [w1, w2, w3] = ids(3);
    const setup = setUp([warnings([w1!, w2!, w3!])]);
    await open(setup);
    expect(setup.api.statesCalls).toHaveLength(1);
    const call = setup.api.statesCalls[0]!;
    expect({ action: call.action, layer: call.layer, scope: call.scope }).toEqual({
      action: 'note',
      layer: 'warnings',
      scope: 'AT',
    });
    expect([...call.items].sort()).toEqual([w1, w2, w3]);
    expect(setup.api.calls).toEqual([]);
    expect(setup.bundle.store.getState().actions.byKey[key(w1!)]).toEqual({ state: 'available' });
  });

  it('X-10.AC02.TC01 sixty items are asked in two requests of 50 and 10', async () => {
    const all = ids(60);
    const setup = setUp([warnings(all)]);
    await open(setup);
    expect(setup.api.statesCalls.map((call) => call.items.length)).toEqual([50, 10]);
    expect(setup.api.statesCalls.flatMap((call) => [...call.items]).sort()).toEqual([...all].sort());
  });

  it('X-10.AC02.TC02 fifty items are asked in one request', async () => {
    const setup = setUp([warnings(ids(50))]);
    await open(setup);
    expect(setup.api.statesCalls.map((call) => call.items.length)).toEqual([50]);
  });

  it('X-10.AC03.TC01 with all countries one request per scope', async () => {
    const setup = setUp(
      [warnings([W1]), warnings(['dwd:d-2001'], 'DE', { regionIds: ['DE-BY'] })],
      [withActions(statusAT()), withActions(statusFor('DE'))],
      ALL_COUNTRIES,
    );
    await open(setup);
    const byScope = Object.fromEntries(setup.api.statesCalls.map((call) => [call.scope, [...call.items]]));
    expect(byScope).toEqual({ AT: [W1], DE: ['dwd:d-2001'] });
  });

  it('X-10.AC08.TC01 "Mehr anzeigen" asks only the added items', async () => {
    const setup = setUp([warnings(ids(120))]);
    await open(setup);
    const first = setup.api.statesCalls.flatMap((call) => [...call.items]);
    expect(first).toHaveLength(60);
    setup.api.statesCalls = [];
    setup.bundle.actions.showMore();
    await settle();
    const added = setup.api.statesCalls.flatMap((call) => [...call.items]);
    expect(setup.api.statesCalls.map((call) => call.items.length)).toEqual([50, 10]);
    expect(added.filter((item) => first.includes(item))).toEqual([]);
    expect([...first, ...added].sort()).toEqual(ids(120).sort());
  });

  it('X-10.AC08.TC02 a view opened again asks anew and keeps the known state meanwhile', async () => {
    const setup = setUp([warnings([W1])]);
    await open(setup);
    setup.bundle.actions.setView('overview');
    await settle();
    const done = {
      state: 'done' as const,
      result: {
        confirmationMessage: null,
        resultLink: 'https://forum.example/thread/1',
        linkText: { key: 'integration.test-actions.toThread' },
      },
    };
    setup.api.states$ = () => Promise.resolve({ [W1]: done });
    setup.api.statesCalls = [];
    setup.bundle.actions.setView('events');
    expect(setup.api.statesCalls.map((call) => [...call.items])).toEqual([[W1]]);
    expect(setup.bundle.store.getState().actions.byKey[key(W1)]).toEqual({ state: 'available' });
    await settle();
    expect(setup.bundle.store.getState().actions.byKey[key(W1)]).toEqual(done);
  });

  it('X-10.AC08.TC03 new data asks only the item that arrived', async () => {
    const [w1, w2] = ids(2);
    const setup = setUp([warnings([w1!])]);
    await open(setup);
    setup.api.statesCalls = [];
    loadInto(setup.bundle, null, [warnings([w1!, w2!])]);
    await settle();
    expect(setup.api.statesCalls.map((call) => [...call.items])).toEqual([[w2]]);
  });

  it('X-09.AC02.TC01 an item is "loading" until the answer', async () => {
    const setup = setUp([warnings([W1])]);
    setup.bundle.actions.setView('events');
    expect(setup.bundle.store.getState().actions.byKey[key(W1)]).toEqual({ state: 'loading' });
    await settle();
    expect(setup.bundle.store.getState().actions.byKey[key(W1)]).toEqual({ state: 'available' });
  });

  it('X-09.AC04.TC02 a failed request leaves every asked item unavailable', async () => {
    const [w1, w2] = ids(2);
    const setup = setUp([warnings([w1!, w2!])]);
    setup.api.states$ = () => Promise.reject(new Error('HTTP 500'));
    await open(setup);
    const byKey = setup.bundle.store.getState().actions.byKey;
    expect([byKey[key(w1!)], byKey[key(w2!)]]).toEqual([{ state: 'unavailable' }, { state: 'unavailable' }]);
  });

  it('X-10.AC04.TC01 an item the answer leaves out is unavailable', async () => {
    const [w1, w2] = ids(2);
    const setup = setUp([warnings([w1!, w2!])]);
    setup.api.states$ = () => Promise.resolve({ [w1!]: { state: 'available' } });
    await open(setup);
    const byKey = setup.bundle.store.getState().actions.byKey;
    expect([byKey[key(w1!)], byKey[key(w2!)]]).toEqual([{ state: 'available' }, { state: 'unavailable' }]);
  });

  it('X-09.AC06.TC01 asks nothing for another layer of the view', async () => {
    const setup = setUp([warnings([W1]), snapshot('nature-AT')]);
    setup.bundle.actions.setListLayer('events', 'nature');
    await open(setup);
    expect(setup.api.statesCalls).toEqual([]);
    expect(setup.api.calls).toEqual([]);
  });

  it('X-09.AC06.TC02 asks nothing in the view "IT-Security"', async () => {
    const setup = setUp([warnings([W1])]);
    await open(setup, 'itsecurity');
    expect(setup.api.statesCalls).toEqual([]);
    expect(setup.api.calls).toEqual([]);
  });

  it('X-09.AC07.TC01 asks nothing without an integration', async () => {
    const setup = setUp([warnings([W1])], [statusAT()]);
    await open(setup);
    expect(setup.api.statesCalls).toEqual([]);
    expect(setup.api.calls).toEqual([]);
  });

  it('X-09.AC08.TC01 a warning of the border area is asked with the scope of its snapshot', async () => {
    const d1 = 'dwd:d-2001';
    const near = { regionIds: ['DE-BY'], near: { countries: ['AT'], regionIds: [] } };
    const setup = setUp([warnings([W1]), warnings([d1], 'DE', near)]);
    await open(setup);
    const byScope = Object.fromEntries(setup.api.statesCalls.map((call) => [call.scope, [...call.items]]));
    expect(byScope).toEqual({ AT: [W1], DE: [d1] });
    expect(setup.bundle.store.getState().actions.byKey[key(d1, 'DE')]).toEqual({ state: 'available' });
  });

  it('X-09.AC09.TC01 a list shown as table asks nothing', async () => {
    const forWeather = withActions(statusAT(), [{ ...NOTE, layer: 'weather', kind: 'modelValue' }]);
    const table = setUp([snapshot('weather-AT')], [forWeather]);
    table.bundle.actions.setListLayer('measurements', 'weather');
    table.bundle.actions.setTableMode(true);
    await open(table, 'measurements');
    expect(table.api.statesCalls).toEqual([]);
    stop?.();
    // The same list as cards is asked: the table is what keeps the request away.
    const cards = setUp([snapshot('weather-AT')], [forWeather]);
    cards.bundle.actions.setListLayer('measurements', 'weather');
    await open(cards, 'measurements');
    expect(cards.api.statesCalls).toHaveLength(1);
  });
});
