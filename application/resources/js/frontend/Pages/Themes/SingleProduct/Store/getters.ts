import { t } from "../../../../Shared/i18n.js";

import { waNumber } from '../../../../Shared/chat.js';

function parseHeroLines(description: string): string[] {
    return description
        .replace(/<br\s*\/?>/gi, '\n')
        .replace(/<\/p>/gi, '\n')
        .replace(/<\/li>/gi, '\n')
        .replace(/<\/div>/gi, '\n')
        .replace(/<[^>]+>/g, '')
        .replace(/&nbsp;/g, ' ')
        .replace(/&amp;/g, '&')
        .split('\n')
        .map((l) => l.trim())
        .filter(Boolean);
}

export const getters = {
    // Returns a function so templates can call isSectionVisible('key').
    // Defaults to visible (true) until the settings load, or if a key
    // was never seeded, so nothing disappears due to a missing row.
    isSectionVisible: (state: any) => (key: string): boolean => {
        return state.contentVisibility[key] !== false;
    },

    // Switched on and filled in. A section without content is left out: a new shop has none,
    // and a text or price of ours must never look like the shop's own.
    showsSection(state: any): (key: string) => boolean {
        const list = (v: any) => Array.isArray(v) && v.length > 0;
        const text = state.videoBottomText;
        const details = state.productDetails;
        const price = state.priceHighlight;
        const filled: Record<string, boolean> = {
            trust_strip:          list(state.trustStripItems),
            at_a_glance:          list(state.atAGlanceStats),
            video_bottom_text:    !!(text.heading || text.subheading),
            product_gallery:      list(state.productGalleryItems) || !!state.menu[0]?.image,
            product_details:      !!(details.heading || details.title || details.image) || list(state.productDetailFeatures),
            why_choose_us:        list(state.benefitCards),
            product_use_benefits: list(state.productUseBenefits.items),
            reviews:              list(state.testimonials),
            combo_price:          list(state.comboPrice.packages),
            price_highlight:      [price.package_1, price.package_2].some((p: any) => p && (p.size || p.price)),
            why_from_us:          list(state.whyFromUs.items),
            how_to_get:           list(state.howToGet.steps),
        };
        return (key) => state.contentVisibility[key] !== false && filled[key] !== false;
    },

    // The page's main product: the shop's first active one. The others are in the order form.
    product(state: any): any {
        return state.menu[0] || null;
    },

    // openWhatsApp uses the shop's phone number when no WhatsApp number is set
    canWhatsApp(state: any): boolean {
        return Boolean(state.whatsappNumber || waNumber(state.siteData.phone));
    },

    discountPct(state: any): number {
        const p = state.menu[0];
        return p && p.oldPrice && p.oldPrice > p.price ? Math.round(((p.oldPrice - p.price) / p.oldPrice) * 100) : 0;
    },

    // Average star rating of the published reviews, for the hero
    rating(state: any): { avg: number; count: number } {
        const rated = state.testimonials.map((t: any) => Number(t.rating)).filter((r: number) => r > 0);
        const avg = rated.length ? rated.reduce((a: number, b: number) => a + b, 0) / rated.length : 0;
        return { avg: Math.round(avg * 10) / 10, count: state.testimonials.length };
    },

    heroDescText(state: any): string {
        if (!state.hero.description) return '';
        const lines = parseHeroLines(state.hero.description);
        return lines[0] || '';
    },

    heroBadges(state: any): string[] {
        if (!state.hero.description) return [];
        const lines = parseHeroLines(state.hero.description);
        return lines.length > 1 ? lines.slice(1) : [];
    },

    cartItems(state: any): any[] {
        return state.menu.filter((m: any) => (state.cart[m.id] || 0) > 0);
    },

    cartItemCount(state: any): number {
        return Object.values(state.cart as Record<number, number>).reduce((a, b) => a + b, 0);
    },

    cartTotal(state: any): number {
        return state.menu.reduce(
            (sum: number, item: any) => sum + (state.cart[item.id] || 0) * item.price,
            0,
        );
    },

    filteredMenu(state: any): any[] {
        if (state.currentCategory === 'all') return state.menu;

        // If a parent category is selected, show products from parent + all its children
        const children = (state.childCategoriesMap || {})[state.currentCategory];
        if (children && children.length) {
            const childIds = new Set(children.map((c: any) => String(c.id)));
            return state.menu.filter((m: any) => {
                if (m.categoryId == null) return false;
                return String(m.categoryId) === String(state.currentCategory) || childIds.has(String(m.categoryId));
            });
        }

        // Leaf / child category selected — exact match
        return state.menu.filter((m: any) => {
            if (m.categoryId != null) return String(m.categoryId) === String(state.currentCategory);
            return false;
        });
    },

    testimonialSlides(state: any): any[][] {
        const slides: any[][] = state.testimonials.map((t: any) => [t]);
        return slides.length
            ? slides
            : [[{ customer_name: t('রিভিউ নেই'), testimonial_text: t('এই মুহূর্তে কোনো রিভিউ পাওয়া যায়নি।'), rating: 5 }]];
    },

    slTotal(state: any): number {
        return state.testimonials.length || 1;
    },

    ofGrandTotal(state: any): number {
        const total = state.menu.reduce(
            (sum: number, item: any) => sum + (state.cart[item.id] || 0) * item.price,
            0,
        );
        return Math.max(0, total + (state.ofShip ?? 0) - state.promoDiscount);
    },
};
