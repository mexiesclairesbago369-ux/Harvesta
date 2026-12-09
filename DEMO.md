# Harvesta demo walkthrough

A guided tour of the seeded demo data, with what you should see at each step. It takes about 15 minutes.

**Before you start:** run `php artisan migrate:fresh --seed`, then `npm run build` and `php artisan serve`, and open http://127.0.0.1:8000.

Demo dates are relative to the day you seed, so "today" is your seeding day. The names, SKUs and amounts below come from the seeded data. If you have already made sales or payments during a tour, balances and stock will differ; re-seed to start over.

| Role | Email | Password |
|---|---|---|
| Admin | `admin@harvesta.test` (Lorna Dizon) | `password` |
| Cashier | `cashier@harvesta.test` (Ramil Cruz) | `password` |

---

## Part 1: Cashier at the counter

Sign in as **cashier@harvesta.test**.

### 1. Landing on the POS
- **Expect:** you land on **Point of sale**, not the dashboard, with the search box focused.
- **Expect:** the sidebar shows Point of sale, Sales, Products, Low stock, Utang and Customers only. There's no Dashboard, Reports, Deliveries, Suppliers or Users.

### 2. A cash sale
1. Type `urea` and press **Enter**. The first match, **Urea 46-0-0** (50 kg), is added to the cart.
2. Tap **Hybrid Rice Seed** in the results, then raise its quantity to 2 with **+**.
3. Under Payment, keep **Cash** and tap **₱1,000** a few times, or type `10000` in Amount tendered.
   - **Expect:** the change updates live.
4. Click **Complete sale**.
   - **Expect:** an 80 mm receipt for a new `HV-` number, with the store name, cashier, items, tendered amount and change.
   - **Switch to A4** gives the same receipt on a full page.
   - **Print** opens the print dialog with only the receipt.
5. Click **New sale** to return to an empty cart.

### 3. Out-of-stock items can't be sold
- Search `mungbean`.
- **Expect:** **Mungbean Seed** shows an **Out of stock** badge and can't be tapped. The same goes for **2,4-D Amine Herbicide**, **Rubber Boots** and **Azoxystrobin + Difenoconazole Fungicide**.

### 4. A GCash sale
1. Add any product. Choose **GCash**.
   - **Expect:** **Complete sale** stays disabled and says a reference number is needed.
2. Enter a reference such as `GC1234567890`.
   - **Expect:** the button enables, and the sale completes with "Paid by GCash" on the receipt.

### 5. Utang: the credit limit at work
1. Add **Urea 46-0-0** (₱1,400). Choose **Utang** and search `Priscilla`.
2. Pick **Priscilla Dizon**.
   - **Expect:** utang balance **₱4,905.00**, remaining limit **₱95.00**, and the line **Over the limit by ₱1,305.00**. **Complete sale** is disabled with that reason.
3. Change the customer to **Pedro Agustin**.
   - **Expect:** balance **₱11,560.00**, remaining limit **₱4,440.00**, an **Overdue** badge, and "Due on …" 90 days from today.
4. Complete the sale.
   - **Expect:** the receipt shows the customer, "Paid by Utang", and "Please pay by {date}".

> The server checks the limit again under a database lock. A sale that gets past the screen (for example from two counters at once) is still refused, with the remaining limit in the message.

### 6. Collect utang
1. Open **Utang** in the sidebar.
   - **Expect:** customers with unpaid utang, **overdue first**: Pedro Agustin, Dolores Hernandez, Fernando Mendoza and Armando Bautista. The tiles show total outstanding, customers with utang and the overdue count. **Overdue only** filters the list.
2. Click **Pay utang** on **Dolores Hernandez** (balance **₱6,560.00**).
3. Try paying `99999`.
   - **Expect:** "That's more than the utang balance of ₱6,560.00."
4. Pay `3000` in cash.
   - **Expect:** "Payment of ₱3,000.00 recorded. New balance: ₱3,560.00."
   - The aging table shifts, because payments are applied to her oldest utang first.
5. Click **Statement of account**.
   - **Expect:** a printable A4 statement with every utang sale and payment, a running balance and the aging buckets.

### 7. What a cashier can't do
- Open `/dashboard`, `/reports`, `/deliveries` or `/users` in the address bar.
  - **Expect:** each one returns **403 Forbidden**.
- Open any sale from **Sales**.
  - **Expect:** no **Void** button, and no cost or profit columns.

Sign out.

---

## Part 2: The owner (admin)

Sign in as **admin@harvesta.test**.

