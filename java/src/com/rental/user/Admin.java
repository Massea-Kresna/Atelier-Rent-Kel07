package com.rental.user;

import com.rental.clothing.Clothing;
import com.rental.clothing.InventoryLog;
import com.rental.transaction.RentalItem;
import com.rental.transaction.RentalReturn;
import java.util.ArrayList;
import java.util.Collections;
import java.util.List;

public class Admin extends User {
    private List<InventoryLog> managedLogs = new ArrayList<>();
    private List<Clothing> inventory = new ArrayList<>();

    public Admin(String name, String email, String password) {
        super(name, email, password);
    }

    public void addClothing(Clothing c) {
        if (c == null || inventory.contains(c)) {
            throw new IllegalArgumentException("Baju kosong atau sudah terdaftar.");
        }
        inventory.add(c);
        InventoryLog log = new InventoryLog(c, this, "DAFTAR", c.getStock(), "Stok awal");
        managedLogs.add(log);
        log.record();
    }

    public void adjustStock(Clothing c, int qty, String note) {
        if (!inventory.contains(c) || qty == 0 || qty == Integer.MIN_VALUE) {
            throw new IllegalArgumentException("Baju belum terdaftar atau jumlah tidak valid.");
        }
        if (qty > 0) c.increaseStock(qty);
        else c.reduceStock(-qty);
        InventoryLog log = new InventoryLog(c, this, "PENYESUAIAN", qty, note);
        managedLogs.add(log);
        log.record();
    }

    public void processReturn(RentalReturn r) {
        r.finalizeReturn();
        for (RentalItem item : r.getRental().getItems()) {
            InventoryLog log = new InventoryLog(item.getClothing(), this,
                    "PENGEMBALIAN", item.getQuantity(), "Baju dikembalikan");
            managedLogs.add(log);
            log.record();
        }
    }

    public List<Clothing> getInventory() {
        return Collections.unmodifiableList(inventory);
    }

    public List<InventoryLog> getManagedLogs() {
        return Collections.unmodifiableList(managedLogs);
    }

    @Override
    public String getRole() { return "Admin"; }
}