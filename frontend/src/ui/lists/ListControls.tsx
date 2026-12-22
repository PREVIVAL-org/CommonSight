/**
 * Layer selection, text filter "Ort oder Stichwort ..." (place or keyword), the lowest level "Warnstufe" where the
 * layer has levels (U-39) and cards/table toggle (U-30, U-33).
 * A view with a single layer has no selection (U-37).
 */
import { useId } from 'react';
import type { LayerId } from '../../contract/types';
import type { MinLevel } from '../../domain/level-filter';
import { MIN_LEVELS } from '../../domain/level-filter';
import type { ListModel, ListViewId } from '../../state/selectors/list-selectors';
import { useActions, useAppState, useTexts } from '../hooks';

function ViewModeSwitch() {
  const t = useTexts();
  const actions = useActions();
  const table = useAppState((state) => state.selection.tableMode);
  return (
    <div className="field">
      {t.ui('list.viewMode')}
      <div className="segmented" role="group" aria-label={t.ui('list.viewMode')}>
        <button type="button" aria-pressed={!table} onClick={() => actions.setTableMode(false)}>
          {t.ui('list.cards')}
        </button>
        <button type="button" aria-pressed={table} onClick={() => actions.setTableMode(true)}>
          {t.ui('list.table')}
        </button>
      </div>
    </div>
  );
}

function LayerSelect({ view, model }: { view: ListViewId; model: ListModel }) {
  const t = useTexts();
  const actions = useActions();
  const id = useId();
  return (
    <label className="field" htmlFor={id}>
      {t.ui('list.layerSelect')}
      <select
        id={id}
        className="select"
        value={model.layer}
        onChange={(event) => actions.setListLayer(view, event.target.value as LayerId)}
      >
        {model.options.map((option) => (
          <option key={option.layer} value={option.layer}>
            {option.name}
          </option>
        ))}
      </select>
    </label>
  );
}

/** The lowest level the list shows; a level chosen leaves out the entries without one (U-39). */
function LevelSelect() {
  const t = useTexts();
  const actions = useActions();
  const minLevel = useAppState((state) => state.selection.minLevel);
  const id = useId();
  return (
    <label className="field" htmlFor={id}>
      {t.ui('list.level')}
      <select
        id={id}
        className="select"
        value={minLevel}
        onChange={(event) => actions.setMinLevel(event.target.value as MinLevel)}
      >
        {MIN_LEVELS.map((level) => (
          <option key={level} value={level}>
            {t.ui(`list.level.${level}`)}
          </option>
        ))}
      </select>
    </label>
  );
}

export function ListControls({ view, model }: { view: ListViewId; model: ListModel }) {
  const t = useTexts();
  const actions = useActions();
  const query = useAppState((state) => state.selection.query);
  const filterId = useId();
  return (
    <div className="panel list-controls">
      {model.options.length > 1 ? <LayerSelect view={view} model={model} /> : null}
      <label className="field field--grow" htmlFor={filterId}>
        {t.ui('list.filter')}
        <input
          id={filterId}
          className="input"
          type="search"
          value={query}
          placeholder={t.ui('list.filterPlaceholder')}
          onChange={(event) => actions.setQuery(event.target.value)}
        />
      </label>
      {model.levelFilter ? <LevelSelect /> : null}
      {view === 'measurements' ? <ViewModeSwitch /> : null}
    </div>
  );
}
