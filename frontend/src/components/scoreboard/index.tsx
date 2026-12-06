import { formatThousands } from "../../lib/format";
import type { MatchInfo, Team } from "../../lib/types";
import Champscore from "../champscore";
import "./index.css";

type ScoreBoardProps = { match: MatchInfo; version: string; puuid?: string };

const TowerIcon = () => (
  <svg viewBox="0 0 24 24" aria-hidden="true">
    <path d="M6 3h3v2h2V3h2v2h2V3h3v6l-2 2v8h2v2H6v-2h2v-8L6 9z" fill="currentColor" />
  </svg>
);

/** A blue-versus-red bar with both totals. */
const VersusBar = ({ label, blue, red }: { label: string; blue: number; red: number }) => {
  const total = blue + red;
  const bluePart = total > 0 ? (blue / total) * 100 : 50;
  return (
    <div className="VersusBar">
      <span className="VersusLabel">{label}</span>
      <div className="VersusTrack">
        <span className="blueBar" style={{ width: bluePart + "%" }}>
          {formatThousands(blue)}
        </span>
        <span className="redBar" style={{ width: 100 - bluePart + "%" }}>
          {formatThousands(red)}
        </span>
      </div>
    </div>
  );
};

const Objectives = ({ team }: { team: Team }) => (
  <ul className={"teamObjectives " + (team.teamId === 100 ? "blue" : "red")}>
    <li title="Barons">
      <img src="/images/BARON_NASHOR.png" alt="Barons" />
      {team.objectives.baron.kills}
    </li>
    <li title="Dragons">
      <img src="/images/FIRE_DRAGON.png" alt="Dragons" />
      {team.objectives.dragon.kills}
    </li>
    {team.objectives.riftHerald && (
      <li title="Hérauts">
        <img src="/images/RIFTHERALD.png" alt="Hérauts" />
        {team.objectives.riftHerald.kills}
      </li>
    )}
    <li title="Tours">
      <TowerIcon />
      {team.objectives.tower.kills}
    </li>
  </ul>
);

/** Team totals, objectives and one row per player. */
const ScoreBoard = ({ match, version, puuid }: ScoreBoardProps) => {
  const teams = [100, 200].map((teamId) => ({
    team: match.teams.find((t) => t.teamId === teamId),
    players: match.participants.filter((p) => p.teamId === teamId),
  }));
  const gold = teams.map(({ players }) => players.reduce((sum, p) => sum + p.goldEarned, 0));
  const kills = teams.map(({ players }) => players.reduce((sum, p) => sum + p.kills, 0));
  const maxDamage = Math.max(...match.participants.map((p) => p.totalDamageDealtToChampions ?? p.totalDamageDealt));

  return (
    <section className="ScoreBoard">
      <div className="middleInfo card">
        {teams[0].team && <Objectives team={teams[0].team} />}
        <div className="totBars">
          <VersusBar label="Éliminations" blue={kills[0]} red={kills[1]} />
          <VersusBar label="Or total" blue={gold[0]} red={gold[1]} />
        </div>
        {teams[1].team && <Objectives team={teams[1].team} />}
      </div>

      {teams.map(({ team, players }, index) => (
        <div className={"TeamTable card " + (index === 0 ? "blueTeam" : "redTeam")} key={index}>
          <h3 className="TeamTitle">
            <span className={index === 0 ? "blue" : "red"}>Équipe {index === 0 ? "bleue" : "rouge"}</span>
            {team && <span className={team.win ? "Win" : "Loss"}>{team.win ? "Victoire" : "Défaite"}</span>}
          </h3>
          <div className="container-score ScoreHeader muted" aria-hidden="true">
            <span>Joueur</span>
            <span>KDA</span>
            <span>Dégâts aux champions · CS · Or</span>
            <span>Objets</span>
          </div>
          {players.map((participant) => (
            <Champscore
              participant={participant}
              version={version}
              maxDamage={maxDamage}
              highlighted={participant.puuid === puuid}
              key={participant.puuid}
            />
          ))}
        </div>
      ))}
    </section>
  );
};

export default ScoreBoard;
