<?php

declare(strict_types=1);

namespace CommonSight\Domain\Action;

use CommonSight\Model\Decoded;
use CommonSight\Model\Value\LayerId;
use CommonSight\Model\Value\Scope;

/**
 * Reads the call of an action from the query (state, preview) or the JSON body (carrying out) (X-05): action, layer,
 * scope and item; every other field is ignored. A body with op `states` asks the states of several items (X-10).
 * Invalid input throws \InvalidArgumentException.
 */
final class ActionCallParser
{
    private const MAX_ID = 300;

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

    /**
     * The call for the states of several items (X-10), a JSON body with op `states`.
     *
     * @return StatesCall|null null: the body asks something else (carrying out)
     * @throws \InvalidArgumentException for items that are no list of 1 to 50 item ids, or an unknown scope
     */
    public function statesFromBody(string $body): ?StatesCall
    {
        $data = Decoded::of(json_decode($body, true));
        if ($data->get('op')->string() !== 'states') {
            return null;
        }
        $action = $data->get('action')->string() ?? '';
        $scope = Scope::tryFrom($data->get('scope')->string() ?? '');
        $raw = $data->get('items')->raw();
        if ($action === '' || $scope === null || !is_array($raw) || !array_is_list($raw) || $raw === [] || count($raw) > StatesCall::MAX_ITEMS) {
            throw new \InvalidArgumentException('action, scope and 1 to ' . StatesCall::MAX_ITEMS . ' items are needed');
        }
        $ids = [];
        foreach ($raw as $id) {
            if (!is_string($id) || $id === '' || strlen($id) > self::MAX_ID) {
                throw new \InvalidArgumentException('items: item ids');
            }
            $ids[$id] = $id;
        }

        return new StatesCall($action, LayerId::from($data->get('layer')->string() ?? ''), $scope, array_values($ids));
    }

    private function call(Decoded $data): ActionCall
    {
        $action = $data->get('action')->string() ?? '';
        $item = $data->get('item')->string() ?? '';
        $scope = Scope::tryFrom($data->get('scope')->string() ?? '');
        if ($action === '' || $item === '' || strlen($item) > self::MAX_ID || $scope === null) {
            throw new \InvalidArgumentException('action, scope and item are needed');
        }

        return new ActionCall($action, LayerId::from($data->get('layer')->string() ?? ''), $scope, $item);
    }
}
