import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { cachedVersion, championIcon, FALLBACK_VERSION, latestVersion, spellIcon, VERSIONS_URL } from "./ddragon";

describe("Data Dragon version", () => {
  beforeEach(() => localStorage.clear());
  afterEach(() => vi.unstubAllGlobals());

  it("fetches the latest version once and caches it for a day", async () => {
    const fetchMock = vi.fn().mockResolvedValue(new Response(JSON.stringify(["16.24.1", "16.23.1"])));
    vi.stubGlobal("fetch", fetchMock);

    expect(cachedVersion()).toBe(FALLBACK_VERSION);
    await expect(latestVersion(1_000)).resolves.toBe("16.24.1");
    await expect(latestVersion(2_000)).resolves.toBe("16.24.1");
    expect(fetchMock).toHaveBeenCalledTimes(1);
    expect(fetchMock).toHaveBeenCalledWith(VERSIONS_URL);
    expect(cachedVersion()).toBe("16.24.1");

    // A day later, it is fetched again.
    fetchMock.mockResolvedValue(new Response(JSON.stringify(["16.25.1"])));
    await expect(latestVersion(1_000 + 25 * 3600 * 1000)).resolves.toBe("16.25.1");
    expect(fetchMock).toHaveBeenCalledTimes(2);
  });

  it("falls back to the cached or default version when versions.json is unreachable", async () => {
    vi.stubGlobal("fetch", vi.fn().mockRejectedValue(new TypeError("offline")));
    await expect(latestVersion()).resolves.toBe(FALLBACK_VERSION);
  });
});

describe("image URLs", () => {
  it("builds champion and spell URLs for a version", () => {
    expect(championIcon("16.23.1", "LeeSin")).toBe(
      "https://ddragon.leagueoflegends.com/cdn/16.23.1/img/champion/LeeSin.png",
    );
    expect(championIcon("16.23.1", "FiddleSticks")).toContain("/Fiddlesticks.png");
    expect(spellIcon("16.23.1", 4)).toContain("/img/spell/SummonerFlash.png");
    expect(spellIcon("16.23.1", 9999)).toBeUndefined();
  });
});
