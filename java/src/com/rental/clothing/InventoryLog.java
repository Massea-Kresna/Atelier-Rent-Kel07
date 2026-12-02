package com.rental.clothing;

import com.rental.user.Admin;
import java.time.LocalDateTime;

public class InventoryLog {
    private static int nextId = 1;
    private int inventoryLogId;
    private Clothing clothing;
    private Admin admin;
    private String changeType;
    private int quantityChanged;
    private String notes;
    private LocalDateTime createdAt;

    public InventoryLog(Clothing c, Admin admin, String type, int qty, String notes) {
        this.inventoryLogId = nextId++;
        this.clothing = c;
        this.admin = admin;
        this.changeType = type;
        this.quantityChanged = qty;
        this.notes = notes;
        this.createdAt = LocalDateTime.now();
    }

    public void record() {
        System.out.println("Log " + inventoryLogId + " | " + changeType + " | "
                + clothing.getClothingName() + " | jumlah: " + quantityChanged
                + " | admin: " + admin.getName() + " | " + notes);
    }

    public int getInventoryLogId() { return inventoryLogId; }
    public LocalDateTime getCreatedAt() { return createdAt; }
}
