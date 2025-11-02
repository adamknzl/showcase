import { useState, useEffect } from "react";

import { FaPlus } from "react-icons/fa6";
import { FaMinus } from "react-icons/fa";

import "../styles/style.scss";

const AmountPicker = ({ initialCount, onChange }) => {
    const [count, setCount] = useState(initialCount);

    useEffect(() => {
        setCount(initialCount);
    }, [initialCount]);
    
    const increment = () => {
        const newCount = count + 1;
        setCount(newCount);
        if (onChange) onChange(newCount);
    };
    
    const decrement = () => {
        const newCount = count - 1;
        setCount(newCount);
        if (onChange) onChange(newCount);
    };
    
    const reset = () => {
        setCount(0);
        if (onChange) onChange(0);
    };
    
    return (
        <div className="amount-picker">
            <p>Number of portions:</p>
            <div className="picker">
                <button className="picker-left" onClick={decrement}><FaMinus /></button>
                <span>{count}</span>
                <button className="picker-right" onClick={increment}><FaPlus /></button>
            </div>
        </div>
    );
}

export default AmountPicker;