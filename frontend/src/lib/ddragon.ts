// Riot's Data Dragon CDN: champion, item, summoner spell and profile icon images.
// The latest game version is read from versions.json once a day and kept in localStorage,
// so new champions and items always have an image.

const CDN = "https://ddragon.leagueoflegends.com";
export const VERSIONS_URL = CDN + "/api/versions.json";
/** Used until versions.json answers (or if it can't be reached). */
export const FALLBACK_VERSION = "16.23.1";
const STORAGE_KEY = "jmc.ddragonVersion";
const MAX_AGE_MS = 24 * 60 * 60 * 1000;

type Stored = { version: string; fetchedAt: number };

let pending: Promise<string> | null = null;

function readStored(): Stored | null {
  try {
    const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? "null") as Stored | null;
    return stored && typeof stored.version === "string" ? stored : null;
  } catch {
    return null;
  }
}

/** Version known right now without a request: the cached one, or the fallback. */
export function cachedVersion(): string {
  return readStored()?.version ?? FALLBACK_VERSION;
}

/** Latest Data Dragon version, fetched at most once a day. */
export function latestVersion(now: number = Date.now()): Promise<string> {
  const stored = readStored();
  if (stored && now - stored.fetchedAt < MAX_AGE_MS) {
    return Promise.resolve(stored.version);
  }
  pending ??= fetch(VERSIONS_URL)
    .then((response) => {
      if (!response.ok) throw new Error("HTTP " + response.status);
      return response.json() as Promise<string[]>;
    })
    .then((versions) => {
      const version = versions[0];
      localStorage.setItem(STORAGE_KEY, JSON.stringify({ version, fetchedAt: now }));
      return version;
    })
    .catch(() => stored?.version ?? FALLBACK_VERSION)
    .finally(() => {
      pending = null;
    });
  return pending;
}

// A few match-v5 champion names differ from the Data Dragon ids.
const CHAMPION_IDS: Record<string, string> = { FiddleSticks: "Fiddlesticks" };

export const championIcon = (version: string, championName: string) =>
  `${CDN}/cdn/${version}/img/champion/${CHAMPION_IDS[championName] ?? championName}.png`;

export const itemIcon = (version: string, itemId: number) => `${CDN}/cdn/${version}/img/item/${itemId}.png`;

export const profileIcon = (version: string, iconId: number) =>
  `${CDN}/cdn/${version}/img/profileicon/${iconId}.png`;

/** Summoner spell ids (match-v5 summoner1Id / summoner2Id) => Data Dragon image name. */
const SPELLS: Record<number, string> = {
  1: "SummonerBoost",
  3: "SummonerExhaust",
  4: "SummonerFlash",
  6: "SummonerHaste",
  7: "SummonerHeal",
  11: "SummonerSmite",
  12: "SummonerTeleport",
  13: "SummonerMana",
  14: "SummonerDot",
  21: "SummonerBarrier",
  30: "SummonerPoroRecall",
  31: "SummonerPoroThrow",
  32: "SummonerSnowball",
  39: "SummonerSnowURFSnowball_Mark",
};

export const spellIcon = (version: string, spellId: number): string | undefined =>
  SPELLS[spellId] ? `${CDN}/cdn/${version}/img/spell/${SPELLS[spellId]}.png` : undefined;
