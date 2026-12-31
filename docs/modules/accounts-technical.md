# হিসাব (Accounts): ভেতরে কীভাবে চলে

দোকানদারের জন্য সহজ গাইড: [accounts-guide.md](accounts-guide.md)

## মূল নিয়ম
1. দোকানদার debit-credit দেখেন না। শুধু "খরচ লিখুন", "টাকা দিলাম" লেখেন, সিস্টেম দুই দিকের হিসাব বানায়।
2. দুই দিক সমান না হলে লেখা সেভ হয় না।
3. **কোনো লেখা মোছা বা বদলানো হয় না।** ভুল হলে উল্টো একটা লেখা দিয়ে ঠিক হয়।
4. "হিসাব শুরু করুন" চাপার আগের বিক্রি ধরা হয় না।

## কখন কী নিজে বসে

| ঘটনা | হিসাবে |
|---|---|
| POS বিক্রি | সঙ্গে সঙ্গে: টাকা, বিক্রি, কেনা দাম |
| অনলাইন অর্ডার | **Delivered** হলে; টাকা কুরিয়ারের কাছে পাওনা |
| কুরিয়ার টাকা দিল | পাওনা কমে, চার্জ খরচে যায় |
| মাল কেনা | স্টকের দাম বাড়ে, বাকিটা সাপ্লায়ারের দেনা |
| বাতিল, ফেরত | উল্টো লেখা |
| মাল নষ্ট বা হারানো | লোকসান |

কোনোটা বাদ পড়লে `saas:books-catch-up` প্রতি ঘণ্টায় গত ২ দিন দেখে তুলে নেয়।

## ভাউচার নম্বর
প্রতিটা লেখার নম্বর হয়: খরচ `EXP-1`, পেমেন্ট `PV-1`, রিসিট `RV-1`।

## মেনু
| গ্রুপ | ভেতরে |
|---|---|
| Transactions | Expenses, Payments, Receipts, Transfers, Journal voucher |
| Receivable & payable | Customer due, Supplier due, Courier payments |
| Account books | Cash book, Bank book, Ledger, Journal |
| Financial reports | Profit & loss, Balance sheet, Trial balance, Cash flow, Expense report |
| Accounts setup | Chart of accounts, Opening balance, Monthly expenses |
| Profit calculator | দাম ঠিক করার আগে লাভ হিসাব |

## মিলিয়ে দেখা
**Trial balance**-এর দুই পাশ সমান থাকবেই। না থাকলে কেউ সরাসরি database বদলেছে।

## কোড
`app/Support/Accounts/` · `Modules/Management/AccountManagement/{Books,ProfitPlan}/` · `app/Console/Commands/Saas/BooksCatchUp.php` · test: `BooksTest`, `ProfitPlanTest`

অন্য মডিউল (AccountGroup, PaymentVoucher, MoneyTransfer …) পুরোনো ব্যবস্থার, এখন ব্যবহার হয় না।
