package com.rental.clothing;

public class Costume extends Clothing {
    private String theme;
    private double accessoryFee;

    public Costume(int id, String name, String size, String color, double price,
                   int stock, ClothingCategory category, String theme, double fee) {
        super(id, name, size, color, price, stock, category);
        if (!Double.isFinite(fee) || fee < 0) {
            throw new IllegalArgumentException("Biaya aksesori tidak valid.");
        }
        this.theme = theme;
        this.accessoryFee = fee;
    }

    public String getTheme() { return theme; }
    public double getAccessoryFee() { return accessoryFee; }
}
