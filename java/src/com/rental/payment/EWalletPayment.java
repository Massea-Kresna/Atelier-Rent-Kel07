package com.rental.payment;

import com.rental.transaction.Rental;

public class EWalletPayment extends Payment {
    private String provider;

    public EWalletPayment(Rental rental, double amount, String provider) {
        super(rental, amount);
        this.provider = provider;
    }

    @Override
    public boolean processPayment() {
        if (provider == null || provider.trim().isEmpty()) return false;
        return finishPayment();
    }

    @Override
    public String getPaymentMethod() { return "E-Wallet " + provider; }
}
