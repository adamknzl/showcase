function Button({ text, icon }) {
    return (
        <a  href="mailto:adam.kinzel@icloud.com"
            className="hero-button dm-sans-regular">
            {icon && <i className={icon}></i>}
            <span>{text}</span>
        </a>
    );
}

export default Button;