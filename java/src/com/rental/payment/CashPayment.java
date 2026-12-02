package com.rental.payment;

import com.rental.transaction.Rental;
import java.util.Locale;

public class CashPayment extends Payment {
    private double cashReceived;

    public CashPayment(Rental rental, double amount, double cashReceived) {
        super(rental, amount);
        this.cashReceived = cashReceived;
    }

    @Override
    public boolean processPayment() {
        if (!Double.isFinite(cashReceived) || cashReceived < getAmount()) return false;
        if (!finishPayment()) return false;
        System.out.printf(Locale.US, "Kembalian: Rp%,.0f%n", cashReceived - getAmount());
        return true;
    }

    @Override
    public String getPaymentMethod() { return "Tunai"; }
}
