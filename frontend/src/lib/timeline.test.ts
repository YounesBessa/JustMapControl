import { describe, expect, it } from "vitest";
import { formatDuration, formatThousands, kdaRatio } from "./format";
import { eventTeam, eventsAt, monsterName, teamOf, toPercent } from "./timeline";
import type { Frame } from "./types";

const frames: Frame[] = [
  { timestamp: 0, events: [{ type: "PAUSE_END", timestamp: 0 }] },
  {
    timestamp: 60000,
    events: [
      { type: "CHAMPION_KILL", timestamp: 45000, killerId: 2, victimId: 7, position: { x: 7500, y: 7500 } },
      { type: "ITEM_PURCHASED", timestamp: 50000 },
    ],
  },
  {
    timestamp: 120000,
    events: [
      { type: "ELITE_MONSTER_KILL", timestamp: 110000, killerId: 8, killerTeamId: 200, monsterType: "DRAGON", monsterSubType: "AIR_DRAGON" },
      { type: "BUILDING_KILL", timestamp: 115000, killerId: 0, teamId: 100 },
    ],
  },
];

describe("timeline helpers", () => {
  it("keeps the kills, monsters and towers of one frame, or of the whole game at the last position", () => {
    expect(eventsAt(frames, 0)).toEqual([]);
    expect(eventsAt(frames, 1).map((e) => e.type)).toEqual(["CHAMPION_KILL"]);
    expect(eventsAt(frames, 2)).toHaveLength(3);
  });

  it("credits events to the right team", () => {
    expect(teamOf(5)).toBe(100);
    expect(teamOf(6)).toBe(200);
    expect(eventTeam(frames[1].events[0])).toBe(100);
    expect(eventTeam(frames[2].events[0])).toBe(200);
    expect(eventTeam(frames[2].events[1])).toBe(200); // a blue tower falls: point for red
    expect(monsterName(frames[2].events[0])).toBe("AIR_DRAGON");
  });

  it("maps game coordinates to percentages", () => {
    expect(toPercent(7500)).toBe(50);
    expect(toPercent(-10)).toBe(0);
    expect(toPercent(16000)).toBe(100);
  });
});

describe("formatting", () => {
  it("formats durations, gold and KDA", () => {
    expect(formatDuration(1530)).toBe("25:30");
    expect(formatDuration(65)).toBe("1:05");
    expect(formatThousands(12345)).toBe("12,3k");
    expect(formatThousands(950)).toBe("950");
    expect(kdaRatio(5, 2, 3)).toBe("4,00");
    expect(kdaRatio(5, 0, 3)).toBe("Parfait");
  });
});
