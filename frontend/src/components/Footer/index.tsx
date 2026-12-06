import React from "react";
import "./index.css";

const Footer: React.FC = () => {
  return (
    <footer className="FooterContainer">
      <p>JustMapControl · projet d’école 2022</p>
      <p className="muted">
        JustMapControl n’est pas approuvé par Riot Games. League of Legends et les images du jeu appartiennent à Riot
        Games, Inc.
      </p>
    </footer>
  );
};

export default Footer;
