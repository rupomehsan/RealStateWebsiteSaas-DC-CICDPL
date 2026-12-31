<template>
  <div class="cs-panel">
    <h6><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> Steadfast Courier</h6>
    <p class="cs-note">Connect your Steadfast account and send an order to the courier with one click from the order page. You can still deliver any order yourself.</p>

    <template v-if="state?.ready">
      <p class="cs-ok"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> <span>Steadfast is connected</span> <code>{{ state.hint }}</code></p>
      <p v-if="balance !== null"><span>Current balance</span>: <b>৳ {{ balance }}</b></p>
      <div class="cs-actions">
        <button type="button" class="btn btn-light" :disabled="busy" @click="check">Check connection</button>
        <button type="button" class="btn btn-light" :disabled="busy" @click="remove">Disconnect</button>
      </div>
    </template>

    <form v-else-if="state" @submit.prevent="save">
      <label for="cs-api">API Key</label>
      <input id="cs-api" v-model.trim="api_key" type="text" class="form-control" autocomplete="off" required />
      <label for="cs-secret">Secret Key</label>
      <input id="cs-secret" v-model.trim="secret_key" type="password" class="form-control" autocomplete="new-password" required />
      <p class="cs-note">You get both keys from the API page of your Steadfast merchant panel.</p>
      <button type="submit" class="btn btn-primary" :disabled="busy">Check and save</button>
    </form>
  </div>
</template>

<script>
import axios from "axios";

export default {
  data: () => ({ state: null, balance: null, api_key: "", secret_key: "", busy: false }),
  async created() {
    this.state = (await axios.get("courier")).data.data;
  },
  methods: {
    async run(request) {
      if (this.busy) return null;
      this.busy = true;
      try {
        return (await request()).data.data;
      } catch (error) {
        window.s_alert(error.response?.data?.message || "Something went wrong", "error");
        return null;
      } finally {
        this.busy = false;
      }
    },
    async save() {
      const answer = await this.run(() => axios.post("courier/save", { api_key: this.api_key, secret_key: this.secret_key }));
      if (!answer) return;
      this.state = answer;
      this.balance = answer.balance;
      this.api_key = this.secret_key = "";
      window.s_alert("Steadfast is connected");
    },
    async check() {
      const answer = await this.run(() => axios.get("courier/balance"));
      if (answer) this.balance = answer.balance;
    },
    async remove() {
      if (!(await window.s_confirm("Disconnect Steadfast?", "Disconnect"))) return;
      const answer = await this.run(() => axios.post("courier/remove"));
      if (answer) [this.state, this.balance] = [answer, null];
    },
  },
};
</script>

<style scoped>
.cs-panel { max-width: 620px; padding: 24px; color: var(--text-primary); }
.cs-note { margin: 8px 0 18px; font-size: 0.88rem; color: var(--text-light); }
.cs-panel label { margin: 0 0 6px; }
.cs-panel .form-control { margin-bottom: 14px; }
.cs-ok { display: flex; align-items: center; gap: 8px; }
.cs-ok i { color: #198754; }
.cs-actions { display: flex; gap: 10px; }
</style>
