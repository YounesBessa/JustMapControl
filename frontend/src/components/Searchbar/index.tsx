import React, { useEffect, useState } from "react";
import { useSearchParams } from "react-router";
import { errorMessage, getAccount, getStatus } from "../../lib/api";
import { profileIcon } from "../../lib/ddragon";
import type { Account, Status } from "../../lib/types";
import { useDdragonVersion } from "../../lib/useDdragonVersion";
import ResumeMatch from "../ResumeMatch/ResumeMatch";
import Spinner from "../Spinner";
import "./index.css";

export const REGIONS: [string, string][] = [
  ["euw1", "EUW"],
  ["eun1", "EUNE"],
  ["na1", "NA"],
  ["kr", "KR"],
  ["jp1", "JP"],
  ["br1", "BR"],
  ["la1", "LAN"],
  ["la2", "LAS"],
  ["oc1", "OCE"],
  ["tr1", "TR"],
  ["ru", "RU"],
];

type Search =
  | { state: "idle" }
  | { state: "loading" }
  | { state: "error"; message: string }
  | { state: "found"; account: Account };

const Searchbar: React.FC = () => {
  // The search lives in the URL (?riotId=...&region=...), so "back" from a match keeps it.
  const [params, setParams] = useSearchParams();
  const riotId = params.get("riotId") ?? "";
  const region = params.get("region") ?? "euw1";

  const [input, setInput] = useState(riotId);
  const [regionInput, setRegionInput] = useState(region);
  // Result of the last lookup, tagged with the search it answers.
  const [result, setResult] = useState<{ key: string; search: Search } | null>(null);
  const [status, setStatus] = useState<Status | null>(null);
  const version = useDdragonVersion();

  const key = riotId + "|" + region;
  const search: Search =
    riotId === "" ? { state: "idle" } : result?.key === key ? result.search : { state: "loading" };

  useEffect(() => {
    getStatus()
      .then(setStatus)
      .catch(() => setStatus(null));
  }, []);

  useEffect(() => {
    if (riotId === "") return;
    let active = true;
    const notFound = "Joueur introuvable : vérifie le Riot ID (Nom#TAG) et la région.";
    getAccount(riotId, region)
      .then((account) => {
        if (active) {
          setResult({
            key,
            search: account ? { state: "found", account } : { state: "error", message: notFound },
          });
        }
      })
      .catch((error) => {
        if (active) setResult({ key, search: { state: "error", message: errorMessage(error, notFound) } });
      });
    return () => {
      active = false;
    };
  }, [riotId, region, key]);

  const searchFor = (id: string, platform: string) => {
    if (id.trim() === "") return;
    setInput(id.trim());
    setRegionInput(platform);
    setParams({ riotId: id.trim(), region: platform });
  };

  const handleSubmit = (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    searchFor(input, regionInput);
  };

  return (
    <div className="wrapper">
      <form className="Searchbar card" onSubmit={handleSubmit} role="search">
        <label className="visually-hidden" htmlFor="regions">
          Région
        </label>
        <select
          id="regions"
          className="region-select"
          value={regionInput}
          onChange={(event) => setRegionInput(event.target.value)}
        >
          {REGIONS.map(([value, label]) => (
            <option value={value} key={value}>
              {label}
            </option>
          ))}
        </select>
        <label className="visually-hidden" htmlFor="pseudo">
          Riot ID
        </label>
        <input
          id="pseudo"
          type="text"
          className="SearchTerm"
          placeholder="Riot ID, par ex. Nom#TAG"
          autoComplete="off"
          value={input}
          onChange={(event) => setInput(event.target.value)}
        />
        <button type="submit" className="SearchButton" disabled={search.state === "loading"}>
          Rechercher
        </button>
      </form>

      {status?.demo && (
        <div className="DemoHint">
          <strong>Mode démo</strong> : données enregistrées, sans appel à Riot. Essaie
          {status.demoPlayers.map((player) => (
            <button
              type="button"
              className="DemoChip"
              key={player.riotId}
              onClick={() => searchFor(player.riotId, player.region)}
            >
              {player.riotId}
            </button>
          ))}
        </div>
      )}

      {search.state === "loading" && <Spinner label="Recherche du joueur…" />}
      {search.state === "error" && <p className="message error">{search.message}</p>}
      {search.state === "idle" && (
        <section className="EmptyState">
          <h2>Retrouve une partie et rejoue-la minute par minute</h2>
          <ul>
            <li>Cherche un joueur avec son Riot ID et sa région.</li>
            <li>Choisis une de ses 20 dernières parties.</li>
            <li>Suis les combats, dragons, barons et tours sur la carte, et compare les deux équipes.</li>
          </ul>
        </section>
      )}
      {search.state === "found" && (
        <>
          <div className="PlayerCard card">
            <img
              className="PlayerIcon"
              src={profileIcon(version, search.account.profileIconId)}
              alt=""
              width={56}
              height={56}
            />
            <div>
              <h2 className="PlayerName">{search.account.name}</h2>
              <p className="muted">
                Niveau {search.account.summonerLevel} · {search.account.region.toUpperCase()}
              </p>
            </div>
          </div>
          <ResumeMatch puuid={search.account.puuid} key={search.account.puuid} />
        </>
      )}
    </div>
  );
};

export default Searchbar;
