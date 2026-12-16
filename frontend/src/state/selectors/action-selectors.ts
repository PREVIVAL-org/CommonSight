/**
 * Derives the buttons of the actions in the detail sheet of an item and the contents of their dialog
 * (REQUIREMENTS X-02 to X-04).
 */
import type {
  ActionDescription,
  ActionPreviewAnswer,
  ActionRef,
  ActionResult,
  LayerId,
} from '../../contract/types';
import { actionKey, actionsFor, itemOrigin, statusActions } from '../../domain/item-actions';
import type { ActionDialog, ActionStatus, AppState } from '../app-state';
import { memoizeLast } from '../memo';
import type { TextServices } from './item-selectors';

/** The link to the result of an action: its link text, or the address itself (X-03.AC03, AC04). */
export interface ActionLinkView {
  href: string;
  text: string;
}

export interface ItemActionView {
  key: string;
  ref: ActionRef;
  label: string;
  /** done with a result link: a link to it instead of the button */
  link: ActionLinkView | null;
}

export interface ActionDialogView {
  title: string;
  confirmLabel: string;
  preview: ActionPreviewAnswer | null;
  /** false: the preview says there is nothing to carry out, the dialog only closes (X-04.AC11) */
  runnable: boolean;
  canConfirm: boolean;
  sending: boolean;
  done: boolean;
  /** once done: the confirmation message of the result or the default (X-04.AC07, AC08) */
  confirmation: string;
  link: ActionLinkView | null;
  error: string | null;
}

function linkOf({ t }: TextServices, result: ActionResult | null): ActionLinkView | null {
  if (result?.resultLink == null) return null;
  return {
    href: result.resultLink,
    text: result.linkText === null ? result.resultLink : t.msg(result.linkText),
  };
}

export interface ActionSelectors {
  /** The actions that apply to an item, with their reference, whatever their state. */
  itemActionRefs(
    state: AppState,
    layer: LayerId,
    itemId: string,
  ): { description: ActionDescription; ref: ActionRef }[];
  /** The buttons: only actions that are available or done (X-02, X-03). */
  itemActions(state: AppState, layer: LayerId, itemId: string): ItemActionView[];
  actionDialog(state: AppState): ActionDialogView | null;
}

type Statuses = AppState['data']['statuses'];
type Snapshots = AppState['data']['snapshots'];
type Described = ReturnType<ActionSelectors['itemActionRefs']>;

function buttonsOf(
  texts: TextServices,
  described: Described,
  byKey: Record<string, ActionStatus>,
): ItemActionView[] {
  const { t } = texts;
  return described.flatMap(({ description, ref }) => {
    const key = actionKey(ref);
    const status = byKey[key];
    const link = status?.state === 'done' ? linkOf(texts, status.result) : null;
    // done without a result link: neither button nor link (X-03.AC05)
    if (status?.state !== 'available' && link === null) return [];
    return [{ key, ref, label: t.msg(description.label), link }];
  });
}

/** The texts of the dialog that have a default of CommonSight or come from the element or the plugin. */
function dialogTexts(
  { t }: TextServices,
  dialog: ActionDialog,
  description: ActionDescription,
): Pick<ActionDialogView, 'confirmLabel' | 'confirmation' | 'error'> {
  const message = dialog.result?.confirmationMessage ?? null;
  const error = dialog.error;
  return {
    confirmLabel:
      description.confirmLabel === undefined
        ? t.ui('action.dialog.confirm')
        : t.msg(description.confirmLabel),
    confirmation: message === null ? t.ui('action.dialog.done') : t.msg(message),
    error: error === null ? null : 'key' in error ? t.ui(error.key) : t.msg(error.message),
  };
}

function dialogViewOf(
  texts: TextServices,
  dialog: ActionDialog | null,
  statuses: Statuses,
): ActionDialogView | null {
  const { t } = texts;
  const description =
    dialog === null ? undefined : statusActions(statuses).find((action) => action.id === dialog.ref.action);
  if (dialog === null || description === undefined) return null;
  return {
    ...dialogTexts(texts, dialog, description),
    title: t.msg(description.label),
    preview: dialog.preview,
    runnable: dialog.preview?.runnable !== false,
    canConfirm: dialog.phase === 'ready' && dialog.preview !== null && dialog.preview.runnable !== false,
    sending: dialog.phase === 'sending',
    done: dialog.phase === 'done',
    link: linkOf(texts, dialog.result),
  };
}

export function createActionSelectors(texts: TextServices): ActionSelectors {
  const refsOf = memoizeLast((statuses: Statuses, snapshots: Snapshots, layer: LayerId, itemId: string) => {
    const actions = statusActions(statuses);
    if (actions.length === 0) return [];
    const origin = itemOrigin(snapshots, layer, itemId);
    return origin === null ? [] : actionsFor(actions, layer, origin);
  });
  const refs: ActionSelectors['itemActionRefs'] = (state, layer, itemId) =>
    refsOf(state.data.statuses, state.data.snapshots, layer, itemId);
  const buttons = memoizeLast((described: Described, byKey: Record<string, ActionStatus>) =>
    buttonsOf(texts, described, byKey),
  );
  const dialogView = memoizeLast((dialog: ActionDialog | null, statuses: Statuses) =>
    dialogViewOf(texts, dialog, statuses),
  );
  return {
    itemActionRefs: refs,
    itemActions: (state, layer, itemId) => buttons(refs(state, layer, itemId), state.actions.byKey),
    actionDialog: (state) => dialogView(state.actions.dialog, state.data.statuses),
  };
}
