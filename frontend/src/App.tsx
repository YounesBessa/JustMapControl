import React from "react";
import { BrowserRouter, Route, Routes } from "react-router";
import HomePage from "./pages/Home";
import MatchPage from "./pages/Match";

const Application: React.FC = () => {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/" element={<HomePage />} />
        <Route path="/match/:number/:puuid" element={<MatchPage />} />
        <Route path="*" element={<HomePage />} />
      </Routes>
    </BrowserRouter>
  );
};

export default Application;
