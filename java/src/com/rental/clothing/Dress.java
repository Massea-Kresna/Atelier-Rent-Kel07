package com.rental.clothing;

public class Dress extends Clothing {
    private String dressStyle;

    public Dress(int id, String name, String size, String color, double price,
                 int stock, ClothingCategory category, String style) {
        super(id, name, size, color, price, stock, category);
        this.dressStyle = style;
    }

    public String getDressStyle() { return dressStyle; }
}
