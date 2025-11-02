import { useState, useEffect } from "react";
import axios from "axios";
import API_URL from "../config/api";
import AmountPicker from "../components/AmountPicker";
import DatePicker from "react-datepicker";
import "react-datepicker/dist/react-datepicker.css";

import { FaPlus } from "react-icons/fa6";
import { FaMinus } from "react-icons/fa";
import { CiHeart } from "react-icons/ci";
import { CiShoppingCart } from "react-icons/ci";

import "../styles/style.scss";

const sampleRecipe = {
  name: "Spicy Spanish-Style Rice",
  instructions: `
    Gather all ingredients.
    Melt butter in a pot over medium-low heat. Stir rice, jalapeño, green onion, and garlic together in the melted butter until rice is completely coated with butter.
    Add chili powder, cumin, salt, chipotle chile powder, and cayenne pepper; cook and stir until fragrant, about 1 minute.
    Stir chicken stock and tomato sauce into rice mixture. Bring to a simmer, cover the pot, reduce heat to low, and simmer for 20 minutes.
    Turn heat off and leave pot covered on the burner for 8 minutes. Remove cover and fluff rice with a fork.
    Transfer rice to a platter and sprinkle chopped green onion on top.
  `,
  imageUrl:
    "https://www.allrecipes.com/thmb/biasoPnakpC3_oHDcmOX6Y2CJU0=/0x512/filters:no_upscale():max_bytes(150000):strip_icc():format(webp)/237639-spicy-spanish-style-rice-VAT-Beauty-4x3-37453c39c31e4b9ea6c681b0af76745b.jpg",
  ingredients: [
    { ingredient: "butter", amount: 15, amountUnit: "g", nominalAmount: "250g", nominalPrice: 60 },
    { ingredient: "uncooked long-grain white rice", amount: 400, amountUnit: "g", nominalAmount: "1kg", nominalPrice: 45 },
    { ingredient: "diced jalapeño pepper", amount: 80, amountUnit: "g", nominalAmount: "100g", nominalPrice: 25 },
    { ingredient: "chopped green onion", amount: 50, amountUnit: "g", nominalAmount: "100g", nominalPrice: 20 },
    { ingredient: "garlic, crushed", amount: 1, amountUnit: "clove", nominalAmount: "100g", nominalPrice: 15 },
    { ingredient: "chili powder, or to taste", amount: 5, amountUnit: "g", nominalAmount: "50g", nominalPrice: 35 },
    { ingredient: "ground cumin", amount: 5, amountUnit: "g", nominalAmount: "50g", nominalPrice: 30 },
    { ingredient: "salt", amount: 3, amountUnit: "g", nominalAmount: "1kg", nominalPrice: 10 },
    { ingredient: "chipotle chile powder, or to taste", amount: 2.5, amountUnit: "g", nominalAmount: "50g", nominalPrice: 40 },
    { ingredient: "cayenne pepper, or to taste (Optional)", amount: 2.5, amountUnit: "g", nominalAmount: "50g", nominalPrice: 35 },
    { ingredient: "chicken stock", amount: 530, amountUnit: "ml", nominalAmount: "1L", nominalPrice: 25 },
    { ingredient: "tomato sauce", amount: 120, amountUnit: "ml", nominalAmount: "500ml", nominalPrice: 30 },
    { ingredient: "chopped green onion for garnish", amount: 0, amountUnit: "g", nominalAmount: "100g", nominalPrice: 20 }
  ],
  portions: 8,
  time: "45 mins"
};

export default function RecipeDetail() {
    const [adjustedIngredients, setAdjustedIngredients] = useState([]);
    const [totalPrice, setTotalPrice] = useState(0);
    const [portions, setPortions] = useState(sampleRecipe.portions);
    const [selectedDate, setSelectedDate] = useState(new Date("2025/01/01")); 

    const calculateAmountFromPortions = (initialPortions, targetPortions, initialAmount) => {
        const res = (initialAmount / initialPortions) * targetPortions;
        return res;
    };

    const recalculateRecipe = (targetPortions) => {
        const newIngredients = sampleRecipe.ingredients.map((i) => ({
            ...i,
            amount: calculateAmountFromPortions(sampleRecipe.portions, targetPortions, i.amount),
        }));

        const portionRatio = targetPortions / sampleRecipe.portions;
        const baseTotalPrice = sampleRecipe.ingredients.reduce((acc, ing) => acc + ing.nominalPrice, 0);
        const newTotalPrice = baseTotalPrice * portionRatio;

        setAdjustedIngredients(newIngredients);
        setTotalPrice(newTotalPrice);
    };

    useEffect(() => {
        recalculateRecipe(sampleRecipe.portions);
    }, []);

    const handlePortionsChange = (newCount) => {
        setPortions(newCount);
        recalculateRecipe(newCount);
    };

    return (
        <div className="recipe-detail-container">
            <div className="recipe-detail-main">
                <h1>{sampleRecipe.name}</h1>
                <ul>
                    <li>{sampleRecipe.time}</li>
                    <li>{portions} portion(s)</li>
                    <li className="action"><CiHeart className="icon" /> add to favorites</li>
                    <li className="action"><CiShoppingCart className="icon" /> add to shopping list</li>
                </ul>
                <img src={sampleRecipe.imageUrl} alt={sampleRecipe.name} />
                <h2>Directions</h2>
                <p>
                    {sampleRecipe.instructions}
                </p>
            </div>
            <div className="recipe-detail-ingredients">
                <div className="recipe-detail-tape"></div>
                <h2>Ingredients</h2>
                <ul>
                    {adjustedIngredients.map((i, index) => (
                        <li key={index}>
                            {i.amount.toFixed(2)} {i.amountUnit} {i.ingredient}
                        </li>
                    ))}
                </ul>
                <AmountPicker initialCount={sampleRecipe.portions} onChange={handlePortionsChange} />
                <div className="price">
                    <p>Price:</p>
                    <p>{totalPrice.toFixed(2)} CZK</p>
                </div>

                <div className="week-picker">
                    <h3>Select week:</h3>
                    <DatePicker
                        selected={selectedDate}
                        onChange={(date) => setSelectedDate(date)}
                        dateFormat="I/R"
                        locale="en-GB"
                        showWeekNumbers
                        showWeekPicker
                    />
                </div>
            </div>
        </div>
    );
}