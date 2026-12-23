import type { EmblemText } from '../ornament/ornamentText';
import type { CardBorder, OrnamentCord, OrnamentFinish } from '../ornament/premium';
import type { OrnamentKind } from '../ornament/types';

/** One hung ornament as the server sends it; x/y are 0–1 of the drawing with the tree facing front. */
export interface TreeOrnamentData {
  id: string;
  user: { id: string; name: string; profile_photo_path?: string | null };
  tenant: string | null;
  kind: OrnamentKind;
  emblem: EmblemText | null;
  color: string | null;
  /** A bauble's second colour, blended in toward the bottom. */
  second_color: string | null;
  finish: OrnamentFinish;
  cord: OrnamentCord;
  border: CardBorder;
  string_length: number;
  x: number;
  y: number;
  greeting: string | null;
  greeting_hidden: boolean;
  /** Only for the author and moderators, when the greeting is hidden. */
  greeting_original?: string | null;
  hearts: number;
  hung_at: string;
}

/** Someone who gave an ornament a heart. */
export interface HeartGiver {
  id: string;
  name: string;
  profile_photo_path: string | null;
}

export interface OrnamentDraft {
  kind: OrnamentKind;
  color: string | null;
  second_color: string | null;
  finish: OrnamentFinish;
  cord: OrnamentCord;
  border: CardBorder;
  string_length: number;
}

export interface AllowedLooks {
  finish: OrnamentFinish[];
  cord: OrnamentCord[];
  border: CardBorder[];
}

export interface SeasonTreeMine {
  ornament: TreeOrnamentData | null;
  allowedKinds: OrnamentKind[];
  allowedLooks: AllowedLooks;
  adjustUntil: string | null;
  rehangAt: string | null;
}

export interface SavedTreeOrnament extends TreeOrnamentData {
  mine: SeasonTreeMine;
}

/** Someone else carrying an ornament right now (whispered, never stored). */
export interface CarriedOrnament extends OrnamentDraft {
  /** `alias`: the carrier chose to play as the turtle; `id` is then a per-visit one. */
  user: { id: string; name: string; alias?: boolean };
  x: number;
  y: number;
}

/** One door of the advent calendar; what is behind it stays hidden until it is opened. */
export interface AdventDoorData {
  day: number;
  kind: OrnamentKind | null;
  opensAt: string;
  opened: boolean;
  /** Its logo is still being drawn: the door stays shut. */
  empty: boolean;
}

export interface AdventData {
  /** Today's door while the calendar runs (1–24). */
  today: number | null;
  doors: AdventDoorData[];
}

/** Where the viewer stands toward the earned looks, counted exactly. */
export interface SeasonRewardsData {
  personal: { unlocked: boolean; green: number; total: number };
  padalinys: {
    unlocked: boolean;
    /** The padalinys that earned it. */
    tenant: string | null;
    tenants: { name: string; green: number; total: number; needed: number }[];
  };
  /** The task lists that would show the viewer what is missing. */
  tasks: { mine: boolean; padalinys: boolean };
}
