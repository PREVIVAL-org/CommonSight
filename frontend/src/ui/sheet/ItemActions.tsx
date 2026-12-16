/**
 * Buttons of the integration actions in the detail sheet of an item, and the dialog that confirms one
 * (REQUIREMENTS X-02 to X-04, X-08).
 */
import * as Dialog from '@radix-ui/react-dialog';
import type { ActionPreviewAnswer, LayerId } from '../../contract/types';
import type { ActionDialogView } from '../../state/selectors/action-selectors';
import { useActions, useAppState, usePortalContainer, useTexts } from '../hooks';
import { ExternalLink } from '../parts/ExternalLink';

export function ItemActions({ layer, itemId }: { layer: LayerId; itemId: string }) {
  const actions = useActions();
  const buttons = useAppState((state, selectors) => selectors.itemActions(state, layer, itemId));
  // The dialog stays even when the buttons go (state asked anew, item gone from the snapshot) until it is closed.
  if (buttons.length === 0) return <ActionDialog />;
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
      <ActionDialog />
    </div>
  );
}

function DoneBody({ view }: { view: ActionDialogView }) {
  const t = useTexts();
  return (
    <>
      <p className="notice" data-tone="info" role="status">
        {view.confirmation}
      </p>
      {view.link === null ? null : <ExternalLink href={view.link.href}>{view.link.text}</ExternalLink>}
      <div className="action-buttons">
        <Dialog.Close className="button">{t.ui('action.dialog.close')}</Dialog.Close>
      </div>
    </>
  );
}

function Preview({ preview }: { preview: ActionPreviewAnswer | null }) {
  const t = useTexts();
  if (preview === null) {
    return (
      <p className="notice" data-tone="info">
        {t.ui('action.dialog.loading')}
      </p>
    );
  }
  return (
    <div className="action-preview">
      <strong>{preview.title}</strong>
      {preview.lines.map((line, index) => (
        <p key={index}>{line}</p>
      ))}
    </div>
  );
}

function ConfirmButtons({ view }: { view: ActionDialogView }) {
  const t = useTexts();
  const actions = useActions();
  if (!view.runnable) {
    return (
      <div className="action-buttons">
        <Dialog.Close className="button">{t.ui('action.dialog.close')}</Dialog.Close>
      </div>
    );
  }
  return (
    <div className="action-buttons">
      <Dialog.Close className="button">{t.ui('action.dialog.cancel')}</Dialog.Close>
      <button
        type="button"
        className="button"
        disabled={!view.canConfirm}
        onClick={() => actions.confirmAction()}
      >
        {view.confirmLabel}
      </button>
    </div>
  );
}

function ActionBody({ view }: { view: ActionDialogView }) {
  const t = useTexts();
  if (view.done) return <DoneBody view={view} />;
  return (
    <>
      <Preview preview={view.preview} />
      {view.error === null ? null : (
        <p className="notice" data-tone="error" role="alert">
          {view.error}
        </p>
      )}
      {view.sending ? (
        <p className="notice" data-tone="info" role="status">
          {t.ui('action.dialog.sending')}
        </p>
      ) : null}
      <ConfirmButtons view={view} />
    </>
  );
}

/** Not modal for the same reason as the sheet (focus trap in the shadow DOM); the overlay blocks the sheet behind. */
function ActionDialog() {
  const actions = useActions();
  const container = usePortalContainer();
  const view = useAppState((state, selectors) => selectors.actionDialog(state));
  if (container === null) return null;
  return (
    <Dialog.Root
      open={view !== null}
      modal={false}
      onOpenChange={(open) => (open ? undefined : actions.closeActionDialog())}
    >
      <Dialog.Portal container={container}>
        {view === null ? null : (
          <>
            <div className="action-overlay" aria-hidden="true" />
            <Dialog.Content
              className="action-dialog"
              aria-describedby={undefined}
              onInteractOutside={(event) => event.preventDefault()}
            >
              <Dialog.Title className="sheet-title">{view.title}</Dialog.Title>
              <ActionBody view={view} />
            </Dialog.Content>
          </>
        )}
      </Dialog.Portal>
    </Dialog.Root>
  );
}
