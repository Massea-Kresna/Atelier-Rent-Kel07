package com.rental.payment;

import com.rental.transaction.Rental;
import java.time.LocalDateTime;
import java.util.Locale;

public abstract class Payment {
    private static int nextId = 1;
    private int paymentId;
    private Rental rental;
    private LocalDateTime paymentDate;
    private double amount;
    private String paymentStatus;

    public Payment(Rental rental, double amount) {
        if (rental == null || !Double.isFinite(amount) || amount <= 0) {
            throw new IllegalArgumentException("Data pembayaran tidak valid.");
        }
        this.paymentId = nextId++;
        this.rental = rental;
        this.amount = amount;
        this.paymentStatus = "PENDING";
    }

    public abstract boolean processPayment();
    public abstract String getPaymentMethod();

    protected boolean finishPayment() {
        if (paymentStatus.equals("PAID")) return false;
        if (rental.getItems().isEmpty() || amount > rental.getOutstandingAmount()) {
            return false;
        }
        rental.recordPayment(amount);
        paymentDate = LocalDateTime.now();
        paymentStatus = "PAID";
        System.out.printf(Locale.US, "%s berhasil (simulasi): Rp%,.0f%n",
                getPaymentMethod(), amount);
        return true;
    }

    public int getPaymentId() { return paymentId; }
    public LocalDateTime getPaymentDate() { return paymentDate; }
    public double getAmount() { return amount; }
    public String getPaymentStatus() { return paymentStatus; }
}
