package com.rental;

import com.rental.clothing.*;
import com.rental.payment.*;
import com.rental.transaction.*;
import com.rental.user.*;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;
import java.util.Scanner;

public class Main {
    private static final Scanner scanner = new Scanner(System.in);
    private static final List<User> users = new ArrayList<>();
    private static final List<ClothingCategory> categories = new ArrayList<>();
    private static final List<Rental> allRentals = new ArrayList<>();
    private static Admin mainAdmin;
    private static User loggedInUser = null;
    private static int nextClothingId = 1;
    private static int nextCategoryId = 1;

    public static void main(String[] args) {
        mainAdmin = new Admin("Admin Utama", "admin", "admin123");
        users.add(mainAdmin);

        boolean running = true;
        while (running) {
            try {
                if (loggedInUser == null) {
                    running = showAuthMenu();
                } else if (loggedInUser instanceof Admin) {
                    showAdminMenu((Admin) loggedInUser);
                } else if (loggedInUser instanceof Customer) {
                    showCustomerMenu((Customer) loggedInUser);
                }
            } catch (Exception e) {
                System.out.println("[Error] " + e.getMessage());
            }
        }
        System.out.println("Terima kasih telah menggunakan Sistem Penyewaan Pakaian.");
    }

    private static boolean showAuthMenu() {
        System.out.println("=== SISTEM PENYEWAAN PAKAIAN ===");
        System.out.println("1. Login");
        System.out.println("2. Registrasi Customer Baru");
        System.out.println("0. Keluar");
        int choice = readInt("Pilih menu: ");

        switch (choice) {
            case 1:
                handleLogin();
                break;
            case 2:
                handleRegister();
                break;
            case 0:
                return false;
            default:
                System.out.println("Pilihan tidak valid.");
        }
        return true;
    }

    private static void handleLogin() {
        System.out.println("--- LOGIN ---");
        String email = readString("Email: ");
        String password = readString("Password: ");

        for (User u : users) {
            if (u.login(email, password)) {
                loggedInUser = u;
                System.out.println("Login berhasil! Selamat datang, " + u.getName() + " (" + u.getRole() + ")");
                return;
            }
        }
        System.out.println("Email atau password salah.");
    }

    private static void handleRegister() {
        System.out.println("--- REGISTRASI CUSTOMER ---");
        String name = readString("Nama Lengkap: ");
        String email = readString("Email: ");
        for (User u : users) {
            if (u.getEmail().equalsIgnoreCase(email)) {
                System.out.println("Email sudah terdaftar!");
                return;
            }
        }
        String password = readString("Password: ");
        Customer newCust = new Customer(name, email, password);
        users.add(newCust);
        System.out.println("Registrasi berhasil! Silakan login.");
    }

    private static void showAdminMenu(Admin admin) {
        System.out.println("=== MENU ADMIN (" + admin.getName() + ") ===");
        System.out.println("1. Tambah Kategori Pakaian");
        System.out.println("2. Tambah Pakaian Baru ke Inventaris");
        System.out.println("3. Lihat Daftar Pakaian & Stok");
        System.out.println("4. Sesuaikan Stok Pakaian");
        System.out.println("5. Proses Pengembalian Pakaian");
        System.out.println("6. Update Profil");
        System.out.println("0. Logout");
        int choice = readInt("Pilih menu: ");

        switch (choice) {
            case 1:
                handleAddCategory();
                break;
            case 2:
                handleAddClothing(admin);
                break;
            case 3:
                displayClothingList(admin.getInventory());
                break;
            case 4:
                handleAdjustStock(admin);
                break;
            case 5:
                handleProcessReturn(admin);
                break;
            case 6:
                admin.updateProfile();
                System.out.println("Profil berhasil diperbarui.");
                break;
            case 0:
                loggedInUser = null;
                System.out.println("Berhasil logout.");
                break;
            default:
                System.out.println("Pilihan tidak valid.");
        }
    }

    private static void handleAddCategory() {
        System.out.println("--- TAMBAH KATEGORI ---");
        String name = readString("Nama Kategori: ");
        String desc = readString("Deskripsi: ");
        ClothingCategory cat = new ClothingCategory(nextCategoryId++, name, desc);
        categories.add(cat);
        System.out.println("Kategori '" + cat.getCategoryName() + "' berhasil ditambahkan.");
    }

