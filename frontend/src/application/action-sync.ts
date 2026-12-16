/**
 * Flow of the actions of the integrations (REQUIREMENTS X-02 to X-04): when the detail sheet of an item opens, asks
 * the state of each action that applies to it; loads the preview of an opened dialog; carries out a confirmed one.
 * Without actions in the status nothing is asked (X-01.AC01).
 */
import type { ActionRef, LayerId } from '../contract/types';
import { actionKey, actionsFor, itemOrigin, statusActions } from '../domain/item-actions';
import type { ActionApi, ActionRunResult } from '../infrastructure/action-api';
import type { ActionActions } from '../state/action-actions';
import type { ActionDialog, ActionErrorText, AppState } from '../state/app-state';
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

export function startActionSync(store: AppStore, actions: ActionActions, api: ActionApi): () => void {
  const context = { store, actions, api };
  askStates(context, store.getState(), true);
  return store.subscribe((state, previous) => {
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
