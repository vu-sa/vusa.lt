import { getActiveLanguage, trans as $t } from 'laravel-vue-i18n';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

import { apiRequest } from '@/Composables/useApi';
import { parseDate } from '@/Utils/dateTime';

import { setOrnamentBadge } from '../../avatar/useOrnamentBadges';
import type { EmblemTexts } from '../ornament/ornamentText';
import type { CardBorder } from '../ornament/premium';
import { STRING_LENGTH } from '../ornament/stringPhysics';
import type { OrnamentKind } from '../ornament/types';
import {
  BULB_SWATCHES,
  isBulbKind,
  isLogoKind,
  isRainbowBulb,
  vusaBaubleColorway,
} from '../ornament/types';
import { seasonTreeApi, SeasonTreeApiError } from './seasonTreeApi';
import type {
  AdventData,
  CarriedOrnament,
  HeartGiver,
  OrnamentDraft,
  SeasonRewardsData,
  SeasonTreeMine,
  TreeOrnamentData,
} from './types';
import { useSeasonTreeChannel } from './useSeasonTreeChannel';

export interface SeasonTreeProps {
  year: number;
  locked: boolean;
  locksAt?: string | null;
  ornaments: TreeOrnamentData[];
  heartedIds: string[];
  mine: SeasonTreeMine;
  /** This season's calendar; absent on an old tree. */
  advent?: AdventData | null;
  rewards?: SeasonRewardsData | null;
  canModerate: boolean;
  /** `alias`: presence, carries and pokes go out as the turtle (`season_tree_alias` preference). */
  me: { id: string; name: string; alias?: boolean };
}

/** An unseen turtle's carry is dropped after this much silence: it has no presence id to leave with. */
const ALIAS_CARRY_TTL_MS = 10_000;
// setTimeout overflows 32-bit signed ms and fires at once; cap and re-arm.
const MAX_TIMEOUT_MS = 2_147_483_647;

