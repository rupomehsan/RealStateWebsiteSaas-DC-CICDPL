# পণ্য, অর্ডার, কুরিয়ার, ফেরত

## পণ্য
- **Basic:** একটা landing page, তবে admin থেকে একাধিক পণ্য রাখা যায়। অর্ডার ফর্মে ক্রেতা পণ্য বাছেন।
- **Medium ও Pro:** ক্যাটাগরি, সাইজ-রং।
- **Pro:** প্রতিটা সাইজ-রঙের আলাদা স্টক, দাম, SKU, barcode ও ছবি। [স্টক গাইড](stock-guide.md)

ছবি ১০ MB পর্যন্ত (jpg, png, webp, gif)। SVG নেয় না।

## অর্ডার
| অবস্থা | কী হয় |
|---|---|
| Pending | নতুন অর্ডার। Pro-তে স্টক তখনই কমে |
| Confirmed, Processing, Shipped | কাজ চলছে |
| Delivered | Pro-তে হিসাবে বিক্রি ও লাভ বসে |
| Cancelled, Returned | Pro-তে মাল স্টকে ফেরে, হিসাবে থাকলে উল্টো লেখা হয় |

স্টক গোনা হয় শুধু Pro প্যাকেজে। Basic ও Medium-এ স্টক কমে না।

- **দাম সার্ভার হিসাব করে।** Browser থেকে দাম বদলে পাঠালেও কাজ হয় না।
- ক্রেতা account ছাড়াই অর্ডার দিতে পারেন। Pro-তে account খুলে পুরোনো অর্ডার দেখা যায়।
- `/track`-এ অর্ডার নম্বর দিয়ে অবস্থা দেখা যায় (Pro)। ফোন বা ঠিকানা সেখানে দেখায় না।
- একজন এক মিনিটে সর্বোচ্চ ৫টা অর্ডার দিতে পারে, যাতে ভুয়া অর্ডারে ভরে না যায়।
- অর্ডারের পেজে Pro-তে ক্রেতার আগের ইতিহাস দেখায়: "আগে ৩টা অর্ডার: ১টা নিয়েছেন, ২টা ফেরত"।

## Steadfast কুরিয়ার
**চালু করা:** Site Settings → **Courier** tab-এ Steadfast-এর `Api-Key` ও `Secret-Key` বসান। Key encrypt হয়ে থাকে, পরে আর পর্দায় দেখায় না।

**কাজ:**
1. অর্ডার খুলে **Send to courier** চাপুন। Tracking code চলে আসে।
2. প্রতি ঘণ্টায় অবস্থা নিজে মিলায়।
3. কুরিয়ার টাকা দিলে (Pro): Accounts → Receivable & payable → **Courier payments**।

> আসল Steadfast account দিয়ে এখনো পরীক্ষা হয়নি। শুরুতে একটা পার্সেল পাঠিয়ে দেখুন।

## ফেরত (Pro)
Order → **Returns & refunds**
- পুরো অর্ডার বা কয়েক পিস ফেরত নেওয়া যায়।
- মাল ভালো থাকলে স্টকে ফেরে, নষ্ট হলে লোকসানে যায়।
- টাকা ফেরত দিলে হিসাবে নিজে বসে।

## কোড
| কী | কোথায় |
|---|---|
| ওয়েবসাইটের অর্ডার | `Modules/Controllers/Frontend/PublicOrderController.php` |
| স্টক | `app/Support/Stock.php` |
| কুরিয়ার | `app/Support/Steadfast.php`, `Order/Controller/CourierController.php` |
| ফেরত | `app/Support/SaleReturns.php` |
| Test | `PlaceOrderPriceTest`, `CourierTest`, `StockTest`, `BooksTest` |