    private static void handleAddClothing(Admin admin) {
        if (categories.isEmpty()) {
            System.out.println("Belum ada kategori pakaian. Silakan tambah kategori terlebih dahulu (Menu 1).");
            return;
        }
        System.out.println("--- TAMBAH PAKAIAN BARU ---");
        System.out.println("Jenis Pakaian: 1. Dress | 2. Suit (Jas) | 3. Costume (Kostum)");
        int type = readInt("Pilih jenis (1-3): ");
        if (type < 1 || type > 3) {
            System.out.println("Jenis pakaian tidak valid.");
            return;
        }

        String name = readString("Nama Pakaian: ");
        String size = readString("Ukuran (S/M/L/XL): ");
        String color = readString("Warna: ");
        double price = readDouble("Harga Sewa per Hari (Rp): ");
        int stock = readInt("Stok Awal: ");

        System.out.println("Pilih Kategori:");
        for (int i = 0; i < categories.size(); i++) {
            System.out.println((i + 1) + ". " + categories.get(i).getCategoryName());
        }
        int catIdx = readInt("Nomor Kategori: ") - 1;
        if (catIdx < 0 || catIdx >= categories.size()) {
            System.out.println("Kategori tidak valid.");
            return;
        }
        ClothingCategory selectedCat = categories.get(catIdx);

        Clothing clothing = null;
        if (type == 1) {
            String style = readString("Model Dress (misal: A-Line, Ballgown): ");
            clothing = new Dress(nextClothingId++, name, size, color, price, stock, selectedCat, style);
        } else if (type == 2) {
            double dryCleanFee = readDouble("Biaya Dry Cleaning (Rp): ");
            clothing = new Suit(nextClothingId++, name, size, color, price, stock, selectedCat, dryCleanFee);
        } else if (type == 3) {
            String theme = readString("Tema Kostum: ");
            double accFee = readDouble("Biaya Aksesori (Rp): ");
            clothing = new Costume(nextClothingId++, name, size, color, price, stock, selectedCat, theme, accFee);
        }

        admin.addClothing(clothing);
        System.out.println("Pakaian berhasil ditambahkan ke inventaris!");
    }

    private static void handleAdjustStock(Admin admin) {
        List<Clothing> inv = admin.getInventory();
        if (inv.isEmpty()) {
            System.out.println("Inventaris kosong.");
            return;
        }
        displayClothingList(inv);
        int idx = readInt("Pilih nomor pakaian: ") - 1;
        if (idx < 0 || idx >= inv.size()) {
            System.out.println("Nomor pakaian tidak valid.");
            return;
        }
        int qty = readInt("Jumlah penyesuaian (+ untuk tambah, - untuk kurang): ");
        String note = readString("Catatan penyesuaian: ");
        admin.adjustStock(inv.get(idx), qty, note);
        System.out.println("Stok berhasil disesuaikan.");
    }

    private static void handleProcessReturn(Admin admin) {
        List<Rental> activeRentals = new ArrayList<>();
        for (Rental r : allRentals) {
            if (r.getStatus().equals("RENTED")) {
                activeRentals.add(r);
            }
        }
        if (activeRentals.isEmpty()) {
            System.out.println("Tidak ada transaksi sewa yang berstatus RENTED.");
            return;
        }

        System.out.println("--- DAFTAR SEWA AKTIF ---");
        for (int i = 0; i < activeRentals.size(); i++) {
            Rental r = activeRentals.get(i);
            System.out.printf(Locale.US, "%d. Sewa #%d | Customer: %s | Rencana Kembali: %s | Sisa Tagihan: Rp%,.0f%n",
                    (i + 1), r.getRentalId(), r.getCustomer().getName(),
                    r.getPlannedReturnDate(), r.getOutstandingAmount());
        }

        int idx = readInt("Pilih nomor transaksi yang dikembalikan: ") - 1;
        if (idx < 0 || idx >= activeRentals.size()) {
            System.out.println("Pilihan tidak valid.");
            return;
        }
        Rental selectedRental = activeRentals.get(idx);

        String dateStr = readString("Tanggal pengembalian (YYYY-MM-DD, kosongkan untuk hari ini): ");
        LocalDate returnDate = dateStr.isEmpty() ? LocalDate.now() : LocalDate.parse(dateStr, DateTimeFormatter.ISO_LOCAL_DATE);
        LocalDateTime returnDateTime = returnDate.atTime(10, 0);

        String condition = readString("Kondisi pakaian saat kembali (misal: Baik / Rusak Ringan): ");
        String notes = readString("Catatan pengembalian: ");

        RentalReturn rentalReturn = new RentalReturn(selectedRental, returnDateTime, condition, notes);
        admin.processReturn(rentalReturn);

        double outstanding = selectedRental.getOutstandingAmount();
        if (outstanding > 0) {
            System.out.printf(Locale.US, "Terdapat sisa tagihan/denda sebesar Rp%,.0f. Proses pembayaran tunai sekarang? (y/n): ", outstanding);
            if (readString("").equalsIgnoreCase("y")) {
                double cash = readDouble("Uang tunai diterima (Rp): ");
                Payment payFee = new CashPayment(selectedRental, outstanding, cash);
                if (!payFee.processPayment()) {
                    System.out.println("Pembayaran denda gagal (uang tunai kurang).");
                }
            }
        }
    }

