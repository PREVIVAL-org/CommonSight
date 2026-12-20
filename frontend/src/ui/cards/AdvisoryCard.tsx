/**
 * Card for an advisory: the level where the issuer gives one, its category, and short text and number of the issuer where the item has them; compact and full show the
 * same content (U-38).
 */
import type { AdvisoryView } from '../../domain/views/advisory-view';
import type { CardVariant } from './card-parts';
import { CardShell } from './card-parts';
import { LevelBadge } from './value-parts';

export function AdvisoryCard({ view, variant }: { view: AdvisoryView; variant: CardVariant }) {
  return (
    <CardShell base={view.base} variant={variant} accent={null}>
      {view.levelBadge === null ? null : <LevelBadge badge={view.levelBadge} />}
      {view.badge === null ? null : <LevelBadge badge={view.badge} />}
      {view.summary === null ? null : <p className="card-text">{view.summary}</p>}
      {view.reference === null ? null : <span className="card-sub">{view.reference}</span>}
    </CardShell>
  );
}
