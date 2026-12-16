<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

use CommonSight\Model\Msg;

/**
 * An action of an integration (X-01): its id, the items it applies to (layer and kind of item), the label of its
 * button and, optionally, of the confirm button of its dialog (keys in the plugin's messages/de.json; without a
 * confirm label the dialog says "Absenden"). Look and every other text are CommonSight's.
 */
final readonly class ActionDescription
{
    public function __construct(
        public string $id,
        public string $layer,
        /** kind of item (D-11), e.g. warning */
        public string $kind,
        public Msg $label,
        public ?Msg $confirmLabel = null,
    ) {
        if (preg_match('/^[a-z][a-z0-9-]{0,30}$/', $id) !== 1 || $layer === '' || $kind === '') {
            throw new \InvalidArgumentException('Invalid action: ' . $id);
        }
    }
}
