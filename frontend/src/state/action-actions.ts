/**
 * Actions of the integrations: the state per item, and the dialog with preview and carrying out
 * (REQUIREMENTS X-02 to X-04, X-08).
 */
import type { ActionPreviewAnswer, ActionRef, ActionResult } from '../contract/types';
import { actionKey } from '../domain/item-actions';
import type { ActionDialog, ActionErrorText, ActionStatus, ActionsState } from './app-state';
import type { AppStore } from './patch';
import { patch } from './patch';

export interface ActionActions {
  actionStateReceived(key: string, status: ActionStatus): void;
  /** The states of several items at once, by actionKey: the cards of a list (X-10). */
  actionStatesReceived(statuses: Readonly<Record<string, ActionStatus>>): void;
  openActionDialog(ref: ActionRef): void;
  actionPreviewReceived(preview: ActionPreviewAnswer): void;
  /** Starts carrying out, unless the preview is not there yet or it is already under way. */
  confirmAction(): void;
  actionSucceeded(result: ActionResult): void;
  actionFailed(error: ActionErrorText): void;
  closeActionDialog(): void;
}

function changeDialog(store: AppStore, change: (dialog: ActionDialog) => ActionDialog | null): void {
  patch(store, 'actions', (actions) => (actions.dialog === null ? {} : { dialog: change(actions.dialog) }));
}

function newDialog(ref: ActionRef, serial: number): ActionDialog {
  return {
    key: actionKey(ref),
    serial,
    ref,
    phase: 'loading',
    preview: null,
    result: null,
    error: null,
  };
}

function succeeded(actions: ActionsState, result: ActionResult): Partial<ActionsState> {
  if (actions.dialog === null) return {};
  return {
    dialog: { ...actions.dialog, phase: 'done', result, error: null },
    byKey: { ...actions.byKey, [actions.dialog.key]: { state: 'done', result } },
  };
}

export function createActionActions(store: AppStore): ActionActions {
  let opened = 0;
  return {
    actionStateReceived: (key, status) =>
      patch(store, 'actions', (actions): Partial<ActionsState> => ({
        byKey: { ...actions.byKey, [key]: status },
      })),
    actionStatesReceived: (statuses) =>
      patch(store, 'actions', (actions): Partial<ActionsState> => ({
        byKey: { ...actions.byKey, ...statuses },
      })),
    openActionDialog: (ref) => {
      opened += 1;
      patch(store, 'actions', { dialog: newDialog(ref, opened) });
    },
    actionPreviewReceived: (preview) =>
      changeDialog(store, (dialog) =>
        dialog.phase === 'loading' ? { ...dialog, phase: 'ready', preview } : dialog,
      ),
    confirmAction: () =>
      changeDialog(store, (dialog) =>
        dialog.phase === 'ready' && dialog.preview?.runnable !== false
          ? { ...dialog, phase: 'sending', error: null }
          : dialog,
      ),
    actionSucceeded: (result) => patch(store, 'actions', (actions) => succeeded(actions, result)),
    actionFailed: (error) => changeDialog(store, (dialog) => ({ ...dialog, phase: 'ready', error })),
    closeActionDialog: () => patch(store, 'actions', { dialog: null }),
  };
}
