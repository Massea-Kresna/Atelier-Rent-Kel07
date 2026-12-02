<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');

function println(string $text): void { echo $text, PHP_EOL; }
function echoPrint(string $text): void { echo $text; }
function javaPrintf(string $format, mixed ...$args): void {
    $index = 0;
    $format = preg_replace_callback('/%,\.0f|%s|%d/', function ($match) use (&$index, &$args) {
        if ($match[0] === '%,.0f') {
            $args[$index] = number_format($args[$index], 0, '.', ',');
            $index++;
            return '%s';
        }
        $index++;
        return $match[0];
    }, $format);
    printf($format, ...$args);
}

abstract class User {
    private static int $nextId = 1;
    private int $userId;
    private string $name;
    private string $email;
    private string $password;
    private string $phone;
    private string $address;
    private DateTimeImmutable $createdAt;

    public function __construct(string $name, string $email, string $password) {
        $this->userId = self::$nextId++;
        $this->name = $name;
        $this->email = $email;
        $this->password = $password;
        $this->phone = "";
        $this->address = "";
        $this->createdAt = new DateTimeImmutable();
    }

    public function login(string $email, string $password) : bool {
        return $this->email === $email && $this->password === $password;
    }

    public function updateProfile(?array $profile = null) : void {
        if ($profile === null) {
            if (PHP_SAPI !== 'cli') {
                throw new InvalidArgumentException("Data profil diperlukan.");
            }
            $profile = [];
            foreach (["name" => "Nama baru: ", "phone" => "Nomor telepon: ", "address" => "Alamat: "] as $field => $prompt) {
                echoPrint($prompt);
                $value = fgets(STDIN);
                if ($value === false) throw new InvalidArgumentException("Data profil tidak lengkap.");
                $profile[$field] = rtrim($value, "\r\n");
            }
        }
        if ($profile === []) throw new InvalidArgumentException("Data profil diperlukan.");
        foreach ($profile as $field => &$value) {
            if (!in_array($field, ["name", "email", "password", "phone", "address"], true) || !is_string($value)) {
                throw new InvalidArgumentException("Kolom profil tidak valid.");
            }
            if ($field !== "password") $value = trim($value);
            if ((in_array($field, ["name", "email", "password"], true) && $value === "")
                    || ($field === "email" && filter_var($value, FILTER_VALIDATE_EMAIL) === false)) {
                throw new InvalidArgumentException("Data profil tidak valid.");
            }
        }
        unset($value);
        foreach ($profile as $field => $value) $this->{$field} = $value;
    }

    public function __wakeup() : void {
        self::$nextId = max(self::$nextId, $this->userId + 1);
    }

    public function getName() : string { return $this->name; }
    public function getEmail() : string { return $this->email; }
    public function getUserId() : int { return $this->userId; }
    public function getPhone() : string { return $this->phone; }
    public function getAddress() : string { return $this->address; }
    public function getCreatedAt() : DateTimeImmutable { return $this->createdAt; }
    abstract public function getRole() : string;
}

class Customer extends User {
    private array $rentals = [];

    public function __construct(string $name, string $email, string $password) {
        parent::__construct($name, $email, $password);
    }

    public function createRental(Clothing $clothing, int $days, int $qty = 1) : Rental {
        $rental = new Rental($this, $clothing, $days, $qty);
        $this->rentals[] = $rental;
        return $rental;
    }

    public function viewRentalHistory() : array {
        return $this->rentals;
    }

    public function getRole() : string { return "Customer"; }
}

class Admin extends User {
    private array $managedLogs = [];
    private array $inventory = [];

    public function __construct(string $name, string $email, string $password) {
        parent::__construct($name, $email, $password);
    }

    public function addClothing(?Clothing $c) : void {
        if ($c == null || in_array($c, $this->inventory, true)) {
            throw new InvalidArgumentException("Baju kosong atau sudah terdaftar.");
        }
        $this->inventory[] = $c;
        $log = new InventoryLog($c, $this, "DAFTAR", $c->getStock(), "Stok awal");
        $this->managedLogs[] = $log;
        $log->record();
    }

    // Positive qty adds stock; negative qty reduces stock.
    public function adjustStock(?Clothing $c, int $qty, string $note) : void {
        if (!in_array($c, $this->inventory, true) || $qty == 0 || $qty == -2147483648) {
            throw new InvalidArgumentException("Baju belum terdaftar atau jumlah tidak valid.");
        }
        if ($qty > 0) $c->increaseStock($qty);
        else $c->reduceStock(-$qty);
        $log = new InventoryLog($c, $this, "PENYESUAIAN", $qty, $note);
        $this->managedLogs[] = $log;
        $log->record();
    }

    public function processReturn(RentalReturn $r) : void {
        $r->finalizeReturn();
        foreach ($r->getRental()->getItems() as $item) {
            $log = new InventoryLog($item->getClothing(), $this,
                    "PENGEMBALIAN", $item->getQuantity(), "Baju dikembalikan");
            $this->managedLogs[] = $log;
            $log->record();
        }
    }

    public function getInventory() : array { return $this->inventory; }
    public function getManagedLogs() : array { return $this->managedLogs; }
    public function getRole() : string { return "Admin"; }
}

abstract class Clothing {
    private int $clothingId;
    private string $clothingName;
    private string $size;
    private string $color;
    private int $stock;
    private float $rentalPrice = 0.0;
    private string $condition;
    private string $description;
    private ClothingCategory $category;

    public function __construct(int $id, string $name, string $size, string $color, float $price, int $stock, ?ClothingCategory $category) {
        if ($stock < 0 || $stock > 2147483647 || $category == null) {
            throw new InvalidArgumentException("Stok atau kategori tidak valid.");
        }
        $this->clothingId = $id;
        $this->clothingName = $name;
        $this->size = $size;
        $this->color = $color;
        $this->setRentalPrice($price);
        $this->stock = $stock;
        $this->category = $category;
        $this->condition = "Baik";
        $this->description = "";
    }

    public function __unserialize(array $data) : void {
        foreach ($data as $key => $value) {
            $parts = explode("\0", $key);
            $field = end($parts);
            $scope = count($parts) === 3 ? $parts[1] : static::class;
            if ($scope === self::class && $field === "rentalPricePerDay") {
                $this->setRentalPrice($value);
                continue;
            }
            $property = new ReflectionProperty($scope, $field);
            $property->setAccessible(true);
            $property->setValue($this, $value);
        }
    }

    public function isAvailable(int $qty) : bool { return $qty > 0 && $this->stock >= $qty; }

    public function reduceStock(int $qty) : void {
        if (!$this->isAvailable($qty)) {
            throw new InvalidArgumentException("Jumlah tidak valid atau stok tidak cukup.");
        }
        $this->stock -= $qty;
    }

    public function increaseStock(int $qty) : void {
        if ($qty <= 0 || $this->stock > 2147483647 - $qty) {
            throw new InvalidArgumentException("Penambahan stok tidak valid.");
        }
        $this->stock += $qty;
    }

    public function getClothingId() : int { return $this->clothingId; }
    public function getClothingName() : string { return $this->clothingName; }
    public function getSize() : string { return $this->size; }
    public function getColor() : string { return $this->color; }
    public function getStock() : int { return $this->stock; }
    public function getCondition() : string { return $this->condition; }
    public function getDescription() : string { return $this->description; }
    public function getCategory() : ClothingCategory { return $this->category; }
    // Identity stays fixed so references in rental history remain stable.
    public function setClothingName(string $name) : void { $this->clothingName = $name; }
    public function setSize(string $size) : void { $this->size = $size; }
    public function setColor(string $color) : void { $this->color = $color; }
    public function setStock(int $stock) : void {
        if ($stock < 0 || $stock > 2147483647) {
            throw new InvalidArgumentException("Stok tidak valid.");
        }
        $this->stock = $stock;
    }
    public function setCondition(string $condition) : void { $this->condition = $condition; }
    public function setDescription(string $description) : void { $this->description = $description; }
    public function setCategory(ClothingCategory $category) : void { $this->category = $category; }
    public function getRentalPrice() : float { return $this->rentalPrice; }
    public function setRentalPrice(float $price) : void {
        if (!is_finite($price) || $price < 0) {
            throw new InvalidArgumentException("Tarif harus angka nonnegatif.");
        }
        $this->rentalPrice = $price;
    }

    abstract public function displayDetails() : void;
}

class ClothingCategory {
    private int $categoryId;
    private string $categoryName;
    private string $description;

    public function __construct(int $id, string $name, string $description) {
        $this->categoryId = $id;
        $this->categoryName = $name;
        $this->description = $description;
    }

    public function getCategoryId() : int { return $this->categoryId; }
    public function getCategoryName() : string { return $this->categoryName; }
    public function getDescription() : string { return $this->description; }
    public function setCategoryName(string $name) : void { $this->categoryName = $name; }
    public function setDescription(string $description) : void { $this->description = $description; }
}

class Dress extends Clothing {
    private string $dressStyle;

    public function __construct(int $id, string $name, string $size, string $color, float $price, int $stock, ?ClothingCategory $category, string $style) {
        parent::__construct($id, $name, $size, $color, $price, $stock, $category);
        $this->dressStyle = $style;
    }

    public function getDressStyle() : string { return $this->dressStyle; }
    public function displayDetails() : void {}
}

class Suit extends Clothing {
    private float $dryCleaningFee = 0.0;

    public function __construct(int $id, string $name, string $size, string $color, float $price, int $stock, ?ClothingCategory $category, float $fee) {
        parent::__construct($id, $name, $size, $color, $price, $stock, $category);
        if (!is_finite($fee) || $fee < 0) {
            throw new InvalidArgumentException("Biaya cuci tidak valid.");
        }
        $this->dryCleaningFee = $fee;
    }

    public function getDryCleaningFee() : float { return $this->dryCleaningFee; }
    public function displayDetails() : void {}
}

class Costume extends Clothing {
    private string $theme;
    private float $accessoryFee = 0.0;

    public function __construct(int $id, string $name, string $size, string $color, float $price, int $stock, ?ClothingCategory $category, string $theme, float $fee) {
        parent::__construct($id, $name, $size, $color, $price, $stock, $category);
        if (!is_finite($fee) || $fee < 0) {
            throw new InvalidArgumentException("Biaya aksesori tidak valid.");
        }
        $this->theme = $theme;
        $this->accessoryFee = $fee;
    }

    public function getTheme() : string { return $this->theme; }
    public function getAccessoryFee() : float { return $this->accessoryFee; }
    public function displayDetails() : void {}
}

class Rental {
    private static int $nextId = 1;
    private int $rentalId;
    private Customer $customer;
    private DateTimeImmutable $rentalDate;
    private DateTimeImmutable $plannedReturnDate;
    private ?DateTimeImmutable $actualReturnDate = null;
    private string $status = "DRAFT";
    private float $totalPrice = 0.0;
    private DateTimeImmutable $createdAt;
    private array $items = [];
    private ?Invoice $invoice = null;
    private array $payments = [];
    private ?RentalReturn $return = null;
    private float $returnFee = 0.0;
    // Legacy sessions stored only an aggregate; retain it without inventing Payment history.
    private float $openingPaidAmount = 0.0;

    public function __construct(Customer $customer, Clothing $clothing, int $days, int $qty = 1) {
        $this->rentalId = self::$nextId++;
        $this->customer = $customer;
        $this->rentalDate = new DateTimeImmutable("today");
        $this->plannedReturnDate = $this->rentalDate;
        $this->createdAt = new DateTimeImmutable();
        $this->addItem($clothing, $days, $qty);
        new Invoice($this);
    }

    public function __wakeup() : void {
        self::$nextId = max(self::$nextId, $this->rentalId + 1);
    }

    public function __unserialize(array $data) : void {
        foreach ($data as $key => $value) {
            $field = substr($key, strrpos($key, "\0") + 1);
            if ($field === "paidAmount") $field = "openingPaidAmount";
            $this->{$field} = $value;
        }
        $this->__wakeup();
    }

    public function addItem(?Clothing $c, int $days, int $qty = 1) : void {
        if ($this->getPaidAmount() > 0 || $this->status === "RETURNED") {
            throw new LogicException("Isi sewa tidak dapat diubah lagi.");
        }
        if ($c == null || $days <= 0 || !$c->isAvailable($qty)) {
            throw new InvalidArgumentException("Baju, durasi, atau jumlah tidak valid.");
        }
        // All items in one transaction must share the same return schedule.
        if (!empty($this->items) && $days != $this->items[0]->getRentalDays()) {
            throw new InvalidArgumentException("Durasi semua item harus sama.");
        }
        $planned = $this->rentalDate->modify("+" . $days . " days");
        $item = new RentalItem(count($this->items) + 1, $c, $days, $qty);
        if (!is_finite($this->calculateTotal() + $item->calculateSubtotal())) {
            throw new InvalidArgumentException("Total biaya terlalu besar.");
        }
        $c->reduceStock($qty);
        $this->items[] = $item;
        $this->plannedReturnDate = $planned;
        $this->updateStatus("RENTED");
        $this->calculateTotal();
    }

    public function calculateTotal() : float {
        $this->totalPrice = 0;
        foreach ($this->items as $item) $this->totalPrice += $item->calculateSubtotal();
        return $this->totalPrice;
    }

    public function updateStatus(string $status) : void {
        if ($status !== "RENTED" && $status !== "RETURNED") {
            throw new InvalidArgumentException("Status tidak dikenal.");
        }
        if (empty($this->items) || $this->status === "RETURNED"
                || ($status === "RETURNED" && $this->return === null)) {
            throw new LogicException("Perubahan status tidak sesuai alur sewa.");
        }
        $this->status = $status;
    }

    public function registerInvoice(Invoice $invoice) : void {
        if (($this->invoice !== null && $this->invoice !== $invoice) || $invoice->getRental() !== $this) {
            throw new LogicException("Sewa hanya memiliki satu invoice.");
        }
        $this->invoice = $invoice;
    }

    public function registerPayment(Payment $payment) : void {
        if ($payment->getRental() !== $this || in_array($payment, $this->payments, true)) {
            throw new LogicException("Pembayaran tidak sesuai sewa atau sudah tercatat.");
        }
        foreach ($this->payments as $existing) {
            if ($existing->getPaymentId() === $payment->getPaymentId()) {
                throw new LogicException("Pembayaran sudah tercatat.");
            }
        }
        $this->payments[] = $payment;
    }

    public function getOutstandingAmount() : float {
        return $this->calculateTotal() + $this->returnFee - $this->getPaidAmount();
    }

    public function completeReturn(RentalReturn $return) : void {
        if ($return->getRental() !== $this || !$return->isFinalizing()
                || $this->status !== "RENTED" || $this->return !== null) {
            throw new LogicException("Pengembalian tidak valid atau sudah diproses.");
        }
        $date = $return->getReturnDate()->setTime(0, 0);
        $fee = $return->calculateTotalFee();
        if ($date < $this->rentalDate || !is_finite($fee) || $fee < 0) {
            throw new LogicException("Pengembalian tidak valid.");
        }
        // Preflight the whole restock, including multiple items of the same garment.
        $restock = [];
        foreach ($this->items as $item) {
            $clothing = $item->getClothing();
            $key = spl_object_id($clothing);
            $quantity = ($restock[$key][1] ?? 0) + $item->getQuantity();
            if ($quantity > 2147483647 - $clothing->getStock()) {
                throw new LogicException("Stok pengembalian terlalu besar.");
            }
            $restock[$key] = [$clothing, $quantity];
        }
        foreach ($restock as [$clothing, $quantity]) $clothing->increaseStock($quantity);
        $this->actualReturnDate = $date;
        $this->returnFee = $fee;
        $this->return = $return;
        $this->updateStatus("RETURNED");
    }

    public function restoreReturn(RentalReturn $return) : void {
        if ($return->getRental() !== $this || $this->status !== "RETURNED"
                || ($this->return !== null && $this->return !== $return)
                || $this->actualReturnDate != $return->getReturnDate()->setTime(0, 0)
                || $this->returnFee !== $return->getTotalFee()) {
            throw new LogicException("Riwayat pengembalian tidak sesuai sewa.");
        }
        $this->return = $return;
    }

    public function getRentalId() : int { return $this->rentalId; }
    public function getCustomer() : Customer { return $this->customer; }
    public function getRentalDate() : DateTimeImmutable { return $this->rentalDate; }
    public function getPlannedReturnDate() : DateTimeImmutable { return $this->plannedReturnDate; }
    public function getActualReturnDate() : ?DateTimeImmutable { return $this->actualReturnDate; }
    public function getCreatedAt() : DateTimeImmutable { return $this->createdAt; }
    public function getStatus() : string { return $this->status; }
    public function getItems() : array { return $this->items; }
    public function getInvoice() : Invoice {
        if ($this->invoice === null) new Invoice($this);
        return $this->invoice;
    }
    /** @return Payment[] Attempts are absent until checkout chooses a payment method. */
    public function getPayments() : array { return $this->payments; }
    public function getReturn() : ?RentalReturn { return $this->return; }
    public function getPaidAmount() : float {
        $total = $this->openingPaidAmount;
        foreach ($this->payments as $payment) {
            if ($payment->getPaymentStatus() === "PAID") $total += $payment->getAmount();
        }
        return $total;
    }
    public function getReturnFee() : float { return $this->returnFee; }
}

class RentalItem {
    private int $rentalItemId;
    private Clothing $clothing;
    private int $quantity;
    private int $rentalDays;
    private float $pricePerDay = 0.0;
    private float $subtotal = 0.0;
    private float $additionalFee = 0.0;

    public function __construct(int $id, ?Clothing $c, int $days, int $qty) {
        if ($c == null || $days <= 0 || $qty <= 0) {
            throw new InvalidArgumentException("Data item tidak valid.");
        }
        $this->rentalItemId = $id;
        $this->clothing = $c;
        $this->quantity = $qty;
        $this->rentalDays = $days;
        // Snapshot daily rate at booking time so later price updates do not alter past rentals.
        $this->pricePerDay = $c->getRentalPrice();
        $this->additionalFee = 0;
        // Surcharges apply once per garment, not per day.
        if ($c instanceof Suit) {
            $this->additionalFee = $c->getDryCleaningFee() * $qty;
        } else if ($c instanceof Costume) {
            $this->additionalFee = $c->getAccessoryFee() * $qty;
        }
        if (!is_finite($this->calculateSubtotal())) {
            throw new InvalidArgumentException("Subtotal terlalu besar.");
        }
    }

    public function calculateSubtotal() : float {
        $this->subtotal = $this->pricePerDay * $this->rentalDays * $this->quantity + $this->additionalFee;
        return $this->subtotal;
    }

    public function getRentalItemId() : int { return $this->rentalItemId; }
    public function getClothing() : Clothing { return $this->clothing; }
    public function getQuantity() : int { return $this->quantity; }
    public function getRentalDays() : int { return $this->rentalDays; }
    public function getPricePerDay() : float { return $this->pricePerDay; }
    public function getAdditionalFee() : float { return $this->additionalFee; }
}

class InventoryLog {
    private static int $nextId = 1;
    private int $inventoryLogId;
    private Clothing $clothing;
    private Admin $admin;
    private string $changeType;
    private int $quantityChanged;
    private string $notes;
    private DateTimeImmutable $createdAt;

    public function __construct(?Clothing $c, Admin $admin, string $type, int $qty, string $notes) {
        $this->inventoryLogId = self::$nextId++;
        $this->clothing = $c;
        $this->admin = $admin;
        $this->changeType = $type;
        $this->quantityChanged = $qty;
        $this->notes = $notes;
        $this->createdAt = new DateTimeImmutable();
    }
    public function __wakeup() : void {
        self::$nextId = max(self::$nextId, $this->inventoryLogId + 1);
    }


    public function record() : void {
        println("Log " . $this->inventoryLogId . " | " . $this->changeType . " | "
                . $this->clothing->getClothingName() . " | jumlah: " . $this->quantityChanged
                . " | admin: " . $this->admin->getName() . " | " . $this->notes);
    }

    public function getInventoryLogId() : int { return $this->inventoryLogId; }
    public function getClothing() : Clothing { return $this->clothing; }
    public function getAdmin() : Admin { return $this->admin; }
    public function getChangeType() : string { return $this->changeType; }
    public function getQuantityChanged() : int { return $this->quantityChanged; }
    public function getNotes() : string { return $this->notes; }
    public function getCreatedAt() : DateTimeImmutable { return $this->createdAt; }
}

abstract class Payment {
    private static int $nextId = 1;
    private int $paymentId;
    private Rental $rental;
    private ?DateTimeImmutable $paymentDate = null;
    private float $amount = 0.0;
    private string $paymentStatus;

    public function __construct(?Rental $rental, float $amount) {
        if ($rental == null || !is_finite($amount) || $amount <= 0) {
            throw new InvalidArgumentException("Data pembayaran tidak valid.");
        }
        $this->paymentId = self::$nextId++;
        $this->rental = $rental;
        $this->amount = $amount;
        $this->paymentStatus = "PENDING";
        $rental->registerPayment($this);
    }

    public function __wakeup() : void {
        self::$nextId = max(self::$nextId, $this->paymentId + 1);
    }

    abstract public function processPayment() : bool;
    abstract public function getPaymentMethod() : string;

    protected function finishPayment() : bool {
        if ($this->paymentStatus === "PAID") return false;
        if (!in_array($this, $this->rental->getPayments(), true)
                || $this->amount > $this->rental->getOutstandingAmount()) {
            return false;
        }
        $this->paymentDate = new DateTimeImmutable();
        $this->paymentStatus = "PAID";
        javaPrintf( "%s berhasil (simulasi): Rp%,.0f\n",
                $this->getPaymentMethod(), $this->amount);
        return true;
    }

    public function getPaymentId() : int { return $this->paymentId; }
    public function getRental() : Rental { return $this->rental; }
    public function getPaymentDate() : ?DateTimeImmutable { return $this->paymentDate; }
    public function getAmount() : float { return $this->amount; }
    public function getPaymentStatus() : string { return $this->paymentStatus; }
}

class CashPayment extends Payment {
    private float $cashReceived = 0.0;

    public function __construct(?Rental $rental, float $amount, float $cashReceived) {
        parent::__construct($rental, $amount);
        $this->cashReceived = $cashReceived;
    }

    public function processPayment() : bool {
        if (!is_finite($this->cashReceived) || $this->cashReceived < $this->getAmount()) return false;
        if (!$this->finishPayment()) return false;
        javaPrintf( "Kembalian: Rp%,.0f\n", $this->cashReceived - $this->getAmount());
        return true;
    }

    public function getPaymentMethod() : string { return "Tunai"; }
}

class TransferPayment extends Payment {
    private ?string $bankName;

    public function __construct(?Rental $rental, float $amount, ?string $bankName) {
        parent::__construct($rental, $amount);
        $this->bankName = $bankName;
    }

    public function processPayment() : bool {
        if ($this->bankName == null || trim($this->bankName) === "") return false;
        return $this->finishPayment();
    }

    public function getPaymentMethod() : string { return "Transfer " . $this->bankName; }
}

class EWalletPayment extends Payment {
    private ?string $provider;

    public function __construct(?Rental $rental, float $amount, ?string $provider) {
        parent::__construct($rental, $amount);
        $this->provider = $provider;
    }

    public function processPayment() : bool {
        if ($this->provider == null || trim($this->provider) === "") return false;
        return $this->finishPayment();
    }

    public function getPaymentMethod() : string { return "E-Wallet " . $this->provider; }
}

class Invoice {
    private int $invoiceId;
    private Rental $rental;
    private string $invoiceNumber;
    private DateTimeImmutable $issueDate;
    private float $totalAmount = 0.0;

    public function __construct(?Rental $rental) {
        if ($rental === null) throw new InvalidArgumentException("Sewa diperlukan.");
        $this->invoiceId = $rental->getRentalId();
        $this->rental = $rental;
        $this->issueDate = new DateTimeImmutable();
        $this->totalAmount = $rental->calculateTotal();
        $this->invoiceNumber = $this->generateInvoiceNumber();
        $rental->registerInvoice($this);
    }

    public function __wakeup() : void {
        $this->rental->registerInvoice($this);
    }

    public function generateInvoiceNumber() : string { return "INV-" . $this->invoiceId; }
    public function getInvoiceNumber() : string { return $this->invoiceNumber; }
    public function getRental() : Rental { return $this->rental; }
    public function getIssueDate() : DateTimeImmutable { return $this->issueDate; }
    public function getTotalAmount() : float {
        return $this->totalAmount = $this->rental->calculateTotal();
    }
    public function print() : void {
        println("\n=== INVOICE " . $this->invoiceNumber . " ===");
        println("Customer: " . $this->rental->getCustomer()->getName());
        foreach ($this->rental->getItems() as $item) {
            javaPrintf( "%s | %d baju x %d hari x Rp%,.0f"
                            . " + biaya Rp%,.0f = Rp%,.0f\n",
                    $item->getClothing()->getClothingName(), $item->getQuantity(),
                    $item->getRentalDays(), $item->getPricePerDay(),
                    $item->getAdditionalFee(), $item->calculateSubtotal());
        }
        javaPrintf( "Total sewa: Rp%,.0f\n", $this->getTotalAmount());
        println("Denda pengembalian, jika ada, dicatat terpisah.");
    }
}

class RentalReturn {
    private int $returnId;
    private Rental $rental;
    private DateTimeImmutable $returnDate;
    private string $conditionOnReturn;
    private float $totalFee = 0.0;
    private string $notes;

    private bool $finalizing = false;
    public function __construct(?Rental $rental, ?DateTimeImmutable $date, string $condition, string $notes) {
        if ($rental == null || $date == null || $date->setTime(0, 0) < $rental->getRentalDate()) {
            throw new InvalidArgumentException("Tanggal pengembalian tidak valid.");
        }
        $this->returnId = $rental->getRentalId();
        $this->rental = $rental;
        $this->returnDate = $date;
        $this->conditionOnReturn = $condition;
        $this->notes = $notes;
    }

    public function calculateTotalFee() : float {
        $lateDays = (int) $this->rental->getPlannedReturnDate()->diff($this->returnDate->setTime(0, 0))->format("%r%a");
        // Flat late fee of Rp10.000 per overdue day per transaction; damage fees are outside this model.
        $this->totalFee = max(0, $lateDays) * 10000.0;
        return $this->totalFee;
    }

    public function finalizeReturn() : void {
        if ($this->finalizing || $this->rental->getReturn() !== null) {
            throw new LogicException("Pengembalian sudah diproses.");
        }
        $this->finalizing = true;
        try {
            $this->rental->completeReturn($this);
        } finally {
            $this->finalizing = false;
        }
        println("\nPengembalian: " . $this->conditionOnReturn . " | " . $this->notes);
        javaPrintf( "Denda: Rp%,.0f\n", $this->totalFee);
    }

    public function getRental() : Rental { return $this->rental; }
    public function getReturnDate() : DateTimeImmutable { return $this->returnDate; }
    public function isFinalizing() : bool { return $this->finalizing; }
    public function getConditionOnReturn() : string { return $this->conditionOnReturn; }
    public function getNotes() : string { return $this->notes; }
    public function getTotalFee() : float { return $this->totalFee; }
}

class Main {
    public static function main(array $args) : void {
        $admin = new Admin("Admin Reka", "admin@contoh.test", "contoh-admin");
        $customer = new Customer("Reka", "reka@contoh.test", "contoh-customer");
        println("Login customer: " . ($customer->login("reka@contoh.test", "contoh-customer") ? "true" : "false"));

        $pengguna = [$admin, $customer];
        foreach ($pengguna as $user) {
            println($user->getName() . " berperan sebagai " . $user->getRole());
        }

        $formal = new ClothingCategory(1, "Formal", "Baju acara resmi");
        $pesta = new ClothingCategory(2, "Pesta", "Baju pesta dan kostum");

        $jasStandar = new Suit(1, "Jas Standar", "L", "Hitam", 100000, 3, $formal, 20000);
        $jasPremium = new Suit(2, "Jas Premium", "L", "Biru", 250000, 2, $formal, 30000);
        $dress = new Dress(3, "Dress Pesta", "M", "Merah", 150000, 2, $pesta, "A-Line");
        $kostum = new Costume(4, "Kostum Bajak Laut", "L", "Cokelat", 80000, 2, $pesta, "Bajak Laut", 15000);

        $admin->addClothing($jasStandar);
        $admin->addClothing($jasPremium);
        $admin->addClothing($dress);
        $admin->addClothing($kostum);
        $admin->adjustStock($jasStandar, 1, "Penambahan satu jas");

        $sewa = $customer->createRental($jasStandar, 2);
        $sewa->addItem($jasPremium, 2);
        $sewa->addItem($dress, 2, 2);
        $sewa->addItem($kostum, 2);

        $invoice = $sewa->getInvoice();
        $invoice->print();

        println("\n=== PEMBAYARAN ===");
        $bayar1 = new CashPayment($sewa, 500000, 550000);
        $bayar2 = new TransferPayment($sewa, 700000, "BCA");
        $bayar3 = new EWalletPayment($sewa, 325000, "DANA");
        $bayar1->processPayment();
        $bayar2->processPayment();
        $bayar3->processPayment();
        println("Tagihan sewa lunas: " . ($sewa->getOutstandingAmount() == 0 ? "true" : "false"));

        $pengembalian = new RentalReturn($sewa,
                $sewa->getPlannedReturnDate()->modify("+1 day")->setTime(10, 0),
                "Baik", "Semua baju dikembalikan lengkap");
        $admin->processReturn($pengembalian);
        $bayarDenda = new CashPayment($sewa, $sewa->getOutstandingAmount(), 10000);
        $bayarDenda->processPayment();

        println("\n=== RIWAYAT SEWA ===");
        foreach ($customer->viewRentalHistory() as $r) {
            println("Sewa #" . $r->getRentalId() . " | " . $r->getStatus());
        }
        println("Stok Jas Standar setelah kembali: " . $jasStandar->getStock());
        println("Sisa tagihan: " . $sewa->getOutstandingAmount());
    }
}

if (php_sapi_name() === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    Main::main($argv ?? []);
}
