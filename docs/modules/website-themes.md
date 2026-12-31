# ওয়েবসাইট ও থিম

`application/resources/js/frontend/Pages/Themes/`

| প্যাকেজ | থিম | গঠন |
|---|---|---|
| Basic | `SingleProduct` | এক পেজ: ভিডিও বা ছবি, পণ্যের গুণ, রিভিউ, নিচেই অর্ডার ফর্ম |
| Medium | `MultiProduct` | এক পেজ, অনেক পণ্য, ক্যাটাগরি, cart |
| Professional | `Business` | Home, shop, পণ্যের পেজ, cart, checkout, account, blog, contact … |

## Design বাছাই
Admin → **My shop → Template**। প্যাকেজ অনুযায়ী পাঁচটা সাজ আছে। রং Site settings থেকে বদলায়।

## কোথা থেকে কী বদলায় (Pro)
| ওয়েবসাইটের অংশ | Admin-এ |
|---|---|
| উপরের বড় slider | Website → Hero section |
| Banner, Testimonial, FAQ | Website |
| লোগো, ফোন, WhatsApp, ঠিকানা | System → Site Settings |
| আমাদের কথা, নীতিমালা, নতুন পেজ | Website |
| Blog | Website → Blog |

### Hero ছবি
- মাপ **১৯২০ × ৬২০** রাখলে ভালো দেখায়।
- ছবির মধ্যেই লেখা থাকলে Heading ও Button text খালি রেখে শুধু "Button opens" বাছুন। তখন পুরো ছবিটাই link হয়।

## ফোনে
- পণ্যের পেজ ৩২০ px পর্যন্ত পাশে সরে না।
- ডান নিচে বোতাম একটার উপর একটা: উপরে যাওয়ার তীর, Messenger, WhatsApp।

## নতুন দোকান
নতুন দোকান **খালি** শুরু হয়, নমুনা পণ্য থাকে না। শুধু সেটিং, ডেলিভারি এলাকা আর জেলার তালিকা থাকে।

## ভাষা
মূল সাইট ইংরেজিতে খোলে, এক চাপে বাংলা। দোকানেও দুই ভাষা।

## কোড
`Modules/Controllers/Frontend/BusinessController.php` · `Themes/Business/theme.css` · `app/Support/HomeTemplate.php` · বিস্তারিত: [ARCHITECTURE.md](../reference/ARCHITECTURE.md#professional-storefront-themesbusiness)
