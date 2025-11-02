import { useState } from 'react';
import reactLogo from './assets/react.svg';
import viteLogo from '/vite.svg';
import './styles/style.scss';
import Navbar from './components/Navbar';
import Header from './components/Header';
import Intro from './components/Intro';
import Portfolio from './components/Portfolio';

function App() {
  return (
    <>
      <Navbar />
      <Header />
      <Intro />
      <Portfolio />
    </>
  )
}

export default App
