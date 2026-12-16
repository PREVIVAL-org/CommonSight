/**
 * Tooltip from the view model: the same core details as the card, source content escaped (K-07, U-83).
 */
import { describe, expect, it } from 'vitest';
import type { Fact, ModelValueItem, WarningItem } from '../../src/contract/types';
import { toItemView } from '../../src/domain/views/item-view';
import { escapeHtml, tooltipHtml } from '../../src/map/tooltip';
import { snapshot } from '../support/fixtures';
import { viewDeps } from '../support/deps';

describe('tooltipHtml', () => {
  it('shows title, level, hazard, area, validity, source and time of a warning', () => {
    const data = snapshot('warnings-AT');
    const html = tooltipHtml(
      toItemView(data.items[0]!, { layer: 'warnings', source: data.source }, viewDeps()),
    );
    expect(html).toContain('Gewitterwarnung · Orange');
    expect(html).toContain('Warnstufe Orange · Gewitter');
    expect(html).toContain('Wien, Niederösterreich');
    expect(html).toContain('Gültig ab 28.09., 12:00 bis 29.09., 08:00');
    expect(html).toContain('GeoSphere Austria · 28.09., 11:30');
  });

  it('shows value, reference and assessment with basis of a measurement', () => {
    const data = snapshot('water-DE');
    const html = tooltipHtml(toItemView(data.items[0]!, { layer: 'water', source: data.source }, viewDeps()));
    expect(html).toContain('612 cm · über lokalem Pegelnullpunkt');
    expect(html).toContain('MHW erreicht / überschritten');
    expect(html).toContain('PEGELONLINE: mittlerer Hochwasserstand');
  });

  it('escapes all source content', () => {
    const data = snapshot('warnings-AT');
    const evil: WarningItem = {
      ...(data.items[0] as WarningItem),
      title: '<img src=x onerror=alert(1)>',
      area: '"&\'',
    };
    const html = tooltipHtml(toItemView(evil, { layer: 'warnings', source: '<b>' }, viewDeps()));
    expect(html).not.toContain('<img');
    expect(html).toContain('&lt;img src=x onerror=alert(1)&gt;');
    expect(html).toContain('&quot;&amp;&#39;');
    expect(html).toContain('&lt;b&gt;');
    expect(escapeHtml('a<b')).toBe('a&lt;b');
  });
});

/** Q-WE-07 (changes to D-16, K-07): the additional values marked for the tooltip as one line after the value. */
describe('tooltipHtml: wind line of the weather (Q-WE-07)', () => {
  const data = snapshot('weather-AT');
  /** Wien with the values of Q-WE-06.AC02 (temperature, weather and time as in the recording of the backend). */
  const vienna: ModelValueItem = {
    ...(data.items.find((item) => item.id === 'at-wien') as ModelValueItem),
    value: 23.6,
    summary: { key: 'source.open-meteo-weather.summary.weather.clear' },
    time: '2026-09-28T14:15:00Z',
  };
  const label = (name: string) => ({ key: `source.open-meteo-weather.fact.${name}` });
  const WIND: Fact = { label: label('wind'), value: 14.8, unit: 'km/h', tooltip: true };
  const DIRECTION: Fact = { label: label('windDirection'), value: 'SW', tooltip: true };
  const GUSTS: Fact = { label: label('gusts'), value: 31.3, unit: 'km/h', tooltip: true };
  const HUMIDITY: Fact = { label: label('humidity'), value: 37, unit: '%' };
  const PRECIPITATION: Fact = { label: label('precipitation'), value: 0, unit: 'mm' };

  function lines(facts: Fact[], layer = 'weather'): string[] {
    const html = tooltipHtml(toItemView({ ...vienna, facts }, { layer, source: data.source }, viewDeps()));
    return Array.from(html.matchAll(/<div class="[^"]+">(.*?)<\/div>/g), (match) => match[1] ?? '');
  }

  it('Q-WE-07.AC02.TC01 shows the wind line between value and model hint', () => {
    expect(lines([WIND, DIRECTION, GUSTS, HUMIDITY, PRECIPITATION])).toEqual([
      'Wien',
      '23,6 °C · Klar',
      'Wind 14,8 km/h · Richtung SW · Böen 31,3 km/h',
      'Modellwert, keine Messung',
      'Open-Meteo · 28.09., 16:15',
    ]);
  });

  it('Q-WE-07.AC03.TC01 leaves a missing direction out of the line', () => {
    expect(lines([WIND, GUSTS, HUMIDITY, PRECIPITATION])).toContain('Wind 14,8 km/h · Böen 31,3 km/h');
  });

  it('Q-WE-07.AC04.TC01 has no additional line without marked facts (snapshot from before the change)', () => {
    const unmarked = [WIND, DIRECTION, GUSTS].map(({ tooltip: _, ...fact }) => fact);
    expect(lines([...unmarked, HUMIDITY, PRECIPITATION])).toEqual([
      'Wien',
      '23,6 °C · Klar',
      'Modellwert, keine Messung',
      'Open-Meteo · 28.09., 16:15',
    ]);
  });

  it('Q-WE-07.AC04.TC02 has no additional line for an air quality place', () => {
    const air = snapshot('air-AT');
    const item = air.items.find((entry) => entry.kind === 'modelValue') as ModelValueItem;
    const html = tooltipHtml(toItemView(item, { layer: 'air', source: air.source }, viewDeps()));
    expect(html.match(/cs-tooltip-line/g)).toHaveLength(2);
  });

  it('Q-WE-07.AC05.TC01 escapes the text of a marked fact', () => {
    const html = tooltipHtml(
      toItemView(
        { ...vienna, facts: [{ ...DIRECTION, value: '<b>SW</b>' }] },
        { layer: 'weather', source: data.source },
        viewDeps(),
      ),
    );
    expect(html).not.toContain('<b>');
    expect(html).toContain('Richtung &lt;b&gt;SW&lt;/b&gt;');
  });
});
