package com.rental.payment;

import com.rental.transaction.Rental;

public class TransferPayment extends Payment {
    private String bankName;

    public TransferPayment(Rental rental, double amount, String bankName) {
        super(rental, amount);
        this.bankName = bankName;
    }

    @Override
    public boolean processPayment() {
        if (bankName == null || bankName.trim().isEmpty()) return false;
        return finishPayment();
    }

    @Override
    public String getPaymentMethod() { return "Transfer " + bankName; }
}
