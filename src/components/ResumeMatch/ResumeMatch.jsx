import "./ResumeMatch.css";
import React from "react";
import { Link } from "react-router-dom";
import axios from "axios";

// Formats a duration in seconds as m:ss (e.g. 1530 -> "25:30").
const formatDuration = (seconds) =>
  Math.floor(seconds / 60) + ":" + String(Math.round(seconds % 60)).padStart(2, "0");

const ResumeMatch = ({ puuid }) => {
  const [matchlist, setmatchlist] = React.useState();
  async function getAllmatchs(puuid) {
    try {
      const response = await axios.get(
        process.env.REACT_APP_API_URL + "matchs/" + puuid
      );
      setmatchlist(response.data);
    } catch (error) {
      return [];
    }
  }

  React.useEffect(() => {
    getAllmatchs(puuid);
  }, [puuid]);

  if (matchlist) {
    var listing = matchlist.map((match) => {
      var url =
        "https://ddragon.leagueoflegends.com/cdn/12.18.1/img/champion/" +
        match.championName +
        ".png";
      var win = "";
      var winclass = "";
      if (match.win) {
        win = <p className="result-vic">Victoire</p>;
        winclass = "flex container-vic";
      } else {
        win = <p className="result">Défaite</p>;
        winclass = "flex container";
      }
      var html = (
        <div className={winclass} key={match.idMatch}>
          <Link
            to={"/match/" + match.idMatch + "/" + puuid}
            key={match.idMatch}
            className={"flex container-champ"}
          >
            <div className="flex dark-container">
              {win}
              <div className="flex info">
                <p>{formatDuration(match.timePlayed)}</p>
                <p>
                  {match.kills}/{match.deaths}/{match.assists}
                </p>
              </div>
            </div>
            <div className="flex image">
              <img src={url} alt="icon du champion" />
              <p className="fly">{match.champLevel}</p>
            </div>
          </Link>
        </div>
      );
      return html;
    });
  }

  return <div className="lastGame">{listing}</div>;
};
export default ResumeMatch;
