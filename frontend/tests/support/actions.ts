/**
 * The test integration `test-actions` in the browser (doc/testcases/X-0*): its action as the status names it, and a
 * scripted action API that records what it was asked.
 */
import type {
  ActionDescription,
  ActionPreviewAnswer,
  ActionRef,
  ActionResult,
  StatusResponse,
} from '../../src/contract/types';
import type {
  ActionApi,
  ActionRunResult,
  ActionStateResult,
  ActionStatesCall,
} from '../../src/infrastructure/action-api';

export const NOTE: ActionDescription = {
  integration: 'test-actions',
  id: 'note',
  layer: 'warnings',
  kind: 'warning',
  label: { key: 'integration.test-actions.note.label' },
  confirmLabel: { key: 'integration.test-actions.note.confirm' },
};

/** W1: the first warning of the AT fixture. */
export const W1 = 'geosphere:w123c1v1:2026-09-28T10:00:00Z:2026-09-29T06:00:00Z';

export function withActions(status: StatusResponse, actions: ActionDescription[] = [NOTE]): StatusResponse {
  return { ...status, actions };
}

interface Deferred<T> {
  promise: Promise<T>;
  resolve(value: T): void;
  reject(error: unknown): void;
}

export function deferred<T>(): Deferred<T> {
  let resolve!: (value: T) => void;
  let reject!: (error: unknown) => void;
  const promise = new Promise<T>((res, rej) => {
    resolve = res;
    reject = rej;
  });
  return { promise, resolve, reject };
}

/** The default result of the fake: message, link and link text (doc/testcases/X-0*, common initial state). */
export const RESULT: ActionResult = {
  confirmationMessage: { key: 'integration.test-actions.note.done' },
  resultLink: 'https://forum.example/thread/7',
  linkText: { key: 'integration.test-actions.note.open' },
};

/** A result with only the given parts. */
export function result(parts: Partial<ActionResult> = {}): ActionResult {
  return { confirmationMessage: null, resultLink: null, linkText: null, ...parts };
}

export class FakeActionApi implements ActionApi {
  calls: { op: 'state' | 'preview' | 'run'; ref: ActionRef }[] = [];
  state$: () => Promise<ActionStateResult> = () => Promise.resolve({ state: 'available' });
  preview$: () => Promise<ActionPreviewAnswer> = () =>
    Promise.resolve({ title: 'Testtitel', lines: ['Zeile 1', 'Zeile 2'] });
  run$: () => Promise<ActionRunResult> = () => Promise.resolve({ ok: true, result: RESULT });

  /** The requests for the states of several items (X-10), in the order asked. */
  statesCalls: ActionStatesCall[] = [];
  /** By default every asked item is available. */
  states$: (call: ActionStatesCall) => Promise<Record<string, ActionStateResult>> = (call) =>
    Promise.resolve(Object.fromEntries(call.items.map((item) => [item, { state: 'available' as const }])));

  states(call: ActionStatesCall): Promise<Record<string, ActionStateResult>> {
    this.statesCalls.push(call);
    return this.states$(call);
  }

  state(ref: ActionRef): Promise<ActionStateResult> {
    this.calls.push({ op: 'state', ref });
    return this.state$();
  }

  preview(ref: ActionRef): Promise<ActionPreviewAnswer> {
    this.calls.push({ op: 'preview', ref });
    return this.preview$();
  }

  run(ref: ActionRef): Promise<ActionRunResult> {
    this.calls.push({ op: 'run', ref });
    return this.run$();
  }
}

/** Texts of the test integration, as its messages/de.json would add them to the contract messages. */
export const ACTION_TEXTS = {
  'integration.test-actions.note.label': 'Testaktion',
  'integration.test-actions.note.confirm': 'Ausführen',
  'integration.test-actions.note.done': 'Testaktion erledigt',
  'integration.test-actions.note.open': 'Zur Testaktion',
  'integration.test-actions.created': 'Thema erstellt',
  'integration.test-actions.openShort': 'Öffnen',
  'integration.test-actions.toThread': 'Zum Thema im Forum',
  'integration.test-actions.refused': 'Das darfst du nicht.',
};
