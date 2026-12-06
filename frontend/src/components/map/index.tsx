import React from "react";
import { championIcon } from "../../lib/ddragon";
import { formatTimestamp } from "../../lib/format";
import { eventTeam, eventsAt, monsterLabel, monsterName, teamOf, toPercent } from "../../lib/timeline";
import type { Frame, Participant } from "../../lib/types";
import Beacon from "../beacon";
import Event, { playerLabel } from "../event";
import "./index.css";

type MapProps = {
  frames: Frame[];
  participants: Participant[];
  version: string;
  /** Player whose match history was opened, highlighted on the map. */
  puuid?: string;
  initialFrame?: number;
};

const PLAY_INTERVAL_MS = 900;

/**
 * Timeline replay: a slider moves through the frames (one per minute). The map shows where each
 * champion was at that minute and the events of the minute; the last position shows every event.
 */
const Map = ({ frames, participants, version, puuid, initialFrame = 0 }: MapProps) => {
  const maxFrame = Math.max(frames.length - 1, 0);
  const [frame, setFrame] = React.useState(Math.min(initialFrame, maxFrame));
  const [playing, setPlaying] = React.useState(false);
  const [hovered, setHovered] = React.useState<number | null>(null);

  React.useEffect(() => {
    if (!playing) return;
    const timer = window.setInterval(() => {
      setFrame((current) => {
        if (current >= maxFrame) {
          setPlaying(false);
          return current;
        }
        return current + 1;
      });
    }, PLAY_INTERVAL_MS);
    return () => window.clearInterval(timer);
  }, [playing, maxFrame]);

  const showAll = frame === maxFrame;
  const events = eventsAt(frames, frame);
  const positions = showAll ? [] : Object.values(frames[frame]?.participantFrames ?? {});

  const togglePlay = () => {
    if (!playing && frame >= maxFrame) setFrame(0);
    setPlaying(!playing);
  };

  return (
    <section className="contain">
      <div className="MapColumn">
        <div className="Map" aria-label="Carte de la Faille de l’invocateur">
          {positions.map((p) => {
            const participant = participants[p.participantId - 1];
            if (!participant) return null;
            const team = teamOf(p.participantId);
            return (
              <img
                key={p.participantId}
                className={`ChampionToken ${team === 100 ? "team-blue" : "team-red"}${participant.puuid === puuid ? " me" : ""}`}
                style={{ left: toPercent(p.position.x) + "%", bottom: toPercent(p.position.y) + "%" }}
                src={championIcon(version, participant.championName)}
                alt={participant.championName}
                title={playerLabel(participant)}
              />
            );
          })}
          {events.map((event, index) =>
            event.position ? (
              <Beacon
                key={index}
                position={event.position}
                team={eventTeam(event)}
                kind={event.type === "CHAMPION_KILL" ? "kill" : "objective"}
                active={hovered === index}
                label={
                  formatTimestamp(event.timestamp) +
                  " · " +
                  (event.type === "CHAMPION_KILL"
                    ? playerLabel(participants[(event.victimId ?? 0) - 1]) + " éliminé"
                    : event.type === "ELITE_MONSTER_KILL"
                      ? monsterLabel(monsterName(event))
                      : "Tour détruite")
                }
                onHover={(on) => setHovered(on ? index : null)}
              />
            ) : null,
          )}
        </div>

        <div className="frameChanger">
          <button type="button" className="PlayButton" onClick={togglePlay} disabled={maxFrame === 0}>
            {playing ? "❚❚ Pause" : "▶ Lecture"}
          </button>
          <input
            type="range"
            id="frames"
            min={0}
            max={maxFrame}
            value={frame}
            onChange={(event) => {
              setPlaying(false);
              setFrame(Number(event.target.value));
            }}
            aria-label="Minute de la partie"
          />
          <label htmlFor="frames" className="FrameLabel">
            {showAll ? "Toute la partie" : `${frame}:00`}
          </label>
        </div>
      </div>

      <div className="FeedColumn card">
        <h2 className="FeedTitle">
          {showAll ? "Tous les événements" : frame === 0 ? "Début de partie" : `De ${frame - 1}:00 à ${frame}:00`}
          <span className="muted"> · {events.length}</span>
        </h2>
        {events.length === 0 ? (
          <p className="muted FeedEmpty">Aucun combat ni objectif pendant cette minute.</p>
        ) : (
          <ol className="eventContainer">
            {events.map((event, index) => (
              <Event
                key={index}
                event={event}
                participants={participants}
                version={version}
                active={hovered === index}
                onHover={(on) => setHovered(on ? index : null)}
              />
            ))}
          </ol>
        )}
      </div>
    </section>
  );
};

export default Map;
