/**
 * Flow of the actions of the integrations (REQUIREMENTS X-02 to X-04): when the detail sheet of an item opens, asks
 * the state of each action that applies to it; loads the preview of an opened dialog; carries out a confirmed one.
 * For the cards of a list view it asks the states of all shown items in one request per action and scope (X-09,
 * X-10).
 * Without actions in the status nothing is asked (X-01.AC01).
 */
import type { ActionRef, LayerId } from '../contract/types';
import { actionKey, actionsFor, itemOrigin, statusActions } from '../domain/item-actions';
import type { ActionApi, ActionRunResult, ActionStateResult } from '../infrastructure/action-api';
import { ACTION_STATES_MAX_ITEMS } from '../infrastructure/action-api';
import type { ActionActions } from '../state/action-actions';
import type { ActionDialog, ActionErrorText, ActionStatus, AppState } from '../state/app-state';
import type { ShownCards } from '../state/selectors/shown-cards';
import type { AppStore } from '../state/store';

function errorText(result: Extract<ActionRunResult, { ok: false }>): ActionErrorText {
  if (result.message !== null) return { message: result.message };
  switch (result.error) {
    case 'gone':
      return { key: 'action.error.gone' };
    case 'refused':
      return { key: 'action.error.refused' };
    default:
      return { key: 'action.error.failed' };
  }
}

function openItem(state: AppState): { layer: LayerId; itemId: string } | null {
  const sheet = state.ui.sheet;
  return sheet?.type === 'item' ? { layer: sheet.layer, itemId: sheet.itemId } : null;
}

interface SyncContext {
  store: AppStore;
  actions: ActionActions;
  api: ActionApi;
  /** the items a list view shows as cards (X-09) */
  shown: (state: AppState) => ShownCards | null;
  /** keys whose states are being asked for the cards, so that no request names one twice */
  asking: Set<string>;
}

function askState({ actions, api }: SyncContext, ref: ActionRef): void {
  const key = actionKey(ref);
  actions.actionStateReceived(key, { state: 'loading' });
  api.state(ref).then(
    (status) => actions.actionStateReceived(key, status),
    () => actions.actionStateReceived(key, { state: 'unavailable' }),
  );
}

/** @param again also actions whose state is known, e.g. when the sheet opens anew */
function askStates(context: SyncContext, state: AppState, again: boolean): void {
  const open = openItem(state);
  const described = statusActions(state.data.statuses);
  if (open === null || described.length === 0) return;
  const origin = itemOrigin(state.data.snapshots, open.layer, open.itemId);
  if (origin === null) return;
  actionsFor(described, open.layer, origin)
    .filter(({ ref }) => again || state.actions.byKey[actionKey(ref)] === undefined)
    .forEach(({ ref }) => askState(context, ref));
}

/** The states of one request for cards: every item gets one, an item the answer leaves out is unavailable. */
function askChunk(context: SyncContext, state: AppState, refs: readonly ActionRef[]): void {
  const { actions, api, asking } = context;
  const first = refs[0];
  if (first === undefined) return;
  const keys = refs.map(actionKey);
  keys.forEach((key) => asking.add(key));
  // A state known from before stays on its card until the new answer (X-10): only unknown ones are "loading".
  const unknown = keys.filter((key) => state.actions.byKey[key] === undefined);
  if (unknown.length > 0) {
    const loading: ActionStatus = { state: 'loading' };
    actions.actionStatesReceived(Object.fromEntries(unknown.map((key) => [key, loading])));
  }
  const received = (answer: Record<string, ActionStateResult>): void => {
    keys.forEach((key) => asking.delete(key));
    const unavailable: ActionStatus = { state: 'unavailable' };
    actions.actionStatesReceived(
      Object.fromEntries(refs.map((ref) => [actionKey(ref), answer[ref.item] ?? unavailable])),
    );
  };
  api
    .states({
      action: first.action,
      layer: first.layer,
      scope: first.scope,
      items: refs.map((ref) => ref.item),
    })
    .then(received, () => received({}));
}

