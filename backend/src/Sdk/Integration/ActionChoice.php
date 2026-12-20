<?php

declare(strict_types=1);

namespace CommonSight\Sdk\Integration;

use CommonSight\Model\Decoded;

/**
 * For the factory of an integration whose settings decide which of its described actions it offers (X-WT-10): an
 * action that is not offered does not exist for the status, the cards or the endpoint. Without this interface an
 * integration offers every action it describes.
 */
interface ActionChoice
{
    /**
     * @param Decoded $settings `integrations.<id>.settings` of config.php
     * @return list<string> the ids of the described actions offered with these settings
     * @throws \InvalidArgumentException for invalid settings, starting with the name of the setting
     */
    public function offered(Decoded $settings): array;
}
