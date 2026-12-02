package com.rental.user;

import java.time.LocalDateTime;
import java.util.Scanner;

public abstract class User {
    private String name;
    private String email;
    private String password;
    private String phone;
    private String address;
    private LocalDateTime createdAt;

    public User(String name, String email, String password) {
        this.name = name;
        this.email = email;
        this.password = password;
        this.phone = "";
        this.address = "";
        this.createdAt = LocalDateTime.now();
    }

    public boolean login(String email, String password) {
        return this.email.equals(email) && this.password.equals(password);
    }

    @SuppressWarnings("resource")
    public void updateProfile() {
        Scanner input = new Scanner(System.in);
        System.out.print("Nama baru: ");
        name = input.nextLine();
        System.out.print("Nomor telepon: ");
        phone = input.nextLine();
        System.out.print("Alamat: ");
        address = input.nextLine();
    }

    public String getName() { return name; }
    public String getEmail() { return email; }
    public String getPhone() { return phone; }
    public String getAddress() { return address; }
    public LocalDateTime getCreatedAt() { return createdAt; }

    public abstract String getRole();
}