### 8. Dashboard
**Expect:** you land on the **Dashboard**.
- **KPI tiles:** sales today, sales this month, gross profit this month (accented), utang outstanding with "4 overdue", inventory value at cost, **8 low-stock items** (including the out-of-stock ones), and **4 out of stock**.
- **12-month chart:** sales bars with a gross-profit line. **Jun–Jul** and **Nov** stand out as the wet- and dry-season planting peaks. Months before the demo history are ₱0.
- **Other charts:** daily sales for 30 days, payment mix (mostly cash, then GCash and utang), sales by category (fertilizers and seeds lead) and the top 10 products. Each one has **View as table**.
- **Lists:**
  - **Low stock**, with **Receive delivery** shortcuts.
  - **Top utang balances**, overdue first.
  - **Recent sales**, including the ones you just rang up.

### 9. Receive a delivery
1. In **Low stock** on the dashboard, click **Receive delivery** next to **Mungbean Seed**.
   - **Expect:** the delivery form opens with the product already on a line.
2. Choose supplier **Tarlac Seed Center**, or any supplier. Enter reference `DR-30001`, quantity `40` and a unit cost.
   - **Expect:** the line total and delivery total update as you type.
3. Click **Save delivery**.
   - **Expect:** a delivery page that can't be edited or deleted.
   - Mungbean Seed's stock is now 40 and its cost price matches the unit cost you entered.
   - It has left the Low stock list.

### 10. Stock card and adjustment
1. Open **Products**, then **Mungbean Seed**.
   - **Expect:** the **stock card** lists every movement (deliveries, sales, sale voids, adjustments) with a running balance. The newest row is **+40** from DR-30001.
2. Click **Adjust stock**. Remove `2` with reason **Damaged** and the note "Torn packs".
   - **Expect:** stock goes to 38, and the stock card shows −2 with the reason.
3. Try to remove `500`.
   - **Expect:** a plain message that only 38 are in stock. Stock never goes below zero.

### 11. Products and deactivation
- Add a product from **Products** → **Add product**. It starts at 0 stock; stock only changes through deliveries and adjustments.
- Open **Garden Rake** with the status filter **Inactive**.
  - **Expect:** it's deactivated, so it's hidden from the POS but its history stays. **Reactivate** brings it back.
- Changing a selling price doesn't change past sales: every sale line keeps its own price and cost.

### 12. Voids
1. Open **Sales** and search `HV-001427`.
   - **Expect:** marked **Voided**, with the reason "Customer returned the item unopened". It's excluded from the totals.
2. Open one of the cash sales you made in Part 1 and click **Void sale**. Enter a reason and confirm.
   - **Expect:** the sale shows Voided, its stock comes back (visible on the product's stock card as **sale void**), and it drops out of the dashboard and the reports.
3. Void the utang sale you made for Pedro Agustin.
   - **Expect:** his utang balance returns to ₱11,560.00.

### 13. Reports
Open **Reports**.
- **Sales:** pick a date range, for example the whole of November.
  - **Expect:** gross sales, discounts, net sales, cost, gross profit and margin; totals by payment type; a daily breakdown; and the sales list.
  - **Print report** prints a clean black-on-white page with a heading and "Printed … by Lorna Dizon".
- **Inventory:**
  - **Expect:** stock value and retail value with totals. Filter by **Low** or **Out**.
- **Stock card:** choose a product and a date range.
  - **Expect:** the opening balance, movements, totals in and out, and a closing balance equal to current stock.
- **Utang:**
  - **Expect:** every customer with a balance across the aging buckets, overdue first, with a totals row.
- **Customer statement:** pick a customer from the list.

### 14. Credit limits and customers
1. Open **Customers**, then **Priscilla Dizon**, then **Edit**.
   - **Expect:** as admin you see the **credit limit** field. A cashier editing the same customer doesn't.
2. Raise her limit to ₱10,000 and save.
   - **Expect:** her remaining limit is ₱5,095.00, and the Urea sale from step 5 would now go through.
3. Try to **Delete** a customer who has sales.
   - **Expect:** it's refused with an explanation. Suppliers with deliveries behave the same way.

### 15. User accounts
1. Open **Users** and add a cashier, for example `ana@harvesta.test`.
2. Try to deactivate **Lorna Dizon** (yourself).
   - **Expect:** refused: "You can't deactivate your own account."
3. Deactivate the new cashier. Then sign in as them in another browser.
   - **Expect:** they're signed out with a message. Reactivating restores access.

---

## Rules worth noticing

- Stock only changes through deliveries, adjustments, sales and voids, and each change is one ledger row.
- Two cashiers can't sell the last unit twice: stock is checked again under a database lock at checkout.
- Voided sales stay visible but count nowhere: totals, charts, reports and utang balances all exclude them.
- An utang sale already covered by payments can't be voided; record a stock adjustment for returned items instead.
- "Utang" is the word the store uses everywhere in the UI. In the code it is `credit`.
