import preview from '#storybook/preview';
import { phoneStory } from '@/mocks/phoneStory';

import PartnersBanner from './PartnersBanner.vue';

/** A stand-in logo: `padding` is blank space inside the file, which makes a mark look smaller. */
function logo(width: number, height: number, padding = 0): string {
  const size = Math.min(height - padding * 2, (width - padding * 2) / 4);
  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}">
    <rect x="${padding}" y="${padding}" width="${width - padding * 2}" height="${height - padding * 2}" fill="none" stroke="#7b1c1c" stroke-width="${Math.max(2, height / 40)}"/>
    <text x="50%" y="50%" fill="#7b1c1c" font-family="sans-serif" font-weight="700" font-size="${size}" text-anchor="middle" dominant-baseline="central">LOGO</text>
  </svg>`;

  return `data:image/svg+xml,${encodeURIComponent(svg)}`;
}

const banner = (
  id: number,
  title: string,
  image_url: string | null,
  link_url: string | null = 'https://www.vu.lt',
) => ({ id, title, image_url, link_url, is_active: 1 }) as unknown as App.Entities.Banner;

const banners = [
  banner(1, 'VU SA', '/logos/vusa.lin.hor.svg'),
  banner(2, 'Platus logotipas', logo(1200, 169)),
  banner(3, 'Kvadratinis logotipas', logo(800, 800)),
  banner(4, 'Logotipas su tuščiais kraštais', logo(1600, 1341, 300)),
  banner(5, 'Mažas failas', logo(200, 58)),
  banner(6, 'Teisės klinika', null),
  banner(7, 'Be nuorodos', logo(820, 360), null),
];

/** Partner row above the public footer: logos share a height limit, and a banner without one shows its title. */
const meta = preview.meta({
  title: 'Public/Blocks/Partner banners',
  component: PartnersBanner,
  globals: { surface: 'public' },
  args: { banners },
});

export default meta;

export const Default = meta.story();

/** Fewer banners than columns stay centred. */
export const FewBanners = meta.story({ args: { banners: banners.slice(0, 3) } });

export const Phone = meta.story(phoneStory);
