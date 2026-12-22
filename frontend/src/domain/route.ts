/**
 * The routes of the element: what an address means and which address stands for a state (Architecture 9.9); pure.
 *
 * A route names a page and what that page shows. It lives in the query of the address
 * (`?country=DE&view=events&q=Sturm&level=severe`),
 * not in its path: the element runs under any path, behind the members' gate and inside pages of other sites, so
 * the path belongs to the host page. Parameters the router does not know belong to the host page as well and are
 * kept. A value that is not allowed is ignored, never an error: a broken link still opens the page.
 *
 * A new page is one more entry in `PAGES` with its route type; nothing else reads or writes the address.
 */
import { regions } from '../contract/master-data';
import type { CountryChoice } from './country-choice';
import { ALL_COUNTRIES, parseCountryChoice } from './country-choice';
import type { MinLevel } from './level-filter';
import { levelParam, parseLevel } from './level-filter';
import type { ViewId } from './selection';

/** The map with its lists: country, region, view, and the text filter and lowest level of the list (U-62, U-39). */
export interface MapRoute {
  page: 'map';
  /** null: the address names no country, so the saved selection or the host page decides (U-10). */
  country: CountryChoice | null;
  /** Only together with its country; null for the whole country. */
  regionId: string | null;
  view: ViewId;
  /** The text filter of a list view (`q`), '' for none; always '' in the overview, which has no list. */
  query: string;
  /** The lowest level a list view shows (`level`), 'all' for none; always 'all' in the overview. */
  minLevel: MinLevel;
}

export type Route = MapRoute;

/** What a page reads from the address and writes to it. */
interface PageDefinition<R extends Route> {
  parse(params: URLSearchParams): R;
  /** The parameters of the route in the order they appear; a default is left out, so addresses stay short. */
  params(route: R): [name: string, value: string][];
}

const VIEWS: readonly ViewId[] = ['overview', 'measurements', 'events', 'itsecurity'];
const DEFAULT_VIEW: ViewId = 'overview';
const DEFAULT_PAGE: Route['page'] = 'map';
/** A filter in the address counts up to this many characters (U-62); the rest is ignored. */
export const MAX_QUERY_LENGTH = 200;

/** The filter of a list view as the address may carry it: none in the overview, at most 200 characters. */
export function routeQuery(view: ViewId, query: string | null): string {
  if (view === DEFAULT_VIEW || query === null) return '';
  return Array.from(query).slice(0, MAX_QUERY_LENGTH).join('');
}

/** The lowest level of a list view as the address may carry it: none in the overview. */
export function routeLevel(view: ViewId, level: MinLevel): MinLevel {
  return view === DEFAULT_VIEW ? 'all' : level;
}

function parseRegion(country: CountryChoice | null, value: string | null): string | null {
  if (country === null || country === ALL_COUNTRIES || value === null) return null;
  const id = value.toUpperCase();
  return regions.some((region) => region.id === id && region.country === country) ? id : null;
}

function parseMap(params: URLSearchParams): MapRoute {
  const country = parseCountryChoice(params.get('country')?.toUpperCase());
  const named = params.get('view')?.toLowerCase();
  const view = VIEWS.find((candidate) => candidate === named) ?? DEFAULT_VIEW;
  return {
    page: 'map',
    country,
    regionId: parseRegion(country, params.get('region')),
    view,
    query: routeQuery(view, params.get('q')),
    minLevel: routeLevel(view, parseLevel(params.get('level'))),
  };
}

function mapParams(route: MapRoute): [string, string][] {
  const params: [string, string][] = [];
  if (route.country !== null) params.push(['country', route.country]);
  if (route.country !== null && route.regionId !== null) params.push(['region', route.regionId]);
  if (route.view !== DEFAULT_VIEW) params.push(['view', route.view]);
  const query = routeQuery(route.view, route.query);
  if (query !== '') params.push(['q', query]);
  const level = levelParam(routeLevel(route.view, route.minLevel));
  if (level !== '') params.push(['level', level]);
  return params;
}

const PAGES: { [P in Route['page']]: PageDefinition<Extract<Route, { page: P }>> } = {
  map: { parse: parseMap, params: mapParams },
};

/** Every parameter a page may write, plus `page` itself: these are replaced when a route is written. */
const OWN_PARAMS = ['page', 'country', 'region', 'view', 'q', 'level'];

function isPage(value: string | null): value is Route['page'] {
  return value !== null && Object.hasOwn(PAGES, value);
}

/** The route of an address, from its query (`location.search`); an unknown page is the map. */
export function parseRoute(search: string): Route {
  const params = new URLSearchParams(search);
  const page = params.get('page');
  return PAGES[isPage(page) ? page : DEFAULT_PAGE].parse(params);
}

/**
 * The query that stands for a route, with the parameters of the host page kept in front of it; '' or starting
 * with '?'. A query that already says the route is returned as it is, so the spelling of the host page's
 * parameters (`?debug`, `%20`) is not rewritten without need.
 */
export function writeRoute(search: string, route: Route): string {
  const params = new URLSearchParams(search);
  const wanted: [string, string][] = PAGES[route.page].params(route);
  if (route.page !== DEFAULT_PAGE) wanted.unshift(['page', route.page]);
  // A `page` that names none of the router's pages is the host page's own (e.g. the page of a thread list): it stays.
  const own = ([name, value]: [string, string]): boolean =>
    name === 'page' ? isPage(value) : OWN_PARAMS.includes(name);
  const present = [...params].filter(own);
  if (
    present.length === wanted.length &&
    present.every(([name, value], index) => name === wanted[index]?.[0] && value === wanted[index]?.[1])
  ) {
    return search;
  }
  const query = new URLSearchParams([...[...params].filter((entry) => !own(entry)), ...wanted]).toString();
  return query === '' ? '' : `?${query}`;
}