    private static void showCustomerMenu(Customer customer) {
        System.out.println("=== MENU CUSTOMER (" + customer.getName() + ") ===");
        System.out.println("1. Lihat Katalog Pakaian");
        System.out.println("2. Buat Transaksi Sewa Baru");
        System.out.println("3. Bayar Tagihan Sewa");
        System.out.println("4. Lihat Riwayat Sewa & Invoice");
        System.out.println("5. Update Profil");
        System.out.println("0. Logout");
        int choice = readInt("Pilih menu: ");

        switch (choice) {
            case 1:
                displayClothingList(mainAdmin.getInventory());
                break;
            case 2:
                handleCreateRental(customer);
                break;
            case 3:
                handlePayment(customer);
                break;
            case 4:
                handleViewHistory(customer);
                break;
            case 5:
                customer.updateProfile();
                System.out.println("Profil berhasil diperbarui.");
                break;
            case 0:
                loggedInUser = null;
                System.out.println("Berhasil logout.");
                break;
            default:
                System.out.println("Pilihan tidak valid.");
        }
    }

    private static void handleCreateRental(Customer customer) {
        List<Clothing> catalog = mainAdmin.getInventory();
        if (catalog.isEmpty()) {
            System.out.println("Katalog pakaian masih kosong.");
            return;
        }

        Rental rental = customer.createRental();
        int days = readInt("Durasi sewa (hari): ");
        boolean adding = true;

        while (adding) {
            displayClothingList(catalog);
            int idx = readInt("Pilih nomor pakaian yang ingin disewa: ") - 1;
            if (idx < 0 || idx >= catalog.size()) {
                System.out.println("Nomor pakaian tidak valid.");
                continue;
            }
            int qty = readInt("Jumlah unit: ");
            try {
                rental.addItem(catalog.get(idx), days, qty);
                System.out.println("Item berhasil ditambahkan ke keranjang sewa!");
            } catch (Exception e) {
                System.out.println("Gagal menambah item: " + e.getMessage());
            }

            adding = readString("Tambah pakaian lain ke transaksi ini? (y/n): ").equalsIgnoreCase("y");
        }

        if (rental.getItems().isEmpty()) {
            System.out.println("Transaksi dibatalkan karena tidak ada item.");
            return;
        }

        allRentals.add(rental);
        Invoice invoice = new Invoice(rental);
        invoice.print();

        if (readString("Lanjutkan ke pembayaran sekarang? (y/n): ").equalsIgnoreCase("y")) {
            processPaymentForRental(rental);
        }
    }

    private static void handlePayment(Customer customer) {
        List<Rental> unpaid = new ArrayList<>();
        for (Rental r : customer.viewRentalHistory()) {
            if (!r.getItems().isEmpty() && r.getOutstandingAmount() > 0) {
                unpaid.add(r);
            }
        }
        if (unpaid.isEmpty()) {
            System.out.println("Tidak ada tagihan yang perlu dibayar.");
            return;
        }

        System.out.println("--- DAFTAR TAGIHAN BELUM LUNAS ---");
        for (int i = 0; i < unpaid.size(); i++) {
            Rental r = unpaid.get(i);
            System.out.printf(Locale.US, "%d. Sewa #%d | Status: %s | Sisa Tagihan: Rp%,.0f%n",
                    (i + 1), r.getRentalId(), r.getStatus(), r.getOutstandingAmount());
        }

        int idx = readInt("Pilih nomor tagihan: ") - 1;
        if (idx < 0 || idx >= unpaid.size()) {
            System.out.println("Pilihan tidak valid.");
            return;
        }
        processPaymentForRental(unpaid.get(idx));
    }

