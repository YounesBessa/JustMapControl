import type { Frame, TimelineEvent } from "./types";

/** Events shown on the map and in the kill feed. */
const SHOWN = new Set(["CHAMPION_KILL", "ELITE_MONSTER_KILL", "BUILDING_KILL"]);

/** Team (100 blue, 200 red) of a participant: 1-5 are blue, 6-10 red. */
export const teamOf = (participantId: number) => (participantId >= 1 && participantId <= 5 ? 100 : 200);

/** Team credited with an event. */
export function eventTeam(event: TimelineEvent): number {
  if (event.killerTeamId) return event.killerTeamId;
  if (event.type === "BUILDING_KILL" && event.teamId) return 300 - event.teamId; // teamId owns the tower
  return teamOf(event.killerId ?? 0);
}

/**
 * Events of one slider position. The last position shows every event of the game,
 * the other positions the events of a single frame (one minute).
 */
export function eventsAt(frames: Frame[], index: number): TimelineEvent[] {
  const all = index >= frames.length - 1;
  const events = all ? frames.flatMap((frame) => frame.events) : (frames[index]?.events ?? []);
  return events.filter((event) => SHOWN.has(event.type));
}

/** Map coordinate (0-15000, origin bottom-left) as a CSS percentage. */
export const toPercent = (value: number) => Math.min(100, Math.max(0, (value / 15000) * 100));

/** Name of an elite monster, matching the images in public/images. */
export const monsterName = (event: TimelineEvent) =>
  event.monsterType === "DRAGON" ? (event.monsterSubType ?? "FIRE_DRAGON") : (event.monsterType ?? "");

const MONSTER_LABELS: Record<string, string> = {
  BARON_NASHOR: "Baron Nashor",
  RIFTHERALD: "Héraut de la Faille",
  ELDER_DRAGON: "Dragon ancestral",
  FIRE_DRAGON: "Dragon infernal",
  WATER_DRAGON: "Dragon océanique",
  EARTH_DRAGON: "Dragon des montagnes",
  AIR_DRAGON: "Dragon des nuages",
  HEXTECH_DRAGON: "Dragon hextech",
  CHEMTECH_DRAGON: "Dragon chemtech",
};

export const monsterLabel = (name: string) => MONSTER_LABELS[name] ?? name;

/** Elite monsters that have an icon in public/images. */
export const hasMonsterIcon = (name: string) => name in MONSTER_LABELS;
