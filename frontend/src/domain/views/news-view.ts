/**
 * Turns a news item into the view model with topic, time, feed name and the words that led to the topic (U-80, U-85);
 * topic and feed names from the catalog.
 */
import { catalog, termLabel } from '../../contract/catalog';
import type { NewsItem } from '../../contract/types';
import type { CardBaseView } from './card-base-view';
import { cardBase } from './card-base-view';
import type { LayerContext, ViewDeps } from './view-deps';

export interface NewsView {
  kind: 'news';
  base: CardBaseView;
  topic: string;
  feed: string;
  /** Why the item has its topic: "Als „Konflikte“ eingeordnet wegen: …" (Q-NE-07, U-85); null without matches. */
  topicWhy: string | null;
}

export function toNewsView(item: NewsItem, context: LayerContext, deps: ViewDeps): NewsView {
  const topic = termLabel(catalog.newsCategories, item.category);
  const feed = termLabel(catalog.newsFeeds, item.feed);
  return {
    kind: 'news',
    base: { ...cardBase(item, context, topic, deps), source: item.source ?? feed },
    topic,
    feed,
    topicWhy: topicWhy(item, topic, deps),
  };
}

function topicWhy(item: NewsItem, topic: string, deps: ViewDeps): string | null {
  // Snapshots written before Q-NE-07 stay served until the next fetch of the feeds; they have no matches (U-85.AC06).
  const matches = (item.matches as NewsItem['matches'] | undefined) ?? [];
  if (matches.length === 0) return null;
  // Words of title and description alike: where a word occurs is of no use to the reader (U-85.AC07).
  const words = matches.map((match) => match.word);
  return deps.t.ui('card.topicMatches', { topic, words: words.join(', ') });
}
