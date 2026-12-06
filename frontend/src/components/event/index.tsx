import kill from "../../images/kill.png";
import { championIcon } from "../../lib/ddragon";
import { formatTimestamp } from "../../lib/format";
import { eventTeam, hasMonsterIcon, monsterLabel, monsterName } from "../../lib/timeline";
import type { Participant, TimelineEvent } from "../../lib/types";
import "./index.css";

type EventProps = {
  event: TimelineEvent;
  participants: Participant[];
  version: string;
  active: boolean;
  onHover: (hovered: boolean) => void;
};

const TowerIcon = () => (
  <svg className="TowerIcon" viewBox="0 0 24 24" aria-hidden="true">
    <path d="M6 3h3v2h2V3h2v2h2V3h3v6l-2 2v8h2v2H6v-2h2v-8L6 9z" fill="currentColor" />
  </svg>
);

/** Display name of a participant: "Riot ID (Champion)". */
export const playerLabel = (participant?: Participant) =>
  participant ? `${participant.summonerName.split("#")[0]} (${participant.championName})` : "Sbire / tour";

/** One entry of the kill feed: champion kill, elite monster or tower. */
const Event = ({ event, participants, version, active, onHover }: EventProps) => {
  const team = eventTeam(event);
  const killer = participants[(event.killerId ?? 0) - 1];

  let target;
  let description;
  if (event.type === "CHAMPION_KILL") {
    const victim = participants[(event.victimId ?? 0) - 1];
    target = victim && (
      <img src={championIcon(version, victim.championName)} alt={victim.championName} width={36} height={36} />
    );
    description = (
      <>
        <strong>{playerLabel(killer)}</strong> élimine <strong>{playerLabel(victim)}</strong>
      </>
    );
  } else if (event.type === "ELITE_MONSTER_KILL") {
    const monster = monsterName(event);
    target = hasMonsterIcon(monster) && <img src={`/images/${monster}.png`} alt={monster} width={36} height={36} />;
    description = (
      <>
        <strong>{playerLabel(killer)}</strong> tue <strong>{monsterLabel(monster)}</strong>
      </>
    );
  } else {
    target = <TowerIcon />;
    description = (
      <>
        Tour détruite par l’équipe <strong>{team === 100 ? "bleue" : "rouge"}</strong>
      </>
    );
  }

  return (
    <li
      className={`event ${team === 100 ? "team-blue" : "team-red"}${active ? " active" : ""}`}
      onMouseEnter={() => onHover(true)}
      onMouseLeave={() => onHover(false)}
    >
      <span className="EventTime">{formatTimestamp(event.timestamp)}</span>
      <span className="EventIcons">
        {killer ? (
          <img src={championIcon(version, killer.championName)} alt={killer.championName} width={36} height={36} />
        ) : (
          <span className="EventPlaceholder" />
        )}
        <img className="KillIcon" src={kill} alt="" width={18} height={18} />
        {target}
      </span>
      <span className="EventText">{description}</span>
    </li>
  );
};

export default Event;
