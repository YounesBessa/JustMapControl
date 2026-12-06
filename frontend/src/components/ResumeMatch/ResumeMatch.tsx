import React from "react";
import { Link } from "react-router";
import { errorMessage, getMatches } from "../../lib/api";
import { championIcon } from "../../lib/ddragon";
import { formatDuration, kdaRatio } from "../../lib/format";
import type { MatchSummary } from "../../lib/types";
import { useDdragonVersion } from "../../lib/useDdragonVersion";
import Spinner from "../Spinner";
import "./ResumeMatch.css";

/** Match history of a player: one card per game, linking to the match page. */
const ResumeMatch = ({ puuid }: { puuid: string }) => {
  const [matches, setMatches] = React.useState<MatchSummary[] | null>(null);
  const [error, setError] = React.useState<string | null>(null);
  const version = useDdragonVersion();

  React.useEffect(() => {
    let active = true;
    getMatches(puuid)
      .then((list) => active && setMatches(list))
      .catch((e) => active && setError(errorMessage(e, "Joueur inconnu.")));
    return () => {
      active = false;
    };
  }, [puuid]);

  if (error) return <p className="message error">{error}</p>;
  if (!matches) return <Spinner label="Chargement des parties…" />;
  if (matches.length === 0) return <p className="message">Aucune partie récente.</p>;

  return (
    <ul className="lastGame">
      {matches.map((match) => (
        <li key={match.idMatch}>
          <Link to={`/match/${match.idMatch}/${puuid}`} className={"MatchCard " + (match.win ? "win" : "loss")}>
            <div className="MatchResult">
              <strong>{match.win ? "Victoire" : "Défaite"}</strong>
              <span className="muted">{formatDuration(match.timePlayed)}</span>
            </div>
            <div className="MatchChampion">
              <img src={championIcon(version, match.championName)} alt={match.championName} width={48} height={48} />
              <span className="ChampLevel">{match.champLevel}</span>
            </div>
            <div className="MatchKda">
              <span>
                {match.kills} / <span className="red">{match.deaths}</span> / {match.assists}
              </span>
              <span className="muted">{kdaRatio(match.kills, match.deaths, match.assists)} KDA</span>
            </div>
            <span className="MatchOpen" aria-hidden="true">
              Voir la partie →
            </span>
          </Link>
        </li>
      ))}
    </ul>
  );
};

export default ResumeMatch;
