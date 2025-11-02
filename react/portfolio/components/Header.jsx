import Button from '../ui/Button';

function Hero() {
    return (
        <div className="hero">
            <div className="container hero-container">
                <div className="hero-title">
                    <h1 className='dm-sans-black'>Adam Kinzel</h1>
                    <h3 className='dm-sans-regular'>tvorba webových stránok</h3>
                </div>

                <Button 
                    text="Spojme sa"
                    icon="fa-solid fa-envelope"
                />

                <div className="hero-img"></div>
            </div>
        </div>
    );
}

export default Hero;