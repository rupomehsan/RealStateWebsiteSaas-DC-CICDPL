<template>
  <section class="cp-card">
    <div class="cp-head"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> ডেলিভারি</div>

    <!-- Already sent -->
    <div v-if="order.courier" class="cp-body">
      <dl class="cp-facts">
        <div><dt>কীভাবে</dt><dd>{{ order.courier === "steadfast" ? "Steadfast কুরিয়ার" : "নিজস্ব ডেলিভারি" }}</dd></div>
        <div v-if="order.courier_person"><dt>কে নিয়ে যাচ্ছেন</dt><dd>{{ order.courier_person }}</dd></div>
        <template v-if="order.courier === 'steadfast'">
          <div><dt>অবস্থা</dt><dd>{{ statusText }}</dd></div>
          <div><dt>পার্সেল আইডি</dt><dd>{{ order.courier_consignment_id || "—" }}</dd></div>
          <div><dt>ট্র্যাকিং কোড</dt><dd>{{ order.courier_tracking_code || "—" }}</dd></div>
          <div><dt>ক্যাশ কালেকশন</dt><dd>৳ {{ Number(order.courier_cod || 0) }}</dd></div>
        </template>
      </dl>
      <p v-if="order.courier === 'self'" class="cp-note">পৌঁছে গেলে নিচে অর্ডার স্ট্যাটাস “Delivered” করে দিন।</p>
      <div class="cp-actions">
        <button v-if="order.courier_consignment_id" type="button" class="cp-btn" :disabled="busy" @click="post('refresh')">
          <i class="fa-solid fa-rotate" aria-hidden="true"></i> অবস্থা দেখুন
        </button>
        <button v-if="canUndo" type="button" class="cp-btn cp-btn--plain" :disabled="busy" @click="undo">
          বাতিল করে আবার বাছুন
        </button>
      </div>
    </div>

    <p v-else-if="closed" class="cp-body cp-note">এই অর্ডার শেষ হয়ে গেছে, আর পাঠাতে হবে না।</p>

    <!-- Not sent yet -->
    <form v-else class="cp-body" @submit.prevent="send">
      <div class="cp-choice" role="radiogroup" aria-label="ডেলিভারি">
        <label :class="{ on: how === 'steadfast' }">
          <input v-model="how" type="radio" value="steadfast" /> <span><b>Steadfast কুরিয়ার</b><small>পার্সেল সরাসরি Steadfast-এ বুক হবে</small></span>
        </label>
        <label :class="{ on: how === 'self' }">
          <input v-model="how" type="radio" value="self" /> <span><b>নিজে ডেলিভারি</b><small>আপনি বা আপনার লোক পৌঁছে দেবেন</small></span>
        </label>
      </div>

      <template v-if="how === 'steadfast'">
        <p v-if="ready === false" class="cp-note">
          আগে Steadfast-এর API Key বসান।
          <router-link :to="{ name: 'AdminSiteSettings', query: { tab: 'courier' } }">সেটিংসে যান</router-link>
        </p>
        <template v-else>
          <div class="cp-fields">
            <label>কত টাকা তুলবে (COD)<input v-model.number="cod" type="number" min="0" step="1" class="form-control" required /></label>
            <label>কুরিয়ারের জন্য নোট (না দিলেও চলবে)<input v-model="note" type="text" maxlength="400" class="form-control" /></label>
          </div>
          <button class="cp-btn" :disabled="busy || ready === null">{{ busy ? "পাঠানো হচ্ছে…" : "Steadfast-এ পাঠান" }}</button>
        </template>
      </template>
      <template v-else>
        <div class="cp-fields">
          <label>কে নিয়ে যাচ্ছেন, নাম ও ফোন (না দিলেও চলবে)<input v-model="person" type="text" maxlength="150" class="form-control" /></label>
        </div>
        <button class="cp-btn" :disabled="busy">ডেলিভারিতে পাঠান</button>
      </template>
    </form>
  </section>
</template>

<script>
import axios from "axios";

const STATUS = {
  in_review: "Steadfast দেখছে", pending: "পথে আছে", hold: "আটকে আছে", delivered: "পৌঁছে গেছে", partial_delivered: "আংশিক ডেলিভারি",
  cancelled: "বাতিল, ফেরত আসছে", delivered_approval_pending: "পৌঁছেছে, অনুমোদনের অপেক্ষায়", partial_delivered_approval_pending: "আংশিক ডেলিভারি, অনুমোদনের অপেক্ষায়",
  cancelled_approval_pending: "বাতিল, অনুমোদনের অপেক্ষায়", unknown: "জানা যায়নি", unknown_approval_pending: "জানা যায়নি",
};

export default {
  props: { order: { type: Object, required: true } },
  emits: ["changed"],
  data() {
    return {
      how: "steadfast",
      ready: null,
      busy: false,
      note: "",
      person: "",
      cod: this.order.payment_status === "completed" ? 0 : Math.round(Number(this.order.total_amount) || 0),
    };
  },
  computed: {
    closed() {
      return ["delivered", "cancelled", "returned"].includes(this.order.order_status);
    },
    canUndo() {
      return !this.closed;
    },
    statusText() {
      return STATUS[this.order.courier_status] || this.order.courier_status || "—";
    },
  },
  async created() {
    if (this.order.courier || this.closed) return;
    try {
      this.ready = (await axios.get("courier")).data.data.ready;
      if (!this.ready) this.how = "self";
    } catch {
      this.ready = false;
    }
  },
  methods: {
    async post(action, body = {}) {
      if (this.busy) return;
      this.busy = true;
      try {
        await axios.post(`orders/${this.order.slug}/courier/${action}`, body);
        this.$emit("changed");
        return true;
      } catch (error) {
        const answer = error.response?.data;
        window.s_alert(answer?.message || "কাজটা হয়নি, আবার চেষ্টা করুন।", "error");
      } finally {
        this.busy = false;
      }
    },
    async send() {
      const body = this.how === "steadfast" ? { courier: "steadfast", cod: this.cod, note: this.note } : { courier: "self", person: this.person };
      if (await this.post("send", body)) window.s_alert(this.how === "steadfast" ? "Steadfast-এ বুক হয়েছে" : "ডেলিভারিতে পাঠানো হয়েছে");
    },
    async undo() {
      const text = this.order.courier === "steadfast"
        ? "এখানে বাতিল করলে শুধু এই অর্ডার থেকে সরবে। Steadfast-এর প্যানেলে গিয়েও পার্সেলটা বাতিল করতে হবে। বাতিল করবেন?"
        : "ডেলিভারি বাতিল করবেন?";
      if (await window.s_confirm(text, "হ্যাঁ, বাতিল করুন")) await this.post("cancel");
    },
  },
};
</script>

<style scoped>
.cp-card { margin-bottom: 20px; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 14px; overflow: hidden; color: var(--text-primary); }
.cp-head { display: flex; align-items: center; gap: 8px; padding: 15px 24px; border-bottom: 1px solid var(--border-color); font-size: 15px; font-weight: 700; }
.cp-body { padding: 20px 24px; margin: 0; }
.cp-note { color: var(--text-light); }
.cp-choice { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px; }
.cp-choice label { display: flex; align-items: center; gap: 12px; margin: 0; padding: 14px 16px; border: 1px solid var(--border-color); border-radius: 10px; cursor: pointer; }
.cp-choice label.on { border-color: var(--primary-color); box-shadow: inset 0 0 0 1px var(--primary-color); }
.cp-choice small { display: block; color: var(--text-light); }
.cp-choice input { width: 18px; height: 18px; flex: none; }
.cp-fields { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 16px; }
.cp-fields label { margin: 0; font-size: 13px; }
.cp-fields input { margin-top: 6px; }
.cp-facts { display: flex; flex-wrap: wrap; gap: 14px 36px; margin: 0 0 16px; }
.cp-facts dt { font-size: 12px; font-weight: 500; color: var(--text-light); }
.cp-facts dd { margin: 2px 0 0; font-weight: 600; }
.cp-actions { display: flex; flex-wrap: wrap; gap: 10px; }
.cp-btn { padding: 10px 22px; border: 1px solid #198754; border-radius: 8px; background: #198754; color: #fff; font-weight: 600; }
.cp-btn:disabled { opacity: 0.6; cursor: not-allowed; }
.cp-btn--plain { background: transparent; border-color: var(--border-color); color: var(--text-primary); }
@media (max-width: 640px) { .cp-choice, .cp-fields { grid-template-columns: 1fr; } .cp-body, .cp-head { padding-left: 16px; padding-right: 16px; } }
</style>
