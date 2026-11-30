import './index.css';
import React from "react";
import { useParams } from "react-router-dom";
import Beacon from '../beacon';
import Event from '../event';
import axios from 'axios';

// Participants 1-5 are on the blue side (team 100), 6-10 on the red side (team 200).
const teamOf = (killerId) => (killerId <= 5 ? "100" : "200");

// Turns a list of timeline events into map beacons (champion kills only).
const toBeacons = (events, withHover) =>
    events
        .map((event, index) => {
            if (event.type !== "CHAMPION_KILL") return null;
            return (
                <Beacon
                    x={event.position.x}
                    y={event.position.y}
                    team={teamOf(event.killerId)}
                    hov={withHover ? index : undefined}
                    key={index}
                />
            );
        })
        .filter(Boolean);

// Turns a list of timeline events into the kill feed (champion and elite monster kills).
const toEvents = (events, withHover, participants) =>
    events
        .map((event, index) => {
            if (event.type === "CHAMPION_KILL") {
                return (
                    <Event
                        killer={event.killerId}
                        victim={event.victimId}
                        team={teamOf(event.killerId)}
                        hov={withHover ? index : undefined}
                        participants={participants}
                        key={index}
                    />
                );
            }
            if (event.type === "ELITE_MONSTER_KILL") {
                const monster = event.monsterType === "DRAGON" ? event.monsterSubType : event.monsterType;
                return (
                    <Event
                        killer={event.killerId}
                        monster={monster}
                        team={teamOf(event.killerId)}
                        participants={participants}
                        key={index}
                    />
                );
            }
            return null;
        })
        .filter(Boolean);

const Map = () => {
    const { number, puuid } = useParams();

    const [matchtimeline, setmatch] = React.useState(null);
    const [participants, setParticipants] = React.useState([]);
    const [framevisual, setframe] = React.useState(0);

    React.useEffect(() => {
        axios
            .get(process.env.REACT_APP_API_URL + "match/timeline/" + number)
            .then((res) => setmatch(res.data))
            .catch((error) => console.error("Unable to load match timeline", error));
    }, [number]);

    // Fetch the match details once here instead of once per kill-feed entry.
    React.useEffect(() => {
        axios
            .get(process.env.REACT_APP_API_URL + "match/" + number + "/account/" + puuid)
            .then((res) => setParticipants(res.data[0]?.matchJson?.participants ?? []))
            .catch((error) => console.error("Unable to load match details", error));
    }, [number, puuid]);

    const frames = matchtimeline?.matchJson?.frames ?? [];
    const maxFrames = frames.length - 1;

    // The last slider position shows every event of the game, other positions show a single frame.
    const showAll = maxFrames >= 0 && framevisual === maxFrames;
    const events = showAll
        ? frames.flatMap((frame) => frame.events)
        : frames[framevisual]?.events ?? [];

    function handleChange(event) {
        // Range inputs return strings: convert so the "last frame" comparison works.
        setframe(Number(event.target.value));
    }

    return(
        <div className='contain'>
            <div className="Map">
                {toBeacons(events, !showAll)}
            </div>
            <div className="frameChanger">
                <label htmlFor="frames">Frames {framevisual} sur {Math.max(maxFrames, 0)}</label>
                <input
                    type="range"
                    onChange={handleChange}
                    id="frames"
                    name="frames"
                    min="0"
                    max={Math.max(maxFrames, 0)}
                    value={framevisual}
                ></input>
            </div>
            <div className="eventContainer">
                {toEvents(events, !showAll, participants)}
            </div>
        </div>
    )
}
export default Map;
