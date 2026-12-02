package com.rental.user;

import com.rental.transaction.Rental;
import java.util.ArrayList;
import java.util.Collections;
import java.util.List;

public class Customer extends User {
    private List<Rental> rentals = new ArrayList<>();

    public Customer(String name, String email, String password) {
        super(name, email, password);
    }

    public Rental createRental() {
        Rental rental = new Rental(this);
        rentals.add(rental);
        return rental;
    }

    public List<Rental> viewRentalHistory() {
        return Collections.unmodifiableList(rentals);
    }

    @Override
    public String getRole() { return "Customer"; }
}