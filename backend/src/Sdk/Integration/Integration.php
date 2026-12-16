<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

/**
 * An integration with another system (X-01 to X-08): answers the state of an action for an item, the preview of what
 * it will do, and carries it out. The core has checked that the start page admits the visitor and taken the item from
 * its current snapshot; everything else, e.g. who the visitor is, is the integration's business (X-06). A failure of
 * its system is thrown as ActionFailure, whose message names the cause without anything of the request.
 */
interface Integration
{
    /** @throws ActionFailure */
    public function state(string $action, ActionSubject $subject): ActionState;

    /** @throws ActionFailure */
    public function preview(string $action, ActionSubject $subject): ActionPreview;

    /**
     * @return ActionState done with its result, or unavailable (refused) with a message for the visitor
     * @throws ActionFailure
     */
    public function run(string $action, ActionSubject $subject): ActionState;
}
