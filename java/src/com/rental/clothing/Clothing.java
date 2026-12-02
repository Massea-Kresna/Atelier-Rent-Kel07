package com.rental.clothing;

public abstract class Clothing {
    private int clothingId;
    private String clothingName;
    private String size;
    private String color;
    private double rentalPrice;
    private int stock;
    private String condition;
    private String description;
    private ClothingCategory category;

    public Clothing(int id, String name, String size, String color,
                    double price, int stock, ClothingCategory category) {
        if (stock < 0 || category == null) {
            throw new IllegalArgumentException("Stok atau kategori tidak valid.");
        }
        this.clothingId = id;
        this.clothingName = name;
        this.size = size;
        this.color = color;
        setRentalPrice(price);
        this.stock = stock;
        this.category = category;
        this.condition = "Baik";
        this.description = "";
    }

    public boolean isAvailable(int qty) { return qty > 0 && stock >= qty; }

    public void reduceStock(int qty) {
        if (!isAvailable(qty)) {
            throw new IllegalArgumentException("Jumlah tidak valid atau stok tidak cukup.");
        }
        stock -= qty;
    }

    public void increaseStock(int qty) {
        if (qty <= 0 || stock > Integer.MAX_VALUE - qty) {
            throw new IllegalArgumentException("Penambahan stok tidak valid.");
        }
        stock += qty;
    }

    public int getClothingId() { return clothingId; }
    public String getClothingName() { return clothingName; }
    public String getSize() { return size; }
    public String getColor() { return color; }
    public double getRentalPrice() { return rentalPrice; }
    public int getStock() { return stock; }
    public String getCondition() { return condition; }
    public String getDescription() { return description; }
    public ClothingCategory getCategory() { return category; }

    public void setClothingName(String clothingName) { this.clothingName = clothingName; }
    public void setSize(String size) { this.size = size; }
    public void setColor(String color) { this.color = color; }
    public void setCondition(String condition) { this.condition = condition; }
    public void setDescription(String description) { this.description = description; }
    public void setCategory(ClothingCategory category) { this.category = category; }

    public void setRentalPrice(double price) {
        if (!Double.isFinite(price) || price < 0) {
            throw new IllegalArgumentException("Tarif harus angka nonnegatif.");
        }
        this.rentalPrice = price;
    }
}
