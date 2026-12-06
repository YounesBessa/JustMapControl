import { cleanup, fireEvent, render, screen, within } from "@testing-library/react";
import { afterEach, describe, expect, it } from "vitest";
import type { Frame, Participant } from "../../lib/types";
import Map from ".";

const participant = (id: number, championName: string): Participant => ({
  participantId: id,
  puuid: "p" + id,
  summonerName: "Player" + id + "#EUW",
  teamId: id <= 5 ? 100 : 200,
  championName,
  champLevel: 10,
  kills: 0,
  deaths: 0,
  assists: 0,
  goldEarned: 5000,
  totalDamageDealt: 10000,
  totalMinionsKilled: 50,
  summoner1Id: 4,
  summoner2Id: 14,
  win: id <= 5,
  item0: 0,
  item1: 0,
  item2: 0,
  item3: 0,
  item4: 0,
  item5: 0,
  item6: 3340,
});

const participants = ["Garen", "LeeSin", "Ahri", "Jinx", "Thresh", "Darius", "Vi", "Syndra", "Caitlyn", "Leona"].map(
  (name, i) => participant(i + 1, name),
);

const positions = Object.fromEntries(
  participants.map((p) => [String(p.participantId), { participantId: p.participantId!, position: { x: 7000, y: 7000 } }]),
);

const frames: Frame[] = [
  { timestamp: 0, events: [], participantFrames: positions },
  {
    timestamp: 60000,
    participantFrames: positions,
    events: [{ type: "CHAMPION_KILL", timestamp: 50000, killerId: 2, victimId: 7, position: { x: 4000, y: 9000 } }],
  },
  {
    timestamp: 90000,
    participantFrames: positions,
    events: [
      { type: "ELITE_MONSTER_KILL", timestamp: 80000, killerId: 7, killerTeamId: 200, monsterType: "BARON_NASHOR", position: { x: 5000, y: 10400 } },
    ],
  },
];

describe("Map", () => {
  afterEach(cleanup);

  it("replays one minute at a time, and the whole game at the last position", () => {
    const { container } = render(<Map frames={frames} participants={participants} version="16.23.1" puuid="p2" />);

    // First frame: ten champions on the map, no event yet.
    expect(container.querySelectorAll(".ChampionToken")).toHaveLength(10);
    expect(container.querySelector(".ChampionToken.me")?.getAttribute("alt")).toBe("LeeSin");
    expect(screen.getByText(/Aucun combat/)).toBeTruthy();

    fireEvent.change(screen.getByLabelText("Minute de la partie"), { target: { value: "1" } });
    const feed = screen.getByRole("list");
    expect(within(feed).getAllByRole("listitem")).toHaveLength(1);
    expect(feed.textContent).toContain("Player2 (LeeSin) élimine Player7 (Vi)");
    expect(container.querySelectorAll(".Beacon")).toHaveLength(1);

    // Hovering a kill-feed entry highlights its dot on the map.
    fireEvent.mouseEnter(within(feed).getByRole("listitem"));
    expect(container.querySelector(".Beacon.active")).not.toBeNull();

    fireEvent.change(screen.getByLabelText("Minute de la partie"), { target: { value: "2" } });
    expect(screen.getByText("Toute la partie")).toBeTruthy();
    expect(within(screen.getByRole("list")).getAllByRole("listitem")).toHaveLength(2);
    expect(container.querySelectorAll(".ChampionToken")).toHaveLength(0);
  });
});
