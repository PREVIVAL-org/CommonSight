<?php

declare(strict_types=1);

namespace CommonSight\Plugin\ItsecurityLayer;

use CommonSight\Sdk\Layer\LayerDescription;
use CommonSight\Sdk\Layer\LayerEnvironment;
use CommonSight\Sdk\Layer\LayerPlugin;
use CommonSight\Sdk\Layer\LayerPluginFactory;

/** IT security advisories of the national authorities (Q-IT-*): a layer like the others, but nothing of it is on the map. */
final class ItsecurityLayerFactory implements LayerPluginFactory
{
    public function describe(): LayerDescription
    {
        return new LayerDescription(
            id: 'itsecurity',
            global: false,
            border: false,
            color: '#5b6b8c',
            icon: 'shield-alert',
            onMap: false,
            regionFilter: false,
            // A view of its own, "IT-Security" (U-37); the layer is not in the layer list.
            view: 'itsecurity',
            defaultActive: false,
            order: 95,
        );
    }

    public function create(LayerEnvironment $environment): LayerPlugin
    {
        return new ItsecurityLayer($environment->data->readOwnJson('names.json'));
    }
}
