import axios from "axios";
import React, { useState } from "react";
import ResumeMatch from "../ResumeMatch/ResumeMatch";
import "./index.css";

const Searchbar: React.FC = () => {
  const [puuid, setPuuid] = useState("");
  const [region, setRegion] = useState("");
  const [pseudo, setPseudo] = useState("");
  const [notFound, setNotFound] = useState(false);

  async function getAccount(region: string, pseudo: string) {
    if (region !== "" && pseudo !== "") {
      setNotFound(false);
      try {
        const response = await axios.get(
          process.env.REACT_APP_API_URL +
            "account/" +
            encodeURIComponent(pseudo) +
            "/region/" +
            region
        );
        setPuuid(response.data[0]?.puuid ?? "");
      } catch (error) {
        // Unknown Riot ID or API unreachable: go back to the empty state.
        console.error("Unable to load account", error);
        setPuuid("");
        setNotFound(true);
      }
    }
  }

  const handleSubmit = (event: React.FormEvent<HTMLFormElement>) => {
    // 👇️ prevent page refresh
    event.preventDefault();
    const region = document.getElementById("regions") as HTMLInputElement;
    const pseudo = document.getElementById("pseudo") as HTMLInputElement;
    setRegion(region.value);
    setPseudo(pseudo.value);
  };

  React.useEffect(() => {
    getAccount(region, pseudo);
  }, [region, pseudo]);
  return (
    <div className="wrapper">
      <div className="SeachbarWrap">
        <form onSubmit={handleSubmit}>
          <div className="Searchbar">
            <select name="regions" id="regions" className="region-select">
              <option value="euw1">EUW</option>
              <option value="eun1">EUNE</option>
              <option value="na1">NA</option>
              <option value="kr">KR</option>
              <option value="jp1">JP</option>
              <option value="br1">BR</option>
              <option value="la1">LA1</option>
              <option value="la2">LA2</option>
              <option value="oc1">OCE</option>
              <option value="tr1">TR</option>
              <option value="ru">RU</option>
            </select>
            <input
              id="pseudo"
              type="text"
              className="SearchTerm"
              placeholder="Riot ID (Nom#TAG)"
            />
            <button type="submit" className="SearchButton">
              <span className="ButtonText">Go</span>
            </button>
          </div>
        </form>
      </div>
      {notFound && <p className="NotFound">Joueur introuvable : vérifie le Riot ID (Nom#TAG) et la région.</p>}
      {puuid !== "" && <ResumeMatch puuid={puuid} key={puuid}/>}
      {puuid === "" && <img className="apercu" src="/images/search.png" alt="resultat de recherche"/>}
    </div>
  );
};

export default Searchbar;