    private static void processPaymentForRental(Rental rental) {
        System.out.printf(Locale.US, "Sisa Tagihan Sewa #%d: Rp%,.0f%n",
                rental.getRentalId(), rental.getOutstandingAmount());
        double amount = readDouble("Nominal yang akan dibayar (bisa DP/cicil/lunas): ");

        System.out.println("Metode Pembayaran: 1. Tunai (Cash) | 2. Transfer Bank | 3. E-Wallet");
        int method = readInt("Pilih metode (1-3): ");

        Payment payment = null;
        if (method == 1) {
            double cashReceived = readDouble("Uang tunai diserahkan (Rp): ");
            payment = new CashPayment(rental, amount, cashReceived);
        } else if (method == 2) {
            String bank = readString("Nama Bank (misal: BCA/Mandiri/BNI): ");
            payment = new TransferPayment(rental, amount, bank);
        } else if (method == 3) {
            String provider = readString("Provider E-Wallet (misal: DANA/OVO/GoPay): ");
            payment = new EWalletPayment(rental, amount, provider);
        } else {
            System.out.println("Metode pembayaran tidak valid.");
            return;
        }

        if (payment.processPayment()) {
            System.out.printf(Locale.US, "Sisa tagihan sekarang: Rp%,.0f%n", rental.getOutstandingAmount());
        } else {
            System.out.println("Pembayaran gagal! Periksa kembali nominal atau uang tunai.");
        }
    }

    private static void handleViewHistory(Customer customer) {
        List<Rental> history = customer.viewRentalHistory();
        if (history.isEmpty()) {
            System.out.println("Belum ada riwayat penyewaan.");
            return;
        }
        for (Rental r : history) {
            if (!r.getItems().isEmpty()) {
                Invoice inv = new Invoice(r);
                inv.print();
                System.out.printf(Locale.US, "Status: %s | Rencana Kembali: %s | Sisa Tagihan: Rp%,.0f%n",
                        r.getStatus(), r.getPlannedReturnDate(), r.getOutstandingAmount());
            }
        }
    }

    private static void displayClothingList(List<Clothing> list) {
        if (list.isEmpty()) {
            System.out.println("Belum ada data pakaian.");
            return;
        }
        System.out.println("--- DAFTAR PAKAIAN ---");
        for (int i = 0; i < list.size(); i++) {
            Clothing c = list.get(i);
            String extra = "";
            if (c instanceof Dress) {
                extra = "Style: " + ((Dress) c).getDressStyle();
            } else if (c instanceof Suit) {
                extra = String.format(Locale.US, "Biaya Dry Clean: Rp%,.0f", ((Suit) c).getDryCleaningFee());
            } else if (c instanceof Costume) {
                extra = String.format(Locale.US, "Tema: %s | Biaya Aksesori: Rp%,.0f",
                        ((Costume) c).getTheme(), ((Costume) c).getAccessoryFee());
            }
            System.out.printf(Locale.US, "%d. [%s] %s (%s, %s) | Tarif: Rp%,.0f/hari | Stok: %d | %s%n",
                    (i + 1), c.getCategory().getCategoryName(), c.getClothingName(),
                    c.getSize(), c.getColor(), c.getRentalPrice(), c.getStock(), extra);
        }
    }

    private static String readString(String prompt) {
        if (!prompt.isEmpty()) System.out.print(prompt);
        return scanner.nextLine().trim();
    }

    private static int readInt(String prompt) {
        while (true) {
            System.out.print(prompt);
            String line = scanner.nextLine().trim();
            try {
                return Integer.parseInt(line);
            } catch (NumberFormatException e) {
                System.out.println("Masukkan angka bulat yang valid!");
            }
        }
    }

    private static double readDouble(String prompt) {
        while (true) {
            System.out.print(prompt);
            String line = scanner.nextLine().trim();
            try {
                return Double.parseDouble(line);
            } catch (NumberFormatException e) {
                System.out.println("Masukkan nominal angka yang valid!");
            }
        }
    }
}