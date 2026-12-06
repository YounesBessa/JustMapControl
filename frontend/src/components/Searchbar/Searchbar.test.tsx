import { cleanup, fireEvent, render, screen } from "@testing-library/react";
import { AxiosError, AxiosHeaders } from "axios";
import { MemoryRouter } from "react-router";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import * as api from "../../lib/api";
import Searchbar from ".";

vi.mock("../../lib/api", async (importOriginal) => ({
  ...(await importOriginal<typeof import("../../lib/api")>()),
  getStatus: vi.fn(),
  getAccount: vi.fn(),
  getMatches: vi.fn(),
}));

const notFound = () =>
  new AxiosError("Not found", "ERR_BAD_REQUEST", undefined, undefined, {
    status: 404,
    statusText: "Not Found",
    data: {},
    headers: {},
    config: { headers: new AxiosHeaders() },
  });

const renderAt = (url: string) =>
  render(
    <MemoryRouter initialEntries={[url]}>
      <Searchbar />
    </MemoryRouter>,
  );

describe("Searchbar", () => {
  beforeEach(() => {
    vi.stubGlobal("fetch", vi.fn().mockRejectedValue(new Error("offline"))); // Data Dragon
    vi.mocked(api.getStatus).mockResolvedValue({
      demo: true,
      demoPlayers: [{ riotId: "MapControl#DEMO", region: "euw1" }],
    });
  });
  afterEach(() => {
    cleanup();
    vi.unstubAllGlobals();
  });

  it("shows a loading indicator, then a message for an unknown Riot ID", async () => {
    vi.mocked(api.getAccount).mockRejectedValue(notFound());
    renderAt("/?riotId=Nobody%23EUW&region=euw1");

    expect(screen.getByRole("status").textContent).toContain("Recherche du joueur");
    expect(await screen.findByText(/Joueur introuvable/)).toBeTruthy();
    expect(api.getAccount).toHaveBeenCalledWith("Nobody#EUW", "euw1");
    expect(screen.queryByRole("status")).toBeNull();
  });

  it("offers the demo players and lists the matches of the one clicked", async () => {
    vi.mocked(api.getAccount).mockResolvedValue({
      puuid: "p1",
      name: "MapControl#DEMO",
      region: "euw1",
      profileIconId: 29,
      summonerLevel: 412,
    });
    vi.mocked(api.getMatches).mockResolvedValue([
      { idMatch: "EUW1_1", championName: "LeeSin", champLevel: 16, win: true, timePlayed: 1830, kills: 7, deaths: 2, assists: 9 },
    ]);
    renderAt("/");

    expect(screen.getByText(/Retrouve une partie/)).toBeTruthy();
    fireEvent.click(await screen.findByRole("button", { name: "MapControl#DEMO" }));

    expect(await screen.findByRole("heading", { name: "MapControl#DEMO" })).toBeTruthy();
    expect(await screen.findByText("Victoire")).toBeTruthy();
    expect(screen.getByRole("link").getAttribute("href")).toBe("/match/EUW1_1/p1");
    expect(screen.getByText("30:30")).toBeTruthy();
  });
});
