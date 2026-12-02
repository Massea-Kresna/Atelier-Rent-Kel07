package com.rental.clothing;

public class ClothingCategory {
    private int categoryId;
    private String categoryName;
    private String description;

    public ClothingCategory(int id, String name, String description) {
        this.categoryId = id;
        this.categoryName = name;
        this.description = description;
    }

    public int getCategoryId() { return categoryId; }
    public String getCategoryName() { return categoryName; }
    public String getDescription() { return description; }
    public void setCategoryName(String name) { categoryName = name; }
    public void setDescription(String description) { this.description = description; }
}
