package com.rental.transaction;

import com.rental.clothing.Clothing;
import com.rental.clothing.Costume;
import com.rental.clothing.Suit;

public class RentalItem {
    private int rentalItemId;
    private Clothing clothing;
    private int quantity;
    private int rentalDays;
    private double pricePerDay;
    private double subtotal;

    public RentalItem(int id, Clothing c, int days, int qty) {
        if (c == null || days <= 0 || qty <= 0) {
            throw new IllegalArgumentException("Data item tidak valid.");
        }
        this.rentalItemId = id;
        this.clothing = c;
        this.quantity = qty;
        this.rentalDays = days;
        this.pricePerDay = c.getRentalPrice();
        if (!Double.isFinite(calculateSubtotal())) {
            throw new IllegalArgumentException("Subtotal terlalu besar.");
        }
    }

    public double getAdditionalFee() {
        if (clothing instanceof Suit) {
            return ((Suit) clothing).getDryCleaningFee() * quantity;
        } else if (clothing instanceof Costume) {
            return ((Costume) clothing).getAccessoryFee() * quantity;
        }
        return 0.0;
    }

    public double calculateSubtotal() {
        subtotal = pricePerDay * rentalDays * quantity + getAdditionalFee();
        return subtotal;
    }

    public int getRentalItemId() { return rentalItemId; }
    public Clothing getClothing() { return clothing; }
    public int getQuantity() { return quantity; }
    public int getRentalDays() { return rentalDays; }
    public double getPricePerDay() { return pricePerDay; }
}
