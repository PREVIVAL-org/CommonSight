<?php

declare(strict_types=1);

namespace CommonSight\Plugin\PlaceholderIntegration;

use CommonSight\Sdk\Integration\ActionPreview;
use CommonSight\Sdk\Integration\ActionState;
use CommonSight\Sdk\Integration\ActionSubject;
use CommonSight\Sdk\Integration\Integration;

/** Always available; its preview says that no plugin is available and that there is nothing to carry out. */
final class Placeholder implements Integration
{
    public function state(string $action, ActionSubject $subject): ActionState
    {
        return ActionState::available();
    }

    public function states(string $action, array $subjects): array
    {
        return array_map(static fn(ActionSubject $subject): ActionState => ActionState::available(), $subjects);
    }

    public function preview(string $action, ActionSubject $subject): ActionPreview
    {
        return new ActionPreview('Kein Plugin verfügbar', [
            'Für diese Meldung ist noch kein Plugin eingerichtet, das eine Aktion ausführt.',
        ], runnable: false);
    }

    /** Never called: the preview says there is nothing to carry out, and the core refuses it (X-04.AC11). */
    public function run(string $action, ActionSubject $subject): ActionState
    {
        return ActionState::unavailable();
    }
}
