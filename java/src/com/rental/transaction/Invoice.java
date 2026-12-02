package com.rental.transaction;

import java.time.LocalDateTime;
import java.util.Locale;

public class Invoice {
    private int invoiceId;
    private Rental rental;
    private String invoiceNumber;
    private LocalDateTime issueDate;
    private double totalAmount;

    public Invoice(Rental rental) {
        this.invoiceId = rental.getRentalId();
        this.rental = rental;
        this.issueDate = LocalDateTime.now();
        this.totalAmount = rental.calculateTotal();
        this.invoiceNumber = generateInvoiceNumber();
    }

    public String generateInvoiceNumber() { return "INV-" + invoiceId; }

    public void print() {
        System.out.println("\n=== INVOICE " + invoiceNumber + " ===");
        System.out.println("Customer: " + rental.getCustomer().getName());
        for (RentalItem item : rental.getItems()) {
            System.out.printf(Locale.US, "%s | %d baju x %d hari x Rp%,.0f"
                            + " + biaya Rp%,.0f = Rp%,.0f%n",
                    item.getClothing().getClothingName(), item.getQuantity(),
                    item.getRentalDays(), item.getPricePerDay(),
                    item.getAdditionalFee(), item.calculateSubtotal());
        }
        System.out.printf(Locale.US, "Total sewa: Rp%,.0f%n", totalAmount);
        System.out.println("Denda pengembalian, jika ada, dicatat terpisah.");
    }

    public int getInvoiceId() { return invoiceId; }
    public LocalDateTime getIssueDate() { return issueDate; }
}
