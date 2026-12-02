package com.rental.transaction;

import java.time.LocalDateTime;
import java.time.temporal.ChronoUnit;
import java.util.Locale;

public class RentalReturn {
    private int returnId;
    private Rental rental;
    private LocalDateTime returnDate;
    private String conditionOnReturn;
    private double totalFee;
    private String notes;

    public RentalReturn(Rental rental, LocalDateTime date, String condition, String notes) {
        if (rental == null || date == null || date.toLocalDate().isBefore(rental.getRentalDate())) {
            throw new IllegalArgumentException("Tanggal pengembalian tidak valid.");
        }
        this.returnId = rental.getRentalId();
        this.rental = rental;
        this.returnDate = date;
        this.conditionOnReturn = condition;
        this.notes = notes;
    }

    public double calculateTotalFee() {
        long lateDays = ChronoUnit.DAYS.between(rental.getPlannedReturnDate(), returnDate.toLocalDate());
        totalFee = Math.max(0, lateDays) * 10000.0;
        return totalFee;
    }

    public void finalizeReturn() {
        rental.completeReturn(returnDate.toLocalDate(), calculateTotalFee());
        System.out.println("\nPengembalian: " + conditionOnReturn + " | " + notes);
        System.out.printf(Locale.US, "Denda: Rp%,.0f%n", totalFee);
    }

    public int getReturnId() { return returnId; }
    public Rental getRental() { return rental; }
}
