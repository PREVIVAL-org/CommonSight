/**
 * Which actions of the integrations apply to an item, where the item comes from and the key of its state
 * (REQUIREMENTS X-01, X-02); pure.
 */
import type { ActionDescription, ActionRef, Item, LayerId, Scope, Snapshot } from '../contract/types';

export function actionKey(ref: ActionRef): string {
  return [ref.action, ref.layer, ref.scope, ref.item].join('|');
}

/** The scope of the snapshot that holds the item, and the item: with "Alle" the merged lists no longer name it. */
export function itemOrigin(
  snapshots: Readonly<Partial<Record<string, { snapshot: Snapshot }>>>,
  layer: LayerId,
  itemId: string,
): { scope: Scope; item: Item } | null {
  for (const entry of Object.values(snapshots)) {
    if (entry?.snapshot.layer !== layer) continue;
    const item = entry.snapshot.items.find((candidate) => candidate.id === itemId);
    if (item !== undefined) return { scope: entry.snapshot.scope, item };
  }
  return null;
}

/** The actions that apply to this item (layer and kind) and their references. */
export function actionsFor(
  actions: readonly ActionDescription[],
  layer: LayerId,
  origin: { scope: Scope; item: Item },
): { description: ActionDescription; ref: ActionRef }[] {
  return actions
    .filter((action) => action.layer === layer && action.kind === origin.item.kind)
    .map((description) => ({
      description,
      ref: { action: description.id, layer, scope: origin.scope, item: origin.item.id },
    }));
}

/** The actions the status names; every country status names the same ones. */
export function statusActions(
  statuses: Readonly<Partial<Record<string, { response: { actions?: ActionDescription[] } }>>>,
): ActionDescription[] {
  for (const status of Object.values(statuses)) {
    if (status?.response.actions !== undefined) return status.response.actions;
  }
  return [];
}
