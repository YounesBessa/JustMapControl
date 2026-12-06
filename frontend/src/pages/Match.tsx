import React from "react";
import { Link, useNavigate, useParams } from "react-router";
import Footer from "../components/Footer";
import Header from "../components/Header";
import Map from "../components/map";
import ScoreBoard from "../components/scoreboard";
import Spinner from "../components/Spinner";
import { errorMessage, getMatch, getTimeline } from "../lib/api";
import { formatDuration } from "../lib/format";
import type { MatchInfo, TimelineInfo } from "../lib/types";
import { useDdragonVersion } from "../lib/useDdragonVersion";
import "./Match.css";

type State =
  | { state: "loading" }
  | { state: "error"; message: string }
  | { state: "ready"; match: MatchInfo; timeline: TimelineInfo };

/** Match page: map replay and scoreboard, both fed by one request each. */
const MatchPage: React.FC = () => {
  const { number = "", puuid = "" } = useParams();
  const key = number + "/" + puuid;
  // Last response, tagged with the match it belongs to: another match shows "loading" until it arrives.
  const [loaded, setLoaded] = React.useState<{ key: string; data: State } | null>(null);
  const data: State = loaded?.key === key ? loaded.data : { state: "loading" };
  const version = useDdragonVersion();
  const navigate = useNavigate();

  React.useEffect(() => {
    let active = true;
    Promise.all([getMatch(number, puuid), getTimeline(number)])
      .then(([match, timeline]) => {
        if (!active) return;
        setLoaded({
          key,
          data: match ? { state: "ready", match, timeline } : { state: "error", message: "Partie introuvable." },
        });
      })
      .catch((error) => {
        if (active) setLoaded({ key, data: { state: "error", message: errorMessage(error, "Partie introuvable.") } });
      });
    return () => {
      active = false;
    };
  }, [number, puuid, key]);

  const me = data.state === "ready" ? data.match.participants.find((p) => p.puuid === puuid) : undefined;

  return (
    <>
      <Header />
      <main>
        <div className="MatchHeader">
          <button type="button" className="BackLink" onClick={() => (window.history.length > 1 ? navigate(-1) : navigate("/"))}>
            ← Retour
          </button>
          {data.state === "ready" && (
            <p className="MatchMeta">
              {me && (
                <strong className={me.win ? "blue" : "red"}>
                  {me.win ? "Victoire" : "Défaite"} de {me.summonerName.split("#")[0]} ({me.championName})
                </strong>
              )}
              <span className="muted">
                {" "}
                · {formatDuration(data.match.gameDuration)} · {number}
              </span>
            </p>
          )}
        </div>
        {data.state === "loading" && <Spinner label="Chargement de la partie…" />}
        {data.state === "error" && (
          <p className="message error">
            {data.message} <Link to="/">Nouvelle recherche</Link>
          </p>
        )}
        {data.state === "ready" && (
          <>
            <Map frames={data.timeline.frames} participants={data.match.participants} version={version} puuid={puuid} />
            <ScoreBoard match={data.match} version={version} puuid={puuid} />
          </>
        )}
      </main>
      <Footer />
    </>
  );
};

export default MatchPage;
