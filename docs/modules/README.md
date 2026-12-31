# মডিউলের তালিকা

কোড: `application/Modules/Management/` · পেজ: `application/resources/js/backend/Views/Management/`

## বিস্তারিত ডকুমেন্ট

| মডিউল | ডকুমেন্ট |
|---|---|
| পণ্য, অর্ডার, কুরিয়ার, ফেরত | [products-orders-courier.md](products-orders-courier.md) |
| স্টক ও কেনাকাটা | দোকানদারের জন্য [stock-guide.md](stock-guide.md) · নিয়ম ও কোড [stock-technical.md](stock-technical.md) |
| POS (দোকানে বিক্রি) | [pos.md](pos.md) |
| হিসাব (Accounts) | দোকানদারের জন্য [accounts-guide.md](accounts-guide.md) · নিয়ম ও কোড [accounts-technical.md](accounts-technical.md) |
| লাভ-লোকসান বোঝা | [profit-guide.md](profit-guide.md) |
| CRM | [crm.md](crm.md) |
| Marketing | [marketing.md](marketing.md) |
| ওয়েবসাইট ও থিম | [website-themes.md](website-themes.md) |
| Dashboard, মেনু, user, email, backup | [admin-panel.md](admin-panel.md) |
| Platform admin, signup, billing | [saas-platform.md](saas-platform.md) |

## সব ২২টা গ্রুপ

| গ্রুপ | ভেতরে | প্যাকেজ |
|---|---|---|
| ProductManagement | Product, Category, Attribute, Brand, Flag, Model, Unit, Warranty, Question-Answer | Product সবার; Category ও Attribute Medium থেকে; বাকি Pro |
| OrderManagement | Order, SaleReturn (ফেরত) | Order সবার; ফেরত Pro |
| InventoryManagement | Stock, Purchase order, Supplier, Source type | Pro |
| PosManagement | Pos | Pro |
| AccountManagement | Books (মূল হিসাব), ProfitPlan (লাভের হিসাব) | Pro |
| CrmManagement | Crm (Customers, Groups, Follow-ups, Messages) | Pro |
| MarketingManagement | Marketing (বিজ্ঞাপনের রিপোর্ট, অসম্পূর্ণ অর্ডার, pixel) | Pixel ও chat সেটিং সবার; আলাদা মেনুগুলো Pro |
| PromoCodeManagement | PromoCode | Pro |
| CustomerManagement | Customer, Wishlist | Customer সবার; Wishlist Pro |
| ReviewManagement | Review | সবার |
| DeliveryManagement | DeliveryArea (এলাকা ও চার্জ) | সবার |
| CMSManagement | Hero, Banner, Testimonial, How it works, landing page-এর ১৮টা অংশ | অংশভেদে |
| WebsiteManagement | About, Custom page, Outlet, Banner, নীতিমালা, Video gallery | Pro |
| BlogManagement | Blog, Category, Tag, Writer | Pro |
| FAQManagement | FAQ | সবার |
| SettingManagement | Site settings, Template, Social login, reCAPTCHA | Settings সবার |
| ConfigurationManagement | Payment gateway, SMS gateway, বিভাগ-জেলা-উপজেলা ইত্যাদি | Pro |
| UserManagement | User, Role, Permission | সবার |
| Dashboard · Auth | Dashboard, লগইন | সবার |
| SaaSManagement | Plan, Signup, Subscription, Tenant, PlatformAdmin, SiteContent, PlatformReview | platform |
| MlmManagement | MLM কমিশন | **বন্ধ** |

## যা বানানো আছে কিন্তু বন্ধ
`config/packages.php`-এ বন্ধ রাখা, টেবিল ও কোড আছে:
- MLM
- Warehouse, Room, Carton, Quotation, Other charge
- Sim, Storage type, Device condition (মোবাইলের দোকানের জন্য)

পুরোনো Accounts (AccountGroup, PaymentVoucher …), পুরোনো CRM (Support ticket …), Push ও SMS template মেনু থেকে সরানো। তথ্য মোছা হয়নি।
