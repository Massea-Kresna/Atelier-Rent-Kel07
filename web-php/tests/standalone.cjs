'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

// Evaluate the real models and persistence functions without starting the page or touching storage.
const html = fs.readFileSync(path.join(__dirname, '..', 'preview-standalone.html'), 'utf8');
const script = html.match(/<script>([\s\S]*?)<\/script>/)[1];
const definitions = script.slice(0, script.indexOf('let state = loadState();'));
const helpers = script.slice(script.indexOf('function rp('), script.indexOf('function showFlash('));
vm.runInNewContext(definitions + helpers + `
(() => {
  'use strict';
  const current = defaultState();
  const customer = current.customer;
  const clothing = current.catalog[2];
  const initialStock = clothing.stock;
  assert.throws(() => customer.createRental(null, 2));
  assert.equal(customer.viewRentalHistory().length, 0);
  assert.equal(clothing.stock, initialStock);
  assert.throws(() => { clothing.clothingId = 99; });
  assert.throws(() => { clothing.category.categoryId = 99; });

  const rental = customer.createRental(clothing, 2);
  const invoice = rental.getInvoice();
  const originalRate = clothing.rentalPrice;
  clothing.setRentalPrice(originalRate + 1000);
  assert.equal(rental.items[0].pricePerDay, originalRate);
  const reservedStock = clothing.stock;
  assert.throws(() => rental.addItem(clothing, 3));
  assert.equal(clothing.stock, reservedStock);
  assert.equal(rental.items.length, 1);
  assert.throws(() => new Invoice(rental));

  const pending = new CashPayment(rental, 1);
  const restoredPending = rehydrateState(serializeState(current));
  const restoredRental = restoredPending.rentals[0];
  const restoredPayment = restoredRental.getPayments()[0];
  assert.equal(restoredPayment.paymentStatus, 'PENDING');
  assert(restoredPayment instanceof CashPayment);
  assert.equal(restoredPayment.rental, restoredRental);
  assert.equal(restoredRental.customer, restoredPending.customer);
  assert.throws(() => pending.processPayment());
  assert.equal(pending.paymentStatus, 'FAILED');
  assert.equal(rental.paidAmount, 0);

  const transfer = new TransferPayment(rental, 'BCA', rental.totalPrice / 2);
  transfer.processPayment();
  const cash = new CashPayment(rental, rental.getOutstanding());
  cash.processPayment();
  assert.equal(rental.getOutstanding(), 0);
  const paid = rental.paidAmount;
  assert.throws(() => cash.processPayment());
  assert.equal(rental.paidAmount, paid);
  assert.equal(rental.getInvoice(), invoice);

  const returned = current.admin.processReturn(rental, addDaysIso(rental.plannedReturnDate, 1), 'Baik', 'Lengkap');
  assert.equal(returned.totalFee, 10000);
  assert.equal(clothing.stock, initialStock);
  assert.throws(() => returned.finalizeReturn());
  assert.equal(clothing.stock, initialStock);
  assert.equal(invoice.totalAmount, rental.totalPrice);
  new EWalletPayment(rental, 'DANA').processPayment();
  assert.equal(rental.getOutstanding(), 0);
  assert.equal(rental.getInvoice(), invoice);
  const restored = rehydrateState(serializeState(current));
  const history = restored.rentals[0];
  assert.equal(restored.invoices[0], history.getInvoice());
  assert.equal(history.getReturn().rental, history);
  assert.equal(history.items[0].clothing, restored.catalog[2]);
  assert.deepEqual(Array.from(history.getPayments(), p => p.paymentStatus), ['FAILED', 'SUCCESS', 'SUCCESS', 'SUCCESS']);

  const category = new ClothingCategory(10, 'Test', 'Test');
  const expensive = new Suit(10, 'Test', 'M', 'Hitam', 1e308, 3, category, 0);
  const overflow = new Customer('Test', 'test@example.test', 'test').createRental(expensive, 1);
  const beforeOverflow = expensive.stock;
  assert.throws(() => overflow.addItem(expensive, 1));
  assert.equal(expensive.stock, beforeOverflow);
  assert.equal(overflow.items.length, 1);
  assert.equal(overflow.totalPrice, 1e308);

  const garment = new Dress(11, 'Test', 'M', 'Putih', 1, Number.MAX_SAFE_INTEGER, category, 'Test');
  const grouped = new Customer('Test', 'test@example.test', 'test').createRental(garment, 1);
  grouped.addItem(garment, 1);
  garment.setStock(Number.MAX_SAFE_INTEGER - 1);
  const impossible = new RentalReturn(grouped, grouped.plannedReturnDate, 'Baik', '');
  assert.throws(() => impossible.finalizeReturn());
  assert.equal(garment.stock, Number.MAX_SAFE_INTEGER - 1);
  assert.equal(grouped.getReturn(), null);
  assert.equal(grouped.status, 'RENTED');
  assert.equal(addDaysIso('2026-11-25', 2), '2026-11-27');
  assert.equal(addDaysIso('2026-12-31', 1), '2027-01-01');
  console.log('Standalone model regression checks passed.');
})();
`, { assert, console });
