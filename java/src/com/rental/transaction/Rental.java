package com.rental.transaction;

import com.rental.clothing.Clothing;
import com.rental.user.Customer;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.Collections;
import java.util.List;

public class Rental {
    private static int nextId = 1;
    private int rentalId;
    private Customer customer;
    private LocalDate rentalDate;
    private LocalDate plannedReturnDate;
    private LocalDate actualReturnDate;
    private String status;
    private double totalPrice;
    private LocalDateTime createdAt;
    private List<RentalItem> items = new ArrayList<>();
    private double paidAmount;
    private double returnFee;

    public Rental(Customer customer) {
        this.rentalId = nextId++;
        this.customer = customer;
        this.rentalDate = LocalDate.now();
        this.plannedReturnDate = rentalDate;
        this.createdAt = LocalDateTime.now();
        this.status = "DRAFT";
    }

    public void addItem(Clothing c, int days) {
        addItem(c, days, 1);
    }

    public void addItem(Clothing c, int days, int qty) {
        if (paidAmount > 0 || status.equals("RETURNED")) {
            throw new IllegalStateException("Isi sewa tidak dapat diubah lagi.");
        }
        if (c == null || days <= 0 || !c.isAvailable(qty)) {
            throw new IllegalArgumentException("Baju, durasi, atau jumlah tidak valid.");
        }
        if (!items.isEmpty() && days != items.get(0).getRentalDays()) {
            throw new IllegalArgumentException("Durasi semua item harus sama.");
        }
        LocalDate planned = rentalDate.plusDays(days);
        RentalItem item = new RentalItem(items.size() + 1, c, days, qty);
        if (!Double.isFinite(calculateTotal() + item.calculateSubtotal())) {
            throw new IllegalArgumentException("Total biaya terlalu besar.");
        }
        c.reduceStock(qty);
        items.add(item);
        plannedReturnDate = planned;
        updateStatus("RENTED");
        calculateTotal();
    }

    public double calculateTotal() {
        totalPrice = 0;
        for (RentalItem item : items) totalPrice += item.calculateSubtotal();
        return totalPrice;
    }

    public void updateStatus(String status) {
        if (!status.equals("RENTED") && !status.equals("RETURNED")) {
            throw new IllegalArgumentException("Status tidak dikenal.");
        }
        if (items.isEmpty() || this.status.equals("RETURNED")
                || (status.equals("RETURNED") && actualReturnDate == null)) {
            throw new IllegalStateException("Perubahan status tidak sesuai alur sewa.");
        }
        this.status = status;
    }

    public void recordPayment(double amount) {
        if (items.isEmpty() || !Double.isFinite(amount) || amount <= 0
                || amount > getOutstandingAmount()) {
            throw new IllegalArgumentException("Nominal pembayaran tidak valid.");
        }
        paidAmount += amount;
    }

    public double getOutstandingAmount() {
        return calculateTotal() + returnFee - paidAmount;
    }

    public void completeReturn(LocalDate date, double fee) {
        if (!status.equals("RENTED") || date.isBefore(rentalDate)
                || !Double.isFinite(fee) || fee < 0) {
            throw new IllegalStateException("Pengembalian tidak valid atau sudah diproses.");
        }
        for (RentalItem item : items) item.getClothing().increaseStock(item.getQuantity());
        actualReturnDate = date;
        returnFee = fee;
        updateStatus("RETURNED");
    }

    public int getRentalId() { return rentalId; }
    public Customer getCustomer() { return customer; }
    public LocalDate getRentalDate() { return rentalDate; }
    public LocalDate getPlannedReturnDate() { return plannedReturnDate; }
    public LocalDate getActualReturnDate() { return actualReturnDate; }
    public LocalDateTime getCreatedAt() { return createdAt; }
    public String getStatus() { return status; }
    public List<RentalItem> getItems() { return Collections.unmodifiableList(items); }
}
