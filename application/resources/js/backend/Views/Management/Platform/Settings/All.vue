<template>
  <div class="crud-form">
    <page-header title="Settings" subtitle="How the platform sends e-mail and how shops pay you." />

    <ul class="nav nav-tabs pf-tabs mb-3" role="tablist">
      <li v-for="t in TABS" :key="t.key" class="nav-item">
        <button type="button" role="tab" class="nav-link" :class="{ active: tab === t.key }" :aria-selected="tab === t.key" @click="openTab(t.key)">{{ t.label }}</button>
      </li>
    </ul>

    <div v-if="!saved" class="card"><div class="card-body"><span class="skeleton"></span></div></div>

    <!-- SMTP -->
    <template v-else-if="tab === 'mail'">
      <div v-if="!saved.mail.host" class="alert alert-warning"><span><b>No SMTP account is saved yet.</b> Signup codes, welcome mails and payment reminders may not arrive until you fill this in.</span></div>
      <form class="card" autocomplete="off" @submit.prevent="save('mail', mail)">
        <div class="card-header"><h5 class="card-title mb-0">SMTP account</h5></div>
        <div class="card-body">
          <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <span class="text-muted">Fill in for:</span>
            <button v-for="p in PRESETS" :key="p.name" type="button" class="btn btn-sm" :class="mail.host === p.values.host ? 'btn-primary' : 'btn-light'" :aria-pressed="mail.host === p.values.host" translate="no" @click="Object.assign(mail, p.values)">{{ p.name }}</button>
          </div>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="m-host">Mail server (host)</label><input id="m-host" v-model.trim="mail.host" class="form-control" required maxlength="150" placeholder="smtp.gmail.com" /><field-error :errors="errors.host" /></div>
            <div class="col-md-3"><label class="form-label" for="m-port">Port</label><input id="m-port" v-model.number="mail.port" type="number" min="1" max="65535" class="form-control" required /><field-error :errors="errors.port" /></div>
            <div class="col-md-3">
              <label class="form-label" for="m-enc">Security</label>
              <select id="m-enc" v-model="mail.encryption" class="form-select"><option value="tls">TLS (587)</option><option value="ssl">SSL (465)</option><option value="none">None</option></select>
            </div>
            <div class="col-md-6"><label class="form-label" for="m-user">Username</label><input id="m-user" v-model.trim="mail.username" class="form-control" maxlength="150" autocomplete="off" placeholder="you@gmail.com" /><field-error :errors="errors.username" /></div>
            <div class="col-md-6">
              <label class="form-label" for="m-pass">Password</label>
              <input id="m-pass" v-model="mail.password" type="password" class="form-control" maxlength="255" autocomplete="new-password" :placeholder="saved.mail.password_set ? '••••••••' : ''" />
              <field-error :errors="errors.password" />
              <small class="text-muted">{{ saved.mail.password_set ? "Saved. Leave empty to keep it." : "For Gmail use an app password, not your normal password." }}</small>
            </div>
            <div class="col-md-6"><label class="form-label" for="m-from">Sender e-mail</label><input id="m-from" v-model.trim="mail.from_address" type="email" class="form-control" required maxlength="150" /><field-error :errors="errors.from_address" /><small class="text-muted">Usually the same as the username.</small></div>
          </div>
        </div>
        <div class="card-footer form-actions"><button class="btn btn-primary" :disabled="saving"><i class="fa-solid fa-check" aria-hidden="true"></i> Save changes</button></div>
      </form>

      <form class="card mt-3" @submit.prevent="sendTest">
        <div class="card-header"><h5 class="card-title mb-0">Send a test e-mail</h5></div>
        <div class="card-body">
          <div class="d-flex flex-wrap gap-2">
            <input v-model.trim="testTo" type="email" class="form-control" style="max-width: 340px" required placeholder="name@example.com" aria-label="Send to" />
            <button class="btn btn-light" :disabled="testing || !saved.mail.host"><span v-if="testing" class="spinner-border spinner-border-sm" aria-hidden="true"></span> Send test</button>
          </div>
          <small class="text-muted d-block mt-2">Save first: the test uses the saved account.</small>
          <div v-if="test" class="alert mt-3 mb-0" :class="test.ok ? 'alert-success' : 'alert-danger'" style="overflow-wrap: anywhere">{{ test.text }}</div>
        </div>
      </form>
    </template>

    <!-- E-mail design -->
    <form v-else-if="tab === 'design'" @submit.prevent="save('email', email)">
      <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Choose a design</h5></div>
        <div class="card-body">
          <p class="text-muted">Signup codes, welcome mails, bills and reminders all go out in the design you choose.</p>
          <div class="ed-grid" role="radiogroup" aria-label="Choose a design">
            <label v-for="d in saved.designs" :key="d.key" class="ed-card" :class="{ on: email.design === d.key }">
              <span class="ed-thumb" aria-hidden="true"><iframe v-if="thumbs[d.key]" :srcdoc="thumbs[d.key]" sandbox="" tabindex="-1" scrolling="no"></iframe></span>
              <span class="ed-name"><input v-model="email.design" type="radio" name="design" :value="d.key" class="form-check-input" @change="email.color = null" /> <span translate="no">{{ d.name }}</span></span>
            </label>
          </div>
          <field-error :errors="errors.design" />
          <div class="row g-3 mt-1">
            <div class="col-12">
              <label class="form-label" for="e-lang">E-mail language</label>
              <select id="e-lang" v-model="email.language" class="form-select" style="max-width: 260px"><option value="en" translate="no">English</option><option value="bn" translate="no">বাংলা</option></select>
              <small class="text-muted">All e-mails to shop owners go out in this language: welcome, bills, reminders and new orders.</small>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="e-color">Main colour</label>
              <div class="d-flex gap-2"><input id="e-color" :value="email.color || designColor" type="color" class="form-control form-control-color" @change="email.color = $event.target.value" /><button v-if="email.color" type="button" class="btn btn-light btn-sm" @click="email.color = null">Original colour</button></div>
              <field-error :errors="errors.color" />
            </div>
            <div class="col-md-8">
              <div class="form-check mt-md-4"><input id="e-pass" v-model="email.send_password" type="checkbox" class="form-check-input" /><label class="form-check-label" for="e-pass">Show the admin password in the welcome e-mail</label></div>
              <small class="text-muted">The login address and e-mail are always there. Anyone who can read the mailbox can read the password too.</small>
            </div>
          </div>
        </div>
        <div class="card-footer form-actions"><button class="btn btn-primary" :disabled="saving"><i class="fa-solid fa-check" aria-hidden="true"></i> Save changes</button></div>
      </div>

      <div class="card mt-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h5 class="card-title mb-0">Preview</h5>
          <div class="btn-group btn-group-sm"><button v-for="s in SAMPLES" :key="s.key" type="button" class="btn" :class="sample === s.key ? 'btn-primary' : 'btn-light'" @click="sample = s.key">{{ s.label }}</button></div>
        </div>
        <div class="card-body p-0"><iframe class="ed-preview" :srcdoc="preview" sandbox="" title="Preview"></iframe></div>
      </div>
    </form>

    <!-- Login safety -->
    <form v-else-if="tab === 'security'" class="card" @submit.prevent="setLoginCode(true)">
      <div class="card-header"><h5 class="card-title mb-0">Code by e-mail at login</h5></div>
      <div class="card-body">
        <p class="text-muted">After the password, a 6-digit code is sent to your e-mail. Somebody who knows only your password cannot get in.</p>
        <p class="mb-3"><span class="badge" :class="saved.security.login_code ? 'bg-success' : 'bg-secondary'">{{ saved.security.login_code ? "On" : "Off" }}</span> <span class="ms-2" translate="no">{{ saved.security.email }}</span></p>
        <button v-if="saved.security.login_code" type="button" class="btn btn-light" :disabled="saving" @click="setLoginCode(false)">Turn off</button>
        <template v-else>
          <div v-if="codeSent" class="mb-3"><label class="form-label" for="s-code">Code from the e-mail</label><input id="s-code" v-model.trim="code" class="form-control" style="max-width: 220px" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required /></div>
          <button class="btn btn-primary" :disabled="saving">{{ codeSent ? "Confirm and turn on" : "Send me a code to turn it on" }}</button>
        </template>
      </div>
    </form>

    <!-- Payments -->
    <form v-else autocomplete="off" @submit.prevent="save('payment', payment)">
      <div v-if="!canPay" class="alert alert-warning"><span><b>Websites cannot pay you yet.</b> Add at least one number, bank details or online payment.</span></div>

      <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Mobile banking</h5></div>
        <div class="card-body">
          <p class="text-muted">Websites send the money here and give you the Transaction ID. You confirm it under Invoices &amp; payments.</p>
          <div v-for="m in METHODS" :key="m.key" class="row g-2 align-items-end mb-2">
            <div class="col-md-5"><label class="form-label" :for="`y-${m.key}`" translate="no">{{ m.label }}</label><input :id="`y-${m.key}`" v-model.trim="payment[m.key]" class="form-control" maxlength="20" placeholder="01XXXXXXXXX" inputmode="tel" /><field-error :errors="errors[m.key]" /></div>
            <div class="col-md-4">
              <label class="form-label" :for="`y-${m.key}-type`">Account type</label>
              <select :id="`y-${m.key}-type`" v-model="payment[`${m.key}_type`]" class="form-select"><option value="personal">Personal (Send Money)</option><option value="merchant">Merchant (Payment)</option><option value="agent">Agent (Cash Out)</option></select>
            </div>
          </div>
        </div>
      </div>

      <div class="card mt-3">
        <div class="card-header"><h5 class="card-title mb-0">Bank and note</h5></div>
        <div class="card-body">
          <label class="form-label" for="y-bank">Bank details</label>
          <textarea id="y-bank" v-model.trim="payment.bank" class="form-control mb-3" rows="4" maxlength="1000" placeholder="Bank, branch, account name, account number"></textarea>
          <label class="form-label" for="y-note">Note for shops</label>
          <input id="y-note" v-model.trim="payment.note" class="form-control" maxlength="500" />
        </div>
      </div>

      <div class="card mt-3">
        <div class="card-header"><h5 class="card-title mb-0">Online payment (SSLCommerz)</h5></div>
        <div class="card-body">
          <div class="form-check mb-3"><input id="y-online" v-model="payment.online" type="checkbox" class="form-check-input" /><label class="form-check-label" for="y-online">Websites can pay online by card, bKash or Nagad. It is confirmed by itself.</label></div>
          <div v-if="payment.online" class="row g-3">
            <div class="col-md-6"><label class="form-label" for="y-store">Store ID</label><input id="y-store" v-model.trim="payment.store_id" class="form-control" maxlength="100" autocomplete="off" /><field-error :errors="errors.store_id" /></div>
            <div class="col-md-6">
              <label class="form-label" for="y-secret">Store password</label>
              <input id="y-secret" v-model="payment.store_password" type="password" class="form-control" maxlength="255" autocomplete="new-password" :placeholder="saved.payment.store_password_set ? '••••••••' : ''" />
              <field-error :errors="errors.store_password" />
              <small v-if="saved.payment.store_password_set" class="text-muted">Saved. Leave empty to keep it.</small>
            </div>
            <div class="col-12"><div class="form-check"><input id="y-sandbox" v-model="payment.sandbox" type="checkbox" class="form-check-input" /><label class="form-check-label" for="y-sandbox">Test mode (sandbox): no real money moves</label></div></div>
          </div>
        </div>
        <div class="card-footer form-actions"><button class="btn btn-primary" :disabled="saving"><i class="fa-solid fa-check" aria-hidden="true"></i> Save changes</button></div>
      </div>
    </form>
  </div>
</template>

<script>
import api, { errorMessage } from "../api.js";
import FieldError from "../components/FieldError.vue";

const SAMPLES = [{ key: "welcome", label: "Welcome" }, { key: "code", label: "Signup code" }, { key: "notice", label: "Reminder" }];
const METHODS = [{ key: "bkash", label: "bKash" }, { key: "nagad", label: "Nagad" }, { key: "rocket", label: "Rocket" }];

export default {
  components: { FieldError },
  data: () => ({
    saved: null, tab: "mail", mail: {}, payment: {}, errors: {}, saving: false, testing: false, testTo: "", test: null, METHODS, SAMPLES,
    code: "", codeSent: false, email: {}, sample: "welcome", preview: "", thumbs: {},
    TABS: [{ key: "mail", label: "E-mail (SMTP)" }, { key: "design", label: "E-mail design" }, { key: "payment", label: "Payments" }, { key: "security", label: "Login safety" }],
    PRESETS: [
      { name: "Gmail", values: { host: "smtp.gmail.com", port: 587, encryption: "tls" } },
      { name: "Outlook", values: { host: "smtp.office365.com", port: 587, encryption: "tls" } },
      { name: "Zoho", values: { host: "smtp.zoho.com", port: 465, encryption: "ssl" } },
      { name: "Hostinger", values: { host: "smtp.hostinger.com", port: 465, encryption: "ssl" } },
    ],
  }),
  computed: {
    designColor() {
      return this.saved.designs.find((d) => d.key === this.email.design)?.color;
    },
    previewKey() {
      return this.tab === "design" && this.saved ? [this.email.design, this.email.color, this.sample, this.email.language].join() : "";
    },
    canPay() {
      const p = this.saved.payment;
      return Boolean(p.online || p.bank || METHODS.some((m) => p[m.key]));
    },
  },
  watch: {
    previewKey(key) {
      if (key) this.showPreview(key);
    },
  },
  created() {
    if (this.TABS.some((t) => t.key === this.$route.query.tab)) this.tab = this.$route.query.tab;
    this.load();
  },
  methods: {
    /** The address keeps the tab, so a refresh opens the same one. */
    openTab(key) {
      this.tab = key;
      this.$router.replace({ query: { ...this.$route.query, tab: key } });
    },
    async load() {
      try {
        const data = (await api.get("settings")).data.data;
        const { password_set, ...mail } = data.mail;
        const { store_password_set, ...payment } = data.payment;
        this.mail = { host: "", port: 587, encryption: "tls", username: "", from_address: "", ...mail, password: "" };
        this.payment = { bank: "", note: "", online: false, sandbox: true, store_id: "", ...payment, store_password: "" };
        METHODS.forEach(({ key }) => (this.payment[`${key}_type`] ||= "personal"));
        this.email = { ...data.email };
        this.saved = data;
      } catch (e) {
        window.s_alert(errorMessage(e), "error");
      }
    },
    async sampleHtml(design, color, type) {
      return (await api.get("settings/email/preview", { params: { design, type, color: color || undefined, language: this.email.language } })).data.data.html;
    },
    async showPreview(key) {
      try {
        const html = await this.sampleHtml(this.email.design, this.email.color, this.sample);
        if (key === this.previewKey) this.preview = html;
        if (!Object.keys(this.thumbs).length) {
          const all = await Promise.all(this.saved.designs.map(async (d) => [d.key, await this.sampleHtml(d.key, null, "welcome")]));
          this.thumbs = Object.fromEntries(all);
        }
      } catch (e) {
        window.s_alert(errorMessage(e), "error");
      }
    },
    async save(part, values) {
      this.saving = true;
      this.errors = {};
      this.test = null;
      try {
        await api.put(`settings/${part}`, values);
        window.s_alert("Saved");
        await this.load();
      } catch (e) {
        this.errors = e.response?.data?.errors || {};
        window.s_alert(errorMessage(e), "error");
      } finally {
        this.saving = false;
      }
    },
    async setLoginCode(on) {
      this.saving = true;
      try {
        const { data } = await api.put("settings/security", { login_code: on, code: on ? this.code || undefined : undefined });
        this.codeSent = Boolean(data.data?.code_sent);
        this.code = "";
        window.s_alert(this.codeSent ? "We sent you a code" : "Saved");
        if (!this.codeSent) await this.load();
      } catch (e) {
        window.s_alert(errorMessage(e), "error");
      } finally {
        this.saving = false;
      }
    },
    async sendTest() {
      this.testing = true;
      this.test = null;
      try {
        await api.post("settings/mail/test", { to: this.testTo });
        this.test = { ok: true, text: "Test e-mail sent. Look in the inbox and the spam folder." };
      } catch (e) {
        this.test = { ok: false, text: errorMessage(e) };
      } finally {
        this.testing = false;
      }
    },
  },
};
</script>

<style scoped>
.ed-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; }
.ed-card { display: block; border: 2px solid var(--bs-border-color); border-radius: 10px; overflow: hidden; cursor: pointer; }
.ed-card.on { border-color: var(--bs-primary); }
.ed-card:focus-within { outline: 2px solid var(--bs-primary); outline-offset: 2px; }
.ed-thumb { display: block; position: relative; height: 200px; overflow: hidden; background: #fff; }
.ed-thumb iframe { position: absolute; left: 50%; top: 0; width: 600px; height: 700px; margin-left: -300px; border: 0; transform: scale(0.34); transform-origin: top center; pointer-events: none; }
.ed-name { display: flex; align-items: center; gap: 8px; padding: 9px 12px; font-weight: 600; }
.ed-name input { margin: 0; }
.ed-preview { display: block; width: 100%; height: 720px; border: 0; background: #fff; }
</style>
