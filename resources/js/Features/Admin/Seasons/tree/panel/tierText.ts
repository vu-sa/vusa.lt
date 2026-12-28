import { trans as $t } from 'laravel-vue-i18n';

import type { SeasonRewardsData } from '../live/types';
import type { PremiumTier } from '../ornament/premium';

/** What a tier asks for, and exactly how far the viewer is from it. */
export function tierText(tier: PremiumTier, rewards: SeasonRewardsData | null | undefined): string {
  if (tier === 'everyone' || !rewards) {
    return $t(`season.tree.tier_${tier}`);
  }
  if (tier === 'personal') {
    const { unlocked, green, total } = rewards.personal;
    if (unlocked) {
      return $t('season.tree.tier_personal_done');
    }
    return total === 0
      ? $t('season.tree.tier_personal_none')
      : $t('season.tree.tier_personal_progress', { green: String(green), total: String(total) });
  }
  const { unlocked, tenant, tenants } = rewards.padalinys;
  if (unlocked) {
    return $t('season.tree.tier_padalinys_done', { tenant: tenant ?? '' });
  }
  if (tenants.length === 0) {
    return $t('season.tree.tier_padalinys_none');
  }
  const list = tenants
    .map((entry) =>
      $t('season.tree.tier_padalinys_tenant', {
        name: entry.name,
        green: String(entry.green),
        total: String(entry.total),
        needed: String(entry.needed),
      }),
    )
    .join('; ');
  return $t('season.tree.tier_padalinys_progress', { list });
}
