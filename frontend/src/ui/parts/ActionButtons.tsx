/**
 * The buttons and links of the integration actions for one item (REQUIREMENTS X-02, X-03, X-09): in the detail sheet
 * and on the cards of the lists. The dialog they open is rendered by whoever shows them.
 */
import type { LayerId } from '../../contract/types';
import { useActions, useAppState } from '../hooks';
import { ExternalLink } from './ExternalLink';

export function ActionButtons({ layer, itemId }: { layer: LayerId; itemId: string }) {
  const actions = useActions();
  const buttons = useAppState((state, selectors) => selectors.itemActions(state, layer, itemId));
  if (buttons.length === 0) return null;
  return (
    <div className="item-actions">
      {buttons.map((button) =>
        button.link === null ? (
          <button
            key={button.key}
            type="button"
            className="button"
            onClick={() => actions.openActionDialog(button.ref)}
          >
            {button.label}
          </button>
        ) : (
          <ExternalLink key={button.key} href={button.link.href} className="button">
            {button.link.text}
          </ExternalLink>
        ),
      )}
    </div>
  );
}
