import Button from '../ui/Button';

function PortfolioItem({ title, category, info, imageUrl }) {
    return (
        <div className="portfolio-item">
            <img src={imageUrl} alt={title} className="portfolio-item-img" />
            <div className="portfolio-item-text">
                <h2 className="portfolio-item-name">{title}</h2>
                <h6 className='portfolio-item-category'>{category}</h6>
                <p className='portfolio-item-info'>{info}</p>
                <Button 
                    text="Zistiť viac"
                    icon="fa-solid fa-question"
                />
            </div>
        </div>
    );
}

export default PortfolioItem;