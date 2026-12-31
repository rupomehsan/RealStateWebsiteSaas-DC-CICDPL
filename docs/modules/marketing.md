# Marketing

## চারটা মেনু (Pro)
| মেনু | কী হয় |
|---|---|
| **Promo codes** | কোন code কতবার চলেছে, কত বিক্রি, কত ছাড় |
| **Unfinished orders** | নম্বর লিখেও যারা অর্ডার শেষ করেনি, কোন পণ্য ছিল। "পরে ফোন করব" চাপলে CRM-এ যায় |
| **Ad report** | কোন বিজ্ঞাপন থেকে কত অর্ডার, delivery, ফেরত, বিক্রি |
| **Pixels & tracking** | Pixel ID, chat বোতাম, catalog feed |

Basic ও Medium-এ pixel ও chat সেটিং Site settings-এর Marketing অংশে।

## Pixel বসানো
Pixels & tracking পেজে Facebook, TikTok বা Google-এর ID দিন। এরপর নিজে খবর যায়:

| ধাপ | Event |
|---|---|
| পণ্য দেখা | `ViewContent` |
| Cart-এ রাখা | `AddToCart` |
| Checkout শুরু | `InitiateCheckout` |
| অর্ডার | `Purchase` (দামসহ) |

Facebook-এর access token দিলে `Purchase` সার্ভার থেকেও যায়, browser আটকালেও ধরা পড়ে। Medium-এ মাঝের ধাপগুলো এখনো যায় না।

## বিজ্ঞাপনের link
Ad report পেজ থেকে link বানান। ওই link দিয়ে এসে **৭ দিনের মধ্যে** কিনলে বিজ্ঞাপনের নামে ধরা হয়।

## Promo code
সীমা দেওয়া যায়: মোট কতবার, একজন কতবার, কোন ক্যাটাগরিতে, সর্বনিম্ন কত টাকার অর্ডারে। একজন কে, সেটা ফোন নম্বর দিয়ে চেনে।

## WhatsApp ও Messenger বোতাম
- WhatsApp: নম্বর বসালে দেখায়।
- Messenger: page-এর নাম, `@নাম` বা পুরো ঠিকানা, যেকোনোটা দিলেই হয়।
- নম্বর বা link না দিলে বোতাম দেখায় না।

## Popup banner (Pro)
ওয়েবসাইট খোলার ১ সেকেন্ড পরে ছবির banner দেখানো যায়।

## কোড
`Modules/Management/MarketingManagement/Marketing/` · `resources/js/frontend/Shared/marketing.js` (event) · `PromoService.php` (code-এর নিয়ম) · `SendFacebookPurchase` (সার্ভার থেকে) · `tests/Feature/Saas/MarketingTest.php`

> আসল Facebook, TikTok বা Google account-এ এখনো পরীক্ষা হয়নি। Pixel ID বসিয়ে Facebook-এর **Test Events** দিয়ে একবার দেখুন।
