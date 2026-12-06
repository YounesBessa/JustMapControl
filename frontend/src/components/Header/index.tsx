import React from "react";
import { Link } from "react-router";
import "./index.css";

const Header: React.FC = () => {
  return (
    <header className="HeaderContainer">
      <Link to="/" className="HeaderBrand" aria-label="JustMapControl, accueil">
        <span className="Scuttler" aria-hidden="true" />
        <span>
          <span className="Title">JustMapControl</span>
          <span className="Subtitle">Rejoue tes parties de League of Legends sur la carte</span>
        </span>
      </Link>
    </header>
  );
};

export default Header;
