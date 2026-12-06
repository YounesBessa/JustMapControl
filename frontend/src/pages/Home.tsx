import React from "react";
import Footer from "../components/Footer";
import Header from "../components/Header";
import Searchbar from "../components/Searchbar";

const HomePage: React.FC = () => {
  return (
    <>
      <Header />
      <main>
        <Searchbar />
      </main>
      <Footer />
    </>
  );
};

export default HomePage;
