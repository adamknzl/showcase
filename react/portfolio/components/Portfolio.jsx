import PortfolioItem from "../ui/PortfolioItem";

import klokaniaScreen from '../assets/klokania_screen.png';
import maginScreen from '../assets/magin_screen.png';
import haluzackaScreen from '../assets/haluzacka_screen.png';

const projects = [
    {
        id: 1,
        title: "Klokania",
        category: "Detské tábory",
        info: "Dizajn, výroba webu, SEO, sociálne siete, grafika, video",
        imageUrl: klokaniaScreen
    },

    {
        id: 2,
        title: "MAGIN Turnaj",
        category: "Študentský turnaj v počítačových hrách",
        info: "Dizajn, výroba webu, SEO, grafika, video",
        imageUrl: maginScreen
    },

    {
        id: 3,
        title: "Chata Haluzačka",
        category: "Rekreačné zariadenie",
        info: "Dizajn, výroba webu, SEO, grafika",
        imageUrl: haluzackaScreen
    }
]

function Portfolio() {
    return (
        <div className="portfolio">
            <div className="portfolio-container">
                <h1>Moja práca</h1>
                <ul className="portfolio-list">
                    {projects.map((item) => (
                        <li key={item.id}>
                            <PortfolioItem {...item}/>
                        </li>
                    ))}
                </ul>
            </div>
        </div>
    );
}

export default Portfolio;