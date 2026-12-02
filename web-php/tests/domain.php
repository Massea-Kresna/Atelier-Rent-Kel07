<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/Main.php';

function check(bool $condition, string $message) : void {
    if (!$condition) throw new RuntimeException($message);
}

function rejects(callable $action, string $exception = InvalidArgumentException::class) : void {
    try {
        $action();
    } catch (Throwable $error) {
        if ($error instanceof $exception) return;
        throw new RuntimeException('Unexpected exception: ' . $error::class, 0, $error);
    }
    throw new RuntimeException('Expected ' . $exception);
}

// Model demo output is incidental; leave only the regression result on stdout.
ob_start();
try {
    $category = new ClothingCategory(1, 'Formal', 'Original');
    $category->setCategoryName('Occasion');
    $category->setDescription('Updated');
    check($category->getCategoryId() === 1 && $category->getCategoryName() === 'Occasion'
        && $category->getDescription() === 'Updated', 'Category accessors');

    $customer = new Customer('Customer', 'customer@example.test', 'secret');
    $admin = new Admin('Admin', 'admin@example.test', 'admin-secret');
    rejects(fn() => $customer->updateProfile(['name' => 'Changed', 'email' => 'invalid']));
    check($customer->getName() === 'Customer', 'Profile validation must be atomic');
    rejects(fn() => $customer->updateProfile(['phone' => 123]));
    rejects(fn() => $customer->updateProfile(['userId' => 99]));
    rejects(fn() => $customer->updateProfile([]));
    $customer->updateProfile(['name' => ' Updated ', 'phone' => ' 08123 ', 'address' => ' Jakarta ']);
    check($customer->getName() === 'Updated' && $customer->getPhone() === '08123'
        && $customer->getAddress() === 'Jakarta' && $customer->getCreatedAt() instanceof DateTimeImmutable,
        'Supplied profile data must work without STDIN');
    check($customer->login('customer@example.test', 'secret')
        && !$customer->login('customer@example.test', 'wrong'), 'Login semantics');

    $dress = new Dress(1, 'Dress', 'M', 'Red', 100, 8, $category, 'A-Line');
    $suit = new Suit(2, 'Suit', 'L', 'Black', 50, 6, $category, 20);
    $costume = new Costume(3, 'Costume', 'L', 'Brown', 80, 7, $category, 'Pirate', 15);
    $dress->setClothingName('Updated Dress');
    $dress->setSize('S');
    $dress->setColor('Blue');
    $dress->setCondition('Good');
    $dress->setDescription('Description');
    $dress->setCategory($category);
    $dress->setStock(8);
    check($dress->getClothingId() === 1 && $dress->getClothingName() === 'Updated Dress'
        && $dress->getSize() === 'S' && $dress->getColor() === 'Blue'
        && $dress->getCondition() === 'Good' && $dress->getDescription() === 'Description'
        && $dress->getCategory() === $category, 'Clothing accessors');
    rejects(fn() => $dress->setStock(-1));
    rejects(fn() => $dress->setStock(2147483648));
    rejects(fn() => $dress->setRentalPrice(NAN));
    rejects(fn() => $dress->setRentalPrice(-1));
    check($dress->getStock() === 8 && $dress->getRentalPrice() === 100.0, 'Invalid setters must not mutate state');
    rejects(fn() => new Dress(4, 'Invalid', 'M', 'Red', 100, 2147483648, $category, 'A-Line'));
    foreach ([$dress, $suit, $costume] as $clothing) $admin->addClothing($clothing);

    rejects(fn() => $customer->createRental(), ArgumentCountError::class);
    rejects(fn() => $customer->createRental(null, 2), TypeError::class);
    rejects(fn() => $customer->createRental($dress, 0));
    rejects(fn() => $customer->createRental($dress, -1));
    rejects(fn() => $customer->createRental($dress, 2, 0));
    rejects(fn() => $customer->createRental($dress, 2, -1));
    rejects(fn() => $customer->createRental($dress, 2, 9));
    rejects(fn() => new Rental($customer, $dress, 0));
    check($customer->viewRentalHistory() === [] && $dress->getStock() === 8,
        'Invalid or empty rentals must not enter history or reserve stock');

    $rental = $customer->createRental($dress, 2, 2);
    $invoice = $rental->getInvoice();
    check($customer->viewRentalHistory() === [$rental] && count($rental->getItems()) === 1
        && $dress->getStock() === 6 && $rental->getPayments() === []
        && $rental->getReturn() === null, 'Successful rental publication and checkout lifecycle');
    check($invoice->getTotalAmount() === 400.0, 'Initial invoice total');
    rejects(fn() => new Invoice($rental), LogicException::class);
    rejects(fn() => $rental->addItem($suit, 3));
    rejects(fn() => $rental->addItem(null, 2));
    check($suit->getStock() === 6 && count($rental->getItems()) === 1, 'Invalid additions must be atomic');
    $dress->setRentalPrice(175);
    $rental->addItem($suit, 2);
    $rental->addItem($costume, 2, 2);
    check($rental->getItems()[0]->getPricePerDay() === 100.0
        && $rental->getItems()[0]->calculateSubtotal() === 400.0
        && $rental->getItems()[1]->calculateSubtotal() === 120.0
        && $rental->getItems()[2]->calculateSubtotal() === 350.0,
        'Daily prices must be snapshots and garment surcharges charged once per quantity');
    check($rental->calculateTotal() === 870.0 && $rental->getInvoice() === $invoice
        && $invoice->getTotalAmount() === 870.0, 'One invoice must track later item additions');

    $failedCash = new CashPayment($rental, 100, 1);
    $failedTransfer = new TransferPayment($rental, 100, '');
    $failedWallet = new EWalletPayment($rental, 100, null);
    $overpaid = new CashPayment($rental, 871, 871);
    foreach ([$failedCash, $failedTransfer, $failedWallet, $overpaid] as $payment) {
        check(!$payment->processPayment() && $payment->getPaymentStatus() === 'PENDING'
            && $payment->getPaymentDate() === null, 'Failed attempts must remain typed and unpaid');
    }
    check(count($rental->getPayments()) === 4 && $rental->getPaidAmount() === 0.0
        && $rental->getOutstandingAmount() === 870.0, 'Failed payments must not mutate totals');

    $foreignClothing = new Dress(4, 'Other', 'M', 'White', 200, 2, $category, 'Straight');
    $foreignRental = $customer->createRental($foreignClothing, 1);
    $foreignPayment = new TransferPayment($foreignRental, 50, 'BCA');
    rejects(fn() => $rental->registerPayment($foreignPayment), LogicException::class);
    check($foreignPayment->processPayment() && $foreignRental->getPaidAmount() === 50.0
        && $rental->getPaidAmount() === 0.0 && count($rental->getPayments()) === 4,
        'A foreign payment must never mutate another rental');

    $cash = new CashPayment($rental, 200, 250);
    $bank = new TransferPayment($rental, 300, 'BCA');
    $wallet = new EWalletPayment($rental, 370, 'DANA');
    foreach ([$cash, $bank, $wallet] as $payment) {
        check($payment->processPayment(), 'Every polymorphic payment method must process');
        check(!$payment->processPayment(), 'A successful payment must process exactly once');
        check($payment->getPaymentStatus() === 'PAID' && $payment->getPaymentDate() instanceof DateTimeImmutable,
            'Successful payment metadata');
    }
    check($rental->getPayments() === [$failedCash, $failedTransfer, $failedWallet, $overpaid, $cash, $bank, $wallet]
        && $rental->getPaidAmount() === 870.0 && $rental->getOutstandingAmount() === 0.0,
        'Keep all payment identities exactly once');
    rejects(fn() => $rental->registerPayment($cash), LogicException::class);
    rejects(fn() => $rental->registerPayment(clone $cash), LogicException::class);
    check($rental->getPaidAmount() === 870.0, 'Duplicate payment records must not change totals');
    rejects(fn() => $rental->addItem($suit, 2), LogicException::class);
    check($suit->getStock() === 5, 'Paid rental must not reserve more stock');

    $return = new RentalReturn($rental, $rental->getPlannedReturnDate()->modify('+2 days')->setTime(10, 0), 'Baik', 'Complete');
    rejects(fn() => $rental->completeReturn($return), LogicException::class);
    rejects(fn() => $rental->updateStatus('RETURNED'), LogicException::class);
    rejects(fn() => $rental->restoreReturn($return), LogicException::class);
    check($rental->getReturn() === null && $rental->getStatus() === 'RENTED', 'A constructed return is not finalized');
    $admin->processReturn($return);
    check($rental->getReturn() === $return && $rental->getStatus() === 'RETURNED'
        && $rental->getActualReturnDate() == $return->getReturnDate()->setTime(0, 0)
        && $rental->getReturnFee() === 20000.0 && $rental->getOutstandingAmount() === 20000.0,
        'Finalized return association and flat late fee');
    check($dress->getStock() === 8 && $suit->getStock() === 6 && $costume->getStock() === 7,
        'Return must restore each reserved garment');
    rejects(fn() => $admin->processReturn($return), LogicException::class);
    $duplicateReturn = new RentalReturn($rental, $return->getReturnDate(), 'Baik', 'Duplicate');
    rejects(fn() => $duplicateReturn->finalizeReturn(), LogicException::class);
    check($rental->getReturn() === $return && $dress->getStock() === 8
        && $suit->getStock() === 6 && $costume->getStock() === 7,
        'Double return must not change the association or stock');
    check(count($admin->getManagedLogs()) === 6, 'Exactly one inventory log per stock operation');
    foreach ($admin->getManagedLogs() as $log) {
        check($log instanceof InventoryLog && $log->getAdmin() === $admin, 'Admin logs must be genuine associated objects');
    }
    $fine = new CashPayment($rental, 20000, 20000);
    check($fine->processPayment() && !$fine->processPayment() && $rental->getOutstandingAmount() === 0.0
        && $rental->getPaidAmount() === 20870.0 && $rental->getInvoice() === $invoice
        && $invoice->getTotalAmount() === 870.0, 'A later fine payment must reuse the original rental-only invoice');

    $shared = new Dress(5, 'Shared', 'M', 'Red', 1, 3, $category, 'A-Line');
    $atomic = new Rental($customer, $shared, 1);
    $atomic->addItem($shared, 1);
    $shared->setStock(2147483646);
    $atomicReturn = new RentalReturn($atomic, $atomic->getPlannedReturnDate(), 'Baik', 'Overflow');
    rejects(fn() => $atomicReturn->finalizeReturn(), LogicException::class);
    check($shared->getStock() === 2147483646 && $atomic->getReturn() === null
        && $atomic->getStatus() === 'RENTED', 'Return overflow must not partly restore repeated clothing');
    $shared->setStock(1);
    $atomicReturn->finalizeReturn();
    check($shared->getStock() === 3 && $atomic->getReturn() === $atomicReturn, 'A rejected return can be retried safely');

    $serialized = serialize([$customer, $admin]);
    // Simulate a fresh PHP request: static counters are not included in session serialization.
    foreach ([User::class, Rental::class, InventoryLog::class, Payment::class] as $class) {
        $counter = new ReflectionProperty($class, 'nextId');
        $counter->setAccessible(true);
        $counter->setValue(null, 1);
    }
    [$restoredCustomer, $restoredAdmin] = unserialize($serialized, ['allowed_classes' => true]);
    [$restoredRental, $restoredForeignRental] = $restoredCustomer->viewRentalHistory();
    check($restoredRental->getCustomer() === $restoredCustomer
        && $restoredRental->getInvoice()->getRental() === $restoredRental
        && $restoredRental->getReturn()->getRental() === $restoredRental
        && $restoredRental->getItems()[0]->getClothing() === $restoredAdmin->getInventory()[0]
        && $restoredRental->getPaidAmount() === 20870.0 && $restoredRental->getOutstandingAmount() === 0.0,
        'Session round trip must preserve the graph and balances');
    foreach ($restoredRental->getPayments() as $payment) {
        check($payment->getRental() === $restoredRental, 'Session round trip must retain payment identity links');
    }
    $newCustomer = new Customer('Next', 'next@example.test', 'secret');
    check($newCustomer->getUserId() > max($restoredCustomer->getUserId(), $restoredAdmin->getUserId()), 'User ID counter restoration');
    $newClothing = new Dress(6, 'Next', 'M', 'Red', 10, 2, $category, 'A-Line');
    $newRental = $newCustomer->createRental($newClothing, 1);
    check($newRental->getRentalId() > max($restoredRental->getRentalId(), $restoredForeignRental->getRentalId()), 'Rental ID counter restoration');
    $newLog = new InventoryLog($newClothing, $restoredAdmin, 'DAFTAR', 2, 'Next request');
    $oldLogIds = array_map(fn(InventoryLog $log) => $log->getInventoryLogId(), $restoredAdmin->getManagedLogs());
    check($newLog->getInventoryLogId() > max($oldLogIds), 'InventoryLog ID counter restoration');
    $newPayment = new CashPayment($newRental, 1, 1);
    $oldPayments = array_merge($restoredRental->getPayments(), $restoredForeignRental->getPayments());
    $oldPaymentIds = array_map(fn(Payment $payment) => $payment->getPaymentId(), $oldPayments);
    check($newPayment->getPaymentId() > max($oldPaymentIds), 'Payment ID counter restoration');
    rejects(fn() => new Invoice($restoredRental), LogicException::class);

    $legacyClothingRecord = str_replace(serialize("\0Clothing\0rentalPrice"), serialize("\0Clothing\0rentalPricePerDay"), serialize($newClothing));
    $legacyClothing = unserialize($legacyClothingRecord, ['allowed_classes' => true]);
    check($legacyClothing->getRentalPrice() === 10.0 && $legacyClothing->getDressStyle() === 'A-Line'
        && !array_key_exists("\0Clothing\0rentalPricePerDay", get_mangled_object_vars($legacyClothing)),
        'Legacy clothing prices must migrate without retaining obsolete fields');
    $legacyData = get_mangled_object_vars($newRental);
    unset($legacyData["\0Rental\0invoice"], $legacyData["\0Rental\0payments"], $legacyData["\0Rental\0openingPaidAmount"]);
    $legacyData["\0Rental\0paidAmount"] = 4.0;
    $legacyRental = (new ReflectionClass(Rental::class))->newInstanceWithoutConstructor();
    $legacyRental->__unserialize($legacyData);
    check($legacyRental->getPaidAmount() === 4.0 && $legacyRental->getOutstandingAmount() === 6.0
        && $legacyRental->getPayments() === [],
        'Legacy balances must survive without fabricated historical payments');
    check($legacyRental->getInvoice()->getRental() === $legacyRental, 'Legacy unpaid invoices are created lazily');

    $returnedData = get_mangled_object_vars($restoredRental);
    unset($returnedData["\0Rental\0invoice"], $returnedData["\0Rental\0payments"], $returnedData["\0Rental\0return"],
        $returnedData["\0Rental\0openingPaidAmount"]);
    $returnedData["\0Rental\0paidAmount"] = 20870.0;
    $legacyReturnedRental = (new ReflectionClass(Rental::class))->newInstanceWithoutConstructor();
    $legacyReturnedRental->__unserialize($returnedData);
    $legacyRelations = [];
    foreach ([$restoredRental->getInvoice(), $restoredRental->getReturn()] as $source) {
        $class = $source::class;
        $copy = (new ReflectionClass($class))->newInstanceWithoutConstructor();
        foreach (get_mangled_object_vars($source) as $key => $value) {
            $field = substr($key, strrpos($key, "\0") + 1);
            $property = new ReflectionProperty($class, $field);
            $property->setAccessible(true);
            $property->setValue($copy, $field === 'rental' ? $legacyReturnedRental : $value);
        }
        $legacyRelations[] = $copy;
    }
    [$legacyInvoice, $legacyReturn] = $legacyRelations;
    $stockBeforeAdoption = $legacyReturnedRental->getItems()[0]->getClothing()->getStock();
    $legacyInvoice->__wakeup();
    $legacyReturnedRental->registerInvoice($legacyInvoice);
    $legacyReturnedRental->restoreReturn($legacyReturn);
    check($legacyReturnedRental->getInvoice() === $legacyInvoice
        && $legacyInvoice->getIssueDate() == $restoredRental->getInvoice()->getIssueDate()
        && $legacyInvoice->getInvoiceNumber() === $restoredRental->getInvoice()->getInvoiceNumber()
        && $legacyReturnedRental->getReturn() === $legacyReturn
        && $legacyReturnedRental->getItems()[0]->getClothing()->getStock() === $stockBeforeAdoption
        && $legacyReturnedRental->getPaidAmount() === 20870.0 && $legacyReturnedRental->getPayments() === [],
        'Existing invoice and finalized return adoption must preserve identity, dates, balance, and stock');
    [$migratedRental, $migratedInvoice, $migratedReturn] = unserialize(
        serialize([$legacyReturnedRental, $legacyInvoice, $legacyReturn]), ['allowed_classes' => true]);
    check($migratedRental->getInvoice() === $migratedInvoice && $migratedRental->getReturn() === $migratedReturn
        && $migratedInvoice->getRental() === $migratedRental && $migratedReturn->getRental() === $migratedRental
        && $migratedRental->getOutstandingAmount() === 0.0 && $migratedRental->getPayments() === [],
        'Adopted legacy relations and opening balance must persist through later requests');
    $afterMigration = new Rental($newCustomer, $newClothing, 1);
    check($afterMigration->getRentalId() > max($migratedRental->getRentalId(), $newRental->getRentalId()),
        'Migrated persisted rental IDs must not be reused');
} finally {
    ob_end_clean();
}

echo "Domain regression checks passed.\n";
