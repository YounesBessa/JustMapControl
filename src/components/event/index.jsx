import "./index.css";
import kill from "../../images/kill.png";

const championPic = (name) =>
  "https://ddragon.leagueoflegends.com/cdn/12.18.1/img/champion/" + name + ".png";

// `participants` comes from the match details fetched once by the Map component.
const Event = ({ killer, victim, team, monster, hov, participants = [] }) => {

  //function if className event hover change beacon with same data-hov css
  function handleHover(e) {
    const hov = e.currentTarget.getAttribute("data-hov");
    const beacons = document.querySelectorAll(".Beacon");
    beacons.forEach((beacon) => {
      if (beacon.getAttribute("data-hov") === hov) {
        beacon.style.opacity = "1";
      }
    });
  }

  function handleLeave(e) {
    const hov = e.currentTarget.getAttribute("data-hov");
    const beacons = document.querySelectorAll(".Beacon");
    beacons.forEach((beacon) => {
      if (beacon.getAttribute("data-hov") === hov) {
        beacon.style.opacity = "0.5";
      }
    });
  }

  if (monster) {
    let style;
    let killerName;
    let killerPic;

    // killerId is 0 when a monster is not killed by a champion (e.g. executed).
    if (participants[killer - 1]) {
      killerName = participants[killer - 1].championName;
      killerPic = championPic(killerName);
    }
    if (team === "100") {
      style = {
        backgroundColor: "#5383E8",
      };
    } else {
      style = {
        backgroundColor: "#F12B15",
      };
    }

    let monsterPic = "/images/" + monster + ".png";

    return (
      <div className="event" style={style}>
        <img src={killerPic} alt={killerName} />
        <img src={kill} alt="killed" />
        <img src={monsterPic} alt={monster} />
      </div>
    );
  } else {
    let style;
    let killerName;
    let victimName;
    let killerPic;
    let victimPic;

    if (participants[killer - 1]) {
      killerName = participants[killer - 1].championName;
      killerPic = championPic(killerName);
    }
    if (participants[victim - 1]) {
      victimName = participants[victim - 1].championName;
      victimPic = championPic(victimName);
    }

    if (team === "100") {
      style = {
        backgroundColor: "#5383E8",
      };
    } else {
      style = {
        backgroundColor: "#F12B15",
      };
    }

    return (
      <div
        className="event"
        style={style}
        data-hov={hov}
        onMouseEnter={handleHover}
        onMouseLeave={handleLeave}
      >
        <img src={killerPic} alt={killerName} />
        <img src={kill} alt="killed" />
        <img src={victimPic} alt={victimName} />
      </div>
    );
  }
};
export default Event;