/** Everything the tree page knows and does: the ornaments, your own, hearts and the live channel. */
export function useSeasonTree(props: SeasonTreeProps) {
  const lockTime = computed(() => parseDate(props.locksAt)?.getTime() ?? null);
  const lockPassed = ref(lockTime.value !== null && Date.now() >= lockTime.value);
  const locked = computed(() => props.locked || lockPassed.value);
  const ornaments = reactive(
    new Map<string, TreeOrnamentData>(props.ornaments.map((o) => [o.id, o])),
  );
  const hearted = ref(new Set(props.heartedIds));
  const mine = ref<SeasonTreeMine>(props.mine);
  const advent = ref<AdventData | null>(props.advent ?? null);
  const revealedEmblems = reactive<EmblemTexts>({});
  const carried = reactive(new Map<string, CarriedOrnament>());
  const error = ref<string | null>(null);
  const calendarError = ref<string | null>(null);
  const busy = ref(false);
  const hearting = reactive(new Set<string>());
  const pokes = ref<{
    id: string;
    direction: number;
    at: number;
    by?: string;
    alias?: boolean;
  } | null>(null);
  const asTurtle = ref(props.me.alias === true);
  // Keeps simultaneous carries in separate tabs independent.
  const turtleId = `turtle-${crypto.randomUUID()}`;
  let switchingAlias = false;
  const hand = computed(() =>
    asTurtle.value
      ? { id: turtleId, name: $t('season.tree.alias_name'), alias: true }
      : { id: props.me.id, name: props.me.name },
  );
  const aliasTimers = new Map<string, ReturnType<typeof setTimeout>>();
  /** Ornaments hung or moved in the last few seconds, highlighted in the timeline as they arrive. */
  const fresh = ref(new Set<string>());

  const markFresh = (id: string) => {
    fresh.value = new Set(fresh.value).add(id);
    setTimeout(() => {
      const next = new Set(fresh.value);
      next.delete(id);
      fresh.value = next;
    }, 6000);
  };

  const firstKind: OrnamentKind = props.mine.ornament?.kind ?? props.mine.allowedKinds[0] ?? 'bulb';
  const draft = reactive<OrnamentDraft>({
    kind: firstKind,
    color:
      firstKind === 'bulb-vusa'
        ? vusaBaubleColorway(props.mine.ornament?.color).glass
        : (props.mine.ornament?.color ?? (firstKind === 'bulb' ? BULB_SWATCHES[0] : null)),
    second_color: props.mine.ornament?.second_color ?? null,
    finish: props.mine.ornament?.finish ?? 'plywood',
    cord: props.mine.ornament?.cord ?? 'twine',
    border: props.mine.ornament?.border ?? 'straw',
    string_length: props.mine.ornament?.string_length ?? STRING_LENGTH.default,
  });

  const channel = useSeasonTreeChannel(props.year, {
    onSaved: (ornament) => {
      const emblem = ornament.emblem_locales?.[getActiveLanguage()] ?? ornament.emblem;
      if (emblem) {
        revealedEmblems[ornament.kind] = emblem;
      }
      const existing = ornaments.get(ornament.id);
      const merged =
        ornament.user.id === props.me.id &&
        ornament.greeting_hidden &&
        !ornament.greeting_original &&
        existing?.greeting_original
          ? { ...ornament, greeting_original: existing.greeting_original }
          : ornament;
      const moved = existing?.hung_at !== merged.hung_at;
      ornaments.set(merged.id, merged);
      if (merged.user.id === props.me.id) {
        mine.value = { ...mine.value, ornament: merged };
      }
      carried.delete(merged.user.id);
      if (moved) {
        markFresh(merged.id);
      }
    },
    onHearts: ({ id, hearts }) => {
      const ornament = ornaments.get(id);
      if (ornament) {
        ornaments.set(id, { ...ornament, hearts });
      }
    },
    onCarry: (carry) => {
      if (locked.value) {
        return;
      }
      carried.set(carry.user.id, carry);
      if (carry.user.alias) {
        clearTimeout(aliasTimers.get(carry.user.id));
        aliasTimers.set(
          carry.user.id,
          setTimeout(() => carried.delete(carry.user.id), ALIAS_CARRY_TTL_MS),
        );
      }
    },
    onDrop: (userId) => carried.delete(userId),
    onPoke: ({ id, direction, by, alias }) => {
      pokes.value = { id, direction, at: Date.now(), by, alias };
    },
  });

  const api = seasonTreeApi(props.year, channel.socketId);

  const showError = (message: string) => {
    error.value = message;
  };

  const run = async <T>(action: () => Promise<T>, onError = showError): Promise<T | null> => {
    busy.value = true;
    error.value = null;
    try {
      return await action();
    } catch (caught) {
      onError(
        caught instanceof SeasonTreeApiError && caught.message
          ? caught.message
          : $t('season.tree.error'),
      );
      return null;
    } finally {
      busy.value = false;
    }
  };

  const hang = async (rest: { x: number; y: number }): Promise<TreeOrnamentData | null> => {
    if (busy.value || locked.value) {
      return null;
    }
    const saved = await run(() =>
      api.hang({
        kind: draft.kind,
        color: isBulbKind(draft.kind) ? draft.color : null,
        second_color:
          draft.kind === 'bulb' && !isRainbowBulb(draft.color) ? draft.second_color : null,
        finish: isLogoKind(draft.kind) ? draft.finish : 'plywood',
        cord: draft.cord,
        border: draft.border,
        string_length: draft.string_length,
        x: rest.x,
        y: rest.y,
      }),
    );
    if (saved) {
      const { mine: nextMine, ...ornament } = saved;
      ornaments.set(ornament.id, ornament);
      markFresh(ornament.id);
      setOrnamentBadge(ornament.user.id, {
        kind: ornament.kind,
        color: ornament.color,
        second_color: ornament.second_color,
        finish: ornament.finish,
      });
      mine.value = nextMine ?? { ...mine.value, ornament };
      channel.whisperDrop(hand.value.id);
      return ornament;
    }
    channel.whisperDrop(hand.value.id);
    return null;
  };

  /** Opens a calendar door; its ornament joins the collection. Returns what was behind it. */
  const openDoor = async (day: number) => {
    calendarError.value = null;
    const opened = await run(
      () => api.openDoor(day),
      (message) => {
        calendarError.value = message;
      },
    );
    if (opened && advent.value) {
      if (opened.emblem) {
        revealedEmblems[opened.kind] = opened.emblem;
      }
      advent.value = {
        ...advent.value,
        doors: advent.value.doors.map((door) =>
          door.day === day ? { ...door, kind: opened.kind, opened: true } : door,
        ),
      };
      if (!locked.value) {
        const ownKind = mine.value.ornament?.kind;
        const allowedKinds =
          ownKind && !opened.allowedKinds.includes(ownKind)
            ? [...opened.allowedKinds, ownKind]
            : opened.allowedKinds;
        mine.value = { ...mine.value, allowedKinds };
      }
    }
    return opened?.kind ?? null;
  };

  const greet = async (greeting: string, border?: CardBorder): Promise<string | null> => {
    let saveError: string | null = null;
    const saved = await run(
      () => api.greet(greeting.trim() === '' ? null : greeting, border),
      (message) => {
        saveError = message;
      },
    );
    if (saved) {
      ornaments.set(saved.id, saved);
      mine.value = { ...mine.value, ornament: saved };
      // A later re-hang keeps the card as it is now.
      draft.border = saved.border;
    }
    return saveError;
  };

  const toggleHeart = async (id: string) => {
    if (hearting.has(id)) {
      return;
    }
    hearting.add(id);
    try {
      const result = await run(() => api.heart(id));
      if (result) {
        const ornament = ornaments.get(id);
        if (ornament) {
          ornaments.set(id, { ...ornament, hearts: result.hearts });
        }
        const next = new Set(hearted.value);
        if (result.hearted) {
          next.add(id);
        } else {
          next.delete(id);
        }
        hearted.value = next;
      }
    } finally {
      hearting.delete(id);
    }
  };

  /** Who gave an ornament a heart, fetched on demand; kept while its count stays the same. */
  const giversCache = new Map<string, { hearts: number; users: Promise<HeartGiver[]> }>();
  const heartGivers = (id: string): Promise<HeartGiver[]> => {
    const hearts = ornaments.get(id)?.hearts ?? 0;
    const cached = giversCache.get(id);
    if (cached?.hearts === hearts) {
      return cached.users;
    }
    const users = api.hearts(id).then((result) => result.users ?? []);
    users.catch(() => giversCache.delete(id));
    giversCache.set(id, { hearts, users });
    return users;
  };

  const toggleGreetingHidden = async (id: string) => {
    const saved = await run(() => api.hideGreeting(id));
    if (saved) {
      ornaments.set(saved.id, saved);
    }
  };

  const carry = (rest: { x: number; y: number }) => {
    if (!switchingAlias) {
      void channel.whisperCarry({ ...draft, user: hand.value, x: rest.x, y: rest.y });
    }
  };
  const dropCarry = () => {
    if (!switchingAlias) {
      channel.whisperDrop(hand.value.id);
    }
  };
  const poke = (id: string, direction: number) => {
    if (!switchingAlias) {
      channel.whisperPoke(id, direction, hand.value.id, asTurtle.value);
    }
  };

  /** Saved like the other switches; rejoining the presence channel swaps your watcher avatar too. */
  const setAsTurtle = async (on: boolean) => {
    if (switchingAlias || on === asTurtle.value) {
      return;
    }
    dropCarry();
    // The current subscription still carries the previous signed identity.
    switchingAlias = true;
    try {
      const result = await apiRequest(route('api.v1.admin.user-preferences.update'), {
        method: 'PATCH',
        body: { season_tree_alias: on },
      });
      if (!result.ok) {
        return;
      }
      asTurtle.value = on;
      if (!locked.value) {
        channel.disconnect();
        await channel.connect(on);
      }
    } finally {
      switchingAlias = false;
    }
  };

  let lockTimer: ReturnType<typeof setTimeout> | null = null;
  let watchingVisibility = false;

  const clearLockTimer = () => {
    if (lockTimer !== null) {
      clearTimeout(lockTimer);
      lockTimer = null;
    }
  };

  const clearAliasTimers = () => {
    for (const timer of aliasTimers.values()) {
      clearTimeout(timer);
    }
    aliasTimers.clear();
  };

  const teardownLockWatch = () => {
    clearLockTimer();
    if (watchingVisibility && typeof document !== 'undefined') {
      document.removeEventListener('visibilitychange', onVisibilityChange);
      watchingVisibility = false;
    }
  };

  const lockNow = () => {
    lockPassed.value = true;
    teardownLockWatch();
    clearAliasTimers();
    carried.clear();
    channel.disconnect();
  };

  const armLockTimer = () => {
    clearLockTimer();
    if (locked.value || lockTime.value === null) {
      return;
    }
    const remaining = lockTime.value - Date.now();
    if (remaining <= 0) {
      lockNow();
      return;
    }
    lockTimer = setTimeout(armLockTimer, Math.min(remaining, MAX_TIMEOUT_MS));
  };

  const onVisibilityChange = () => {
    if (typeof document !== 'undefined' && document.visibilityState === 'visible') {
      armLockTimer();
    }
  };

  watch(
    () => props.locked,
    (isLocked) => {
      if (isLocked && !lockPassed.value) {
        lockNow();
      }
    },
  );

  const list = computed(() => [...ornaments.values()]);
  /** Every hanging, newest first; the greeting rides along when there is one. */
  const timeline = computed(() =>
    [...list.value].sort((a, b) => b.hung_at.localeCompare(a.hung_at)),
  );

  onMounted(() => {
    if (locked.value) {
      return;
    }
    if (lockTime.value !== null) {
      if (lockTime.value <= Date.now()) {
        lockNow();
        return;
      }
      if (typeof document !== 'undefined') {
        document.addEventListener('visibilitychange', onVisibilityChange);
        watchingVisibility = true;
      }
      armLockTimer();
    }
    void channel.connect(asTurtle.value);
  });

  onBeforeUnmount(() => {
    teardownLockWatch();
    clearAliasTimers();
  });

  return {
    locked,
    ornaments: list,
    timeline,
    fresh,
    hearted,
    mine,
    advent,
    revealedEmblems,
    draft,
    carried,
    error,
    calendarError,
    busy,
    pokes,
    members: channel.members,
    asTurtle,
    setAsTurtle,
    hang,
    greet,
    openDoor,
    toggleHeart,
    heartGivers,
    toggleGreetingHidden,
    carry,
    dropCarry,
    poke,
  };
}
