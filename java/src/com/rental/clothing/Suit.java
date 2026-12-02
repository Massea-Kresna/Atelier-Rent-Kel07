package com.rental.clothing;

public class Suit extends Clothing {
    private double dryCleaningFee;

    public Suit(int id, String name, String size, String color, double price,
                int stock, ClothingCategory category, double fee) {
        super(id, name, size, color, price, stock, category);
        if (!Double.isFinite(fee) || fee < 0) {
            throw new IllegalArgumentException("Biaya cuci tidak valid.");
        }
        this.dryCleaningFee = fee;
    }

    public double getDryCleaningFee() { return dryCleaningFee; }
}
