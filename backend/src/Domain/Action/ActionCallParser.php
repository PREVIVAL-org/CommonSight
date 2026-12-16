<?php

declare(strict_types=1);

namespace CommonSight\Domain\Action;

use CommonSight\Model\Decoded;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;

/**
 * Reads the call of an action from the query (state, preview) or the JSON body (carrying out) (X-05): action, layer,
 * scope and item; every other field is ignored. Invalid input throws \InvalidArgumentException.
 */
final class ActionCallParser
{
    public function fromQuery(Decoded $query): ActionCall
    {
        return $this->call($query);
    }

    public function fromBody(string $body): ActionCall
    {
        $data = Decoded::of(json_decode($body, true));
        if (!$data->isArray()) {
            throw new \InvalidArgumentException('not a JSON object');
        }

        return $this->call($data);
    }

    private function call(Decoded $data): ActionCall
    {
        $action = $data->get('action')->string() ?? '';
        $item = $data->get('item')->string() ?? '';
        $scope = Scope::tryFrom($data->get('scope')->string() ?? '');
        if ($action === '' || $item === '' || strlen($item) > 300 || $scope === null) {
            throw new \InvalidArgumentException('action, scope and item are needed');
        }

        return new ActionCall($action, LayerId::from($data->get('layer')->string() ?? ''), $scope, $item);
    }
}