/** The actions to ask for the cards a list shows, grouped by action and scope; none that is being asked already. */
function cardRefs(context: SyncContext, state: AppState, again: boolean): ActionRef[][] {
  const shown = context.shown(state);
  const described = statusActions(state.data.statuses);
  if (shown === null || described.length === 0) return [];
  const wanted = (ref: ActionRef): boolean => {
    const key = actionKey(ref);
    return !context.asking.has(key) && (again || state.actions.byKey[key] === undefined);
  };
  const groups = new Map<string, ActionRef[]>();
  for (const itemId of shown.itemIds) {
    const origin = itemOrigin(state.data.snapshots, shown.layer, itemId);
    const refs = origin === null ? [] : actionsFor(described, shown.layer, origin).map(({ ref }) => ref);
    for (const ref of refs.filter(wanted)) {
      const group = `${ref.action}|${ref.scope}`;
      groups.set(group, [...(groups.get(group) ?? []), ref]);
    }
  }
  return [...groups.values()];
}

/**
 * Asks the states of the actions for the cards a list shows (X-10): one request per action and scope, at most 50
 * items each.
 *
 * @param again also items whose state is known, when the view opens anew
 */
function askCards(context: SyncContext, state: AppState, again: boolean): void {
  for (const refs of cardRefs(context, state, again)) {
    for (let start = 0; start < refs.length; start += ACTION_STATES_MAX_ITEMS) {
      askChunk(context, state, refs.slice(start, start + ACTION_STATES_MAX_ITEMS));
    }
  }
}

/** The list view and its layer: when they change, a list opens anew. */
function listOpened(state: AppState, previous: AppState): boolean {
  return (
    state.selection.view !== previous.selection.view ||
    state.selection.listLayers !== previous.selection.listLayers
  );
}

/** An answer counts only for the dialog it was asked for, not for one opened after it was closed. */
function stillOpen({ store }: SyncContext, dialog: ActionDialog): boolean {
  return store.getState().actions.dialog?.serial === dialog.serial;
}

function loadPreview(context: SyncContext, dialog: ActionDialog): void {
  const { actions, api } = context;
  api.preview(dialog.ref).then(
    (preview) => stillOpen(context, dialog) && actions.actionPreviewReceived(preview),
    () => stillOpen(context, dialog) && actions.actionFailed({ key: 'action.error.failed' }),
  );
}

function carryOut(context: SyncContext, dialog: ActionDialog): void {
  const { actions, api } = context;
  void api.run(dialog.ref).then((result) => {
    // A result created while the dialog was closed still turns the button into a link, so it is not created twice.
    if (!stillOpen(context, dialog)) {
      if (result.ok) actions.actionStateReceived(dialog.key, { state: 'done', result: result.result });
      return;
    }
    if (result.ok) actions.actionSucceeded(result.result);
    else actions.actionFailed(errorText(result));
  });
}

function followDialog(context: SyncContext, state: AppState, previous: AppState): void {
  const dialog = state.actions.dialog;
  if (dialog === null || dialog === previous.actions.dialog) return;
  const before = previous.actions.dialog;
  const entered = (phase: ActionDialog['phase']): boolean =>
    dialog.phase === phase && (before?.phase !== phase || before.serial !== dialog.serial);
  if (entered('loading')) loadPreview(context, dialog);
  if (entered('sending')) carryOut(context, dialog);
}

export function startActionSync(
  store: AppStore,
  actions: ActionActions,
  api: ActionApi,
  shown: (state: AppState) => ShownCards | null = () => null,
): () => void {
  const context: SyncContext = { store, actions, api, shown, asking: new Set() };
  askStates(context, store.getState(), true);
  askCards(context, store.getState(), true);
  return store.subscribe((state, previous) => {
    // The cards of a list (X-09, X-10): all of them when the list opens, afterwards only those not asked yet
    // ("Mehr anzeigen", new data, another place).
    if (state.selection !== previous.selection || state.data !== previous.data) {
      askCards(context, state, listOpened(state, previous));
    }
    // Asked anew whenever the sheet opens an item, so a result created by someone else shows up; data that arrives
    // later (status, snapshot) asks only what is not known yet.
    if (state.ui.sheet !== previous.ui.sheet) {
      // The dialog belongs to the sheet of its item: another sheet or none closes it, not left to pop up later.
      const open = openItem(state);
      const dialog = state.actions.dialog;
      if (
        dialog !== null &&
        (open === null || open.layer !== dialog.ref.layer || open.itemId !== dialog.ref.item)
      ) {
        actions.closeActionDialog();
      }
      askStates(context, state, true);
    } else if (state.data !== previous.data) askStates(context, state, false);
    followDialog(context, state, previous);
  });
}
