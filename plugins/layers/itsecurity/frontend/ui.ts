/**
 * User interface of the layer itsecurity: the layer is not on the map and has no tile, panel, map notice or short
 * notice (Q-IT-01); the core shows it in the view "IT-Security" (U-37), with the selector of the level (U-39).
 */
import type { LayerUiPart } from '@sdk/ui';

export const ui: LayerUiPart = { levelFilter: true };
