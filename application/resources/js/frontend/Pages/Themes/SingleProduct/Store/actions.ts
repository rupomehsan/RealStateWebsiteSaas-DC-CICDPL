import { t } from "../../../../Shared/i18n.js";
// @ts-ignore
import { copyText, messengerPage, openMessenger, openWhatsApp, orderText, waNumber } from '../../../../Shared/chat.js';
import { site_settings_store } from '../../../../GlobalStore/site_settings_store.js';
import { initPixel, track, trackOnce } from './pixel';

let _slAutoTimer: ReturnType<typeof setInterval> | null = null;
let _toastTimer: ReturnType<typeof setTimeout> | null = null;

const EMOJIS = ['🍛', '🍕', '🍔', '🍜', '🥗', '🍗', '🥩', '🍲', '🧆', '🍮', '🌮', '🍟'];

export const actions = {
    // ── Lifecycle ──────────────────────────────────────────────────────────
    async init(this: any) {
        await Promise.all([
            this.loadSiteSettings(),
            this.loadHomepageCms(),
            this.loadProductsAndCategories(),
            this.loadTestimonials(),
            this.loadDeliveryAreas(),
        ]);
        this.pageLoading = false;
        this.startSliderAuto();

        // One-product page: the product is already in the order form
        const first = this.menu[0];
        if (first && !Object.keys(this.cart).length) this.cart = { [first.id]: 1 };
        if (first) track('ViewContent', { content_ids: [String(first.id)], content_name: first.name, content_type: 'product', value: first.price });
    },

    // Every "order now" button: count the checkout start once, then go to the form
    goToOrder(this: any) {
        const first = this.menu[0];
        if (first && !Object.keys(this.cart).length) this.cart = { [first.id]: 1 };
        trackOnce('InitiateCheckout', { value: this.cartTotal, num_items: this.cartItemCount, content_ids: this.cartItems.map((i: any) => String(i.id)) });
        document.getElementById('orderForm')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    newOrder(this: any) {
        this.orderDone = null;
        const first = this.menu[0];
        if (first) this.cart = { [first.id]: 1 };
    },

    cleanup(this: any) {
        if (_slAutoTimer) { clearInterval(_slAutoTimer); _slAutoTimer = null; }
        if (_toastTimer)  { clearTimeout(_toastTimer);   _toastTimer  = null; }
    },

    // ── Site Settings ───────────────────────────────────────────────────────
    async loadSiteSettings(this: any) {
        try {
            const store = site_settings_store();
            await store.get_all_website_settings();

            const name      = store.get_setting_value('site_name');
            const logoRaw   = store.get_setting_value('image');
            const phone     = store.get_setting_value('phone_number');
            const address   = store.get_setting_value('address');
            const hours     = store.get_setting_value('business_hours');
            const shortDesc  = store.get_setting_value('short_description');
            const marquee    = store.get_setting_value('slogan');
            const messenger = store.get_setting_value('messenger_url');
            const whatsapp  = store.get_setting_value('whatsapp_number') || store.get_setting_value('whatsapp');
            initPixel(store.get_setting_value('facebook_pixel_id'));

            if (name)      this.siteData.name             = name;
            if (logoRaw)   this.siteData.logoUrl          = this.resolveUrl(logoRaw);
            if (phone)     this.siteData.phone            = phone;
            if (address)   this.siteData.address          = address;
            if (hours)     this.siteData.hours            = hours;
            if (shortDesc) this.siteData.shortDescription = shortDesc;
            if (marquee)   this.siteData.marqueeText      = marquee;

            const facebook  = store.get_setting_value('facebook');
            const instagram = store.get_setting_value('instagram');
            const twitter   = store.get_setting_value('twitter');
            const linkedin  = store.get_setting_value('linkedin');
            const youtube   = store.get_setting_value('youtube');
            if (facebook)  this.siteData.facebook  = facebook;
            if (instagram) this.siteData.instagram = instagram;
            if (twitter)   this.siteData.twitter   = twitter;
            if (linkedin)  this.siteData.linkedin  = linkedin;
            if (youtube)   this.siteData.youtube   = youtube;

            // SEO fields
            const metaTitle  = store.get_setting_value('meta_title');
            const metaDesc   = store.get_setting_value('meta_description');
            const metaKw     = store.get_setting_value('meta_keywords');
            const ogImageRaw = store.get_setting_value('og_image') || store.get_setting_value('image');
            const canonical  = store.get_setting_value('canonical_url');
            const robots     = store.get_setting_value('robots');
            if (metaTitle)  this.siteData.metaTitle       = metaTitle;
            if (metaDesc)   this.siteData.metaDescription = metaDesc;
            if (metaKw)     this.siteData.metaKeywords    = metaKw;
            if (ogImageRaw) this.siteData.ogImage         = this.resolveUrl(ogImageRaw);
            if (canonical)  this.siteData.canonicalUrl    = canonical;
            if (robots)     this.siteData.robots          = robots;

            this.whatsappNumber = waNumber(whatsapp);
            // no Messenger link: the shop's Facebook page has the same name there
            this.messengerPage = messengerPage(messenger) || messengerPage(store.get_setting_value('facebook'));
        } catch (e) {
            console.error('Site settings load failed:', e);
        }
    },

    // ── Navigation ──────────────────────────────────────────────────────────
    setNav(this: any, nav: string) {
        this.activeNav = nav;
    },

    buildOrderMessage(this: any, short = false): string {
        const lines = (this.cartItems as any[]).map((item: any) => ({ name: item.name, qty: Number(this.cart[item.id] || 0), price: Number(item.price) }));
        const area = this.ofShip == null ? null : (this.shippingOptions as any[]).find((o: any) => o.value === this.ofShip);

        return orderText({
            shop: this.siteData.name, lines, short,
            delivery: area?.label || '', discount: Number(this.promoDiscount) || 0, total: this.ofGrandTotal, form: this.orderForm,
        });
    },

    openWhatsApp(this: any) {
        this.setNav('wa');
        const number = this.whatsappNumber || waNumber(this.siteData.phone);
        if (!number) return this.showToast(t('WhatsApp নম্বর দেওয়া নেই'));
        openWhatsApp(number, this.buildOrderMessage());
    },

    openMessenger(this: any) {
        this.setNav('msg');
        if (!this.messengerPage) return this.showToast(t('Messenger পেজ দেওয়া নেই'));
        const message = this.buildOrderMessage();
        // stays until the customer comes back: Messenger does not always show the ready text
        if (copyText(message)) this.showToast('অর্ডারের লেখা কপি হয়েছে। Messenger-এ না দেখালে পেস্ট করুন।', 8000);
        openMessenger(this.messengerPage, message, this.buildOrderMessage(true));
    },

    scrollToMenu(this: any) {
        const el = document.querySelector('.menu-section');
        if (el) el.scrollIntoView({ behavior: 'smooth' });
    },

    // ── Cart ────────────────────────────────────────────────────────────────
    addOne(this: any, id: number) {
        this.cart = { ...this.cart, [id]: (this.cart[id] || 0) + 1 };
        this.bumpBadge();
        this.showToast(t('🛒 কার্টে যোগ হয়েছে!'));
    },

    removeOne(this: any, id: number) {
        if (!this.cart[id]) return;
        const c = { ...this.cart };
        c[id]--;
        if (c[id] === 0) delete c[id];
        this.cart = c;
    },

    toggleItem(this: any, id: number) {
        if (this.cart[id]) {
            const c = { ...this.cart };
            delete c[id];
            this.cart = c;
        } else {
            this.cart = { ...this.cart, [id]: 1 };
            this.bumpBadge();
            this.showToast(t('🛒 কার্টে যোগ হয়েছে!'));
        }
    },

    bumpBadge(this: any) {
        this.cartBump = true;
        setTimeout(() => { this.cartBump = false; }, 300);
    },

    openCart(this: any) {
        this.cartOpen = true;
        document.body.style.overflow = 'hidden';
    },

    closeCart(this: any) {
        this.cartOpen = false;
        document.body.style.overflow = '';
    },

    // ── Order Modal ─────────────────────────────────────────────────────────
    openOrderModal(this: any) {
        this.closeCart();
        this.orderSuccess = false;
        this.modalOpen = true;
        document.body.style.overflow = 'hidden';
    },

    closeModal(this: any) {
        this.modalOpen = false;
        document.body.style.overflow = '';
    },

    // ── Cart Drawer Quick Checkout ───────────────────────────────────────────
    async drawerCheckout(this: any) {
        const { name, phone, address } = this.orderForm;
        if (!name.trim() || !phone.trim() || phone.trim().length < 11 || !address.trim()) {
            this.closeCart();
            setTimeout(() => {
                const el = document.getElementById('orderForm');
                if (el) el.scrollIntoView({ behavior: 'smooth' });
            }, 300);
            this.showToast(t('📝 আগে নাম, মোবাইল ও ঠিকানা পূরণ করুন'));
            return;
        }
        this.closeCart();
        await this.ofSubmit();
    },

    // ── Place Order (cart modal) ─────────────────────────────────────────────
    async placeOrder(this: any) {
        const { name, phone, address, shipping } = this.modal;
        if (!name.trim())                              { this.showToast(t('❌ নাম দিন')); return; }
        if (!phone.trim() || phone.trim().length < 11) { this.showToast(t('❌ সঠিক মোবাইল নম্বর দিন')); return; }
        if (!address.trim())                           { this.showToast(t('❌ ঠিকানা দিন')); return; }
        if (this.cartItems.length === 0)               { this.showToast(t('❌ কার্ট খালি')); return; }

        this.orderSubmitting = true;
        try {
            const items = this.cartItems.map((item: any) => ({
                product_id:   item.id,
                product_name: item.name,
                quantity:     this.cart[item.id],
                unit_price:   item.price,
                total_price:  item.price * this.cart[item.id],
            }));

            const res = await fetch('/api/v1/public/place-order', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body:    JSON.stringify({
                    customer_name:    name.trim(),
                    customer_phone:   phone.trim(),
                    delivery_address: address.trim(),
                    shipping_charge:  Number(shipping),
                    subtotal:         this.cartTotal,
                    discount_amount:  0,
                    total_amount:     this.cartTotal + Number(shipping),
                    special_notes:    this.modal.note.trim() || null,
                    items,
                }),
            });

            const data = await res.json();
            if (res.ok && data.status === 'success') {
                this.orderSuccess = true;
                this.cart = {};
                setTimeout(() => { this.closeModal(); this.orderSuccess = false; }, 4500);
            } else {
                this.showToast('❌ ' + (data.message || t('অর্ডার দেওয়া সম্ভব হয়নি।')));
            }
        } catch {
            this.showToast(t('❌ নেটওয়ার্ক সমস্যা। আবার চেষ্টা করুন।'));
        } finally {
            this.orderSubmitting = false;
        }
    },

    // ── Category Filter ──────────────────────────────────────────────────────
    setCategory(this: any, cat: string | number) {
        this.currentCategory = String(cat);
        if (String(cat) === 'all') {
            this.activeParentId = null;
        }
    },

    setParentCategory(this: any, parentId: string) {
        this.activeParentId  = parentId;
        this.currentCategory = parentId;
    },

    // ── Promo Code ───────────────────────────────────────────────────────────
    async applyPromo(this: any) {
        if (this.promoApplied) return;
        const code = this.promoCode.trim();
        if (!code)              { this.showToast(t('প্রোমো কোড লিখুন')); return; }
        if (this.cartTotal < 1) { this.showToast(t('আগে পণ্য যোগ করুন')); return; }

        this.promoLoading = true;
        this.promoMsg = '';
        try {
            const res = await fetch('/api/v1/public/apply-promo', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body:    JSON.stringify({ code, subtotal: this.cartTotal }),
            });
            const data = await res.json();
            if (res.ok && data.status === 'success') {
                this.promoDiscount    = data.discount;
                this.promoApplied     = true;
                this.promoCodeApplied = data.code || code.toUpperCase();
                this.promoMsg         = data.message;
            } else {
                this.promoMsg     = data.message || t('অবৈধ প্রোমো কোড।');
                this.promoApplied = false;
            }
        } catch {
            this.promoMsg = t('নেটওয়ার্ক সমস্যা।');
        } finally {
            this.promoLoading = false;
        }
    },

    // ── Submit Bottom Order Form ─────────────────────────────────────────────
    async ofSubmit(this: any) {
        const { name, phone, address, notes } = this.orderForm;
        if (!name.trim())                              { this.showToast(t('❌ নাম দিন')); return; }
        if (!phone.trim() || phone.trim().length < 11) { this.showToast(t('❌ সঠিক মোবাইল নম্বর দিন')); return; }
        if (!address.trim())                           { this.showToast(t('❌ ঠিকানা দিন')); return; }
        if (this.cartItems.length === 0)               { this.showToast(t('❌ কার্টে কোনো পণ্য নেই')); return; }

        this.orderSubmitting = true;
        try {
            const items = this.cartItems.map((item: any) => ({
                product_id:   item.id,
                product_name: item.name,
                quantity:     this.cart[item.id],
                unit_price:   item.price,
                total_price:  item.price * this.cart[item.id],
            }));

            const res = await fetch('/api/v1/public/place-order', {
                method:  'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body:    JSON.stringify({
                    customer_name:    name.trim(),
                    customer_phone:   phone.trim(),
                    delivery_address: address.trim(),
                    shipping_charge:  Number(this.ofShip) || 0,
                    subtotal:         this.cartTotal,
                    discount_amount:  this.promoDiscount,
                    promo_code_used:  this.promoApplied ? this.promoCodeApplied : null,
                    total_amount:     this.ofGrandTotal,
                    special_notes:    notes.trim() || null,
                    items,
                }),
            });

            const data = await res.json();
            if (res.ok && data.status === 'success') {
                const total = Number(data.total_amount ?? this.ofGrandTotal);
                this.orderDone = { number: data.order_number, total, name: name.trim(), phone: phone.trim() };
                setTimeout(() => document.getElementById('orderForm')?.scrollIntoView({ behavior: 'smooth', block: 'start' }), 50);
                this.orderForm        = { name: '', phone: '', address: '', notes: '' };
                this.cart             = {};
                this.promoCode        = '';
                this.promoApplied     = false;
                this.promoDiscount    = 0;
                this.promoMsg         = '';
                this.promoCodeApplied = '';
            } else {
                this.showToast('❌ ' + (data.message || t('অর্ডার দেওয়া সম্ভব হয়নি।')));
            }
        } catch {
            this.showToast(t('❌ নেটওয়ার্ক সমস্যা। আবার চেষ্টা করুন।'));
        } finally {
            this.orderSubmitting = false;
        }
    },

    // ── Slider ───────────────────────────────────────────────────────────────
    slGo(this: any, idx: number) {
        this.slCurrent = Math.max(0, Math.min(idx, this.slTotal - 1));
    },

    slMove(this: any, dir: number) {
        this.slGo((this.slCurrent + dir + this.slTotal) % this.slTotal);
    },

    onTouchStart(this: any, e: TouchEvent) {
        this.slTouchStartX = e.touches[0].clientX;
    },

    onTouchEnd(this: any, e: TouchEvent) {
        const diff = this.slTouchStartX - e.changedTouches[0].clientX;
        if (Math.abs(diff) > 40) this.slMove(diff > 0 ? 1 : -1);
    },

    startSliderAuto(this: any) {
        if (_slAutoTimer) clearInterval(_slAutoTimer);
        _slAutoTimer = setInterval(() => {
            if (this.slTotal > 1) this.slCurrent = (this.slCurrent + 1) % this.slTotal;
        }, 4000);
    },

    // ── Toast ─────────────────────────────────────────────────────────────────
    showToast(this: any, msg: string, ms = 2500) {
        this.toastMsg     = msg;
        this.toastVisible = true;
        if (_toastTimer) clearTimeout(_toastTimer);
        _toastTimer = setTimeout(() => { this.toastVisible = false; }, ms);
    },

    // ── Utilities ─────────────────────────────────────────────────────────────
    resolveUrl(this: any, path: string): string {
        if (!path) return '';
        if (/^https?:\/\//i.test(path)) return path;
        return `${window.location.origin}/${String(path).replace(/^\/+/, '')}`;
    },

    decodeHtml(this: any, html: string): string {
        if (!html) return '';
        try {
            return (new DOMParser().parseFromString(html, 'text/html').body.textContent || '').replace(/\s+/g, ' ').trim();
        } catch {
            return String(html).replace(/<[^>]*>/g, ' ').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
        }
    },

    ratingStars(this: any, rating: number): string {
        const v = Math.max(0, Math.min(5, Math.round(Number(rating || 5))));
        return '★★★★★'.slice(0, v).padEnd(5, '☆');
    },

    extractList(this: any, payload: any): any[] {
        if (Array.isArray(payload)) return payload;
        if (payload && Array.isArray(payload.data)) return payload.data;
        if (payload && payload.data && Array.isArray(payload.data.data)) return payload.data.data;
        return [];
    },

    // ── API Loaders ───────────────────────────────────────────────────────────
    // Single aggregated request — replaces what used to be 16 separate
    // per-section fetches on every page load.
    async loadHomepageCms(this: any) {
        const parseArray = (raw: any): any[] => {
            if (Array.isArray(raw)) return raw;
            if (typeof raw === 'string' && raw) {
                try {
                    const parsed = JSON.parse(raw);
                    if (Array.isArray(parsed)) return parsed;
                } catch { /* ignore malformed json */ }
            }
            return [];
        };
        const parseObject = (raw: any): Record<string, any> => {
            if (raw && typeof raw === 'object' && !Array.isArray(raw)) return raw;
            if (typeof raw === 'string' && raw) {
                try {
                    const parsed = JSON.parse(raw);
                    if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) return parsed;
                } catch { /* ignore malformed json */ }
            }
            return {};
        };

        try {
            const res = await fetch('/api/v1/public/homepage-cms', {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const payload = await res.json();
            const d = payload?.data || {};

            // Content visibility
            const visMap: Record<string, boolean> = {};
            for (const row of (d.content_visibility || [])) {
                if (row?.title) visMap[row.title] = row.is_active === 'yes';
            }
            this.contentVisibility = visMap;

            // Hero
            if (d.hero) {
                this.hero = d.hero;
                if (d.hero.background_image) {
                    const bgUrl = this.resolveUrl(d.hero.background_image);
                    this.heroStyle = {
                        backgroundImage:    `url('${bgUrl}')`,
                        backgroundSize:     'cover',
                        backgroundPosition: 'center',
                    };
                }
            }

            // Video bottom text
            if (d.video_bottom_text) this.videoBottomText = d.video_bottom_text;

            // Product gallery
            if (d.product_gallery) {
                this.productGallerySettings = d.product_gallery;
                this.productGalleryItems = parseArray(d.product_gallery.images)
                    .filter((it: any) => it && it.image)
                    .map((it: any) => ({
                        image:        this.resolveUrl(it.image),
                        tag_text:     it.tag_text || '',
                        product_code: it.product_code || '',
                    }));
            }

            // At a glance
            if (d.at_a_glance) {
                this.atAGlanceStats = parseArray(d.at_a_glance.content).filter((it: any) => it && (it.value || it.label));
            }

            // Product details
            if (d.product_details) {
                this.productDetails = d.product_details;
                this.productDetailFeatures = parseArray(d.product_details.description).filter((it: any) => it && it.text);
            }

            // Benefit cards
            this.benefitCards = (d.benefit_cards || [])
                .filter((row: any) => row && row.is_active !== 'no')
                .map((row: any) => ({
                    icon:  row.icon || '',
                    title: row.title || '',
                    desc:  row.description || '',
                }));

            // Trust strip
            if (d.trust_strip) {
                this.trustStripItems = parseArray(d.trust_strip.content).filter((it: any) => it && it.text);
            }

            // Combo price / price highlight / product use benefits (heading + content object)
            if (d.combo_price)          this.comboPrice          = { heading: d.combo_price.heading || '', ...parseObject(d.combo_price.content) };
            if (d.price_highlight)      this.priceHighlight      = { heading: d.price_highlight.heading || '', ...parseObject(d.price_highlight.content) };
            if (d.product_use_benefits) this.productUseBenefits  = { heading: d.product_use_benefits.heading || '', ...parseObject(d.product_use_benefits.content) };

            // How to get
            if (d.how_to_get) {
                const steps = parseArray(d.how_to_get.content).filter((s: any) => s && (s.title || s.description));
                this.howToGet = { title: d.how_to_get.title || '', steps };
            }

            // Order form settings
            if (d.order_form) this.orderFormSettings = { title: d.order_form.heading || '', ...parseObject(d.order_form.content) };

            // Why from us / order guide / faq header (title + content object)
            if (d.why_from_us) this.whyFromUs  = { title: d.why_from_us.title || '', ...parseObject(d.why_from_us.content) };
            if (d.order_guide) this.orderGuide = { title: d.order_guide.title || '', ...parseObject(d.order_guide.content) };
            if (d.faq_header)  this.faqHeader  = { title: d.faq_header.title || '', ...parseObject(d.faq_header.content) };
        } catch (e) {
            console.error('Homepage CMS load failed:', e);
        }
    },

    async loadProductsAndCategories(this: any) {
        this.productsLoading = true;
        try {
            const [catRes, prodRes] = await Promise.all([
                fetch('/api/v1/product-categories?status=active&limit=200', { headers: { Accept: 'application/json' } }),
                // oldest first: the shop's first product is the one the page is about
                fetch('/api/v1/products?status=active&limit=200&sort_by_col=id&sort_type=asc',           { headers: { Accept: 'application/json' } }),
            ]);

            const catPayload  = catRes.ok  ? await catRes.json()  : null;
            const prodPayload = prodRes.ok ? await prodRes.json() : null;

            const rawCats  = this.extractList(catPayload).filter(
                (c: any) => String(c.status || 'active').toLowerCase() === 'active',
            );
            const rawProds = this.extractList(prodPayload).filter(
                (p: any) => String(p.status || 'active').toLowerCase() === 'active',
            );

            const catMap: Record<string, string> = {};
            if (rawCats.length) {
                // Build full name map first (needed for badge labels on products)
                rawCats.forEach((c: any) => {
                    catMap[String(c.id)] = c.category_name || c.name || c.title || 'Category';
                });

                // Separate parent (top-level) and child categories
                const parentCats = rawCats.filter((c: any) => !c.parent_category_id);
                const childCats  = rawCats.filter((c: any) => !!c.parent_category_id);

                this.categories = parentCats.map((c: any) => ({
                    id:   String(c.id),
                    name: c.category_name || c.name || c.title || 'Category',
                }));

                // Build parent → children map
                const childMap: Record<string, { id: string; name: string }[]> = {};
                childCats.forEach((c: any) => {
                    const pid = String(c.parent_category_id);
                    if (!childMap[pid]) childMap[pid] = [];
                    childMap[pid].push({
                        id:   String(c.id),
                        name: c.category_name || c.name || c.title || 'Category',
                    });
                });
                this.childCategoriesMap = childMap;
            }

            if (rawProds.length) {
                this.menu = rawProds.map((p: any, idx: number) => {
                    const regular    = Number(p.regular_price || p.price || 0);
                    const sales      = Number(p.sales_price || 0);
                    const finalPrice = sales > 0 && sales < regular ? sales : regular;
                    const oldPrice   = regular > finalPrice ? regular : null;
                    const catId      = p.category_id != null ? String(p.category_id) : null;
                    return {
                        id:         Number(p.id),
                        emoji:      EMOJIS[idx % EMOJIS.length],
                        image:      (Array.isArray(p.image) ? p.image[0] : p.image) ? this.resolveUrl(Array.isArray(p.image) ? p.image[0] : p.image) : null,
                        images:     (Array.isArray(p.image) ? p.image : [p.image]).filter(Boolean).map((path: string) => this.resolveUrl(path)),
                        name:       p.name || p.title || 'Product',
                        desc:       this.decodeHtml(p.description || ''),
                        price:      finalPrice,
                        oldPrice,
                        badge:      catId ? (catMap[catId] || null) : null,
                        bg:         'linear-gradient(135deg, #fff0e6 0%, #fde8d8 100%)',
                        categoryId: catId,
                    };
                });
            }
        } catch (e) {
            console.error('Products load failed:', e);
        } finally {
            this.productsLoading = false;
        }
    },

    async loadTestimonials(this: any) {
        try {
            const res = await fetch('/api/v1/testimonials?status=active&limit=20', {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const payload = await res.json();
            const list    = this.extractList(payload)
                .filter((t: any) => String(t.status || 'active').toLowerCase() === 'active')
                .filter((t: any) => String(t.is_published ?? 1) !== '0')
                .slice(0, 20);

            this.testimonials = list.map((item: any) => ({
                ...item,
                testimonial_text: this.decodeHtml(item.testimonial_text || item.description || ''),
                imageUrl: (item.customer_image || item.image || item.avatar)
                    ? this.resolveUrl(item.customer_image || item.image || item.avatar)
                    : null,
                reviewImageUrl: item.image_review ? this.resolveUrl(item.image_review) : null,
            }));
        } catch (e) {
            console.error('Testimonials load failed:', e);
        }
    },

    async loadDeliveryAreas(this: any) {
        try {
            const res  = await fetch('/api/v1/public/delivery-areas', { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data  = await res.json();
            const areas = data.data || [];
            if (areas.length) {
                this.shippingOptions = areas.map((a: any) => ({
                    value: Number(a.delivery_charge || 0),
                    label: `${a.area_name || t('এলাকা')} — ৳ ${a.delivery_charge || 0}`,
                }));
                this.ofShip          = this.shippingOptions[0].value;
                this.modal.shipping  = this.shippingOptions[0].value;
            }
        } catch {
            // keep static defaults
        }
    },
};
