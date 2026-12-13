/**
 * Card for a news item: topic with the words that led to it, time, headline and feed name (U-80, U-85).
 */
import type { NewsView } from '../../domain/views/news-view';
import { useTexts } from '../hooks';
import { InfoTip } from '../parts/InfoTip';
import type { CardVariant } from './card-parts';
import { CardShell } from './card-parts';

export function NewsCard({ view, variant }: { view: NewsView; variant: CardVariant }) {
  const t = useTexts();
  return (
    <CardShell
      base={view.base}
      variant={variant}
      accent={null}
      topicInfo={view.topicWhy === null ? undefined : <InfoTip label={t.ui('card.topicWhy')} text={view.topicWhy} />}
    >
      <span className="card-sub">{view.feed}</span>
    </CardShell>
  );
}
