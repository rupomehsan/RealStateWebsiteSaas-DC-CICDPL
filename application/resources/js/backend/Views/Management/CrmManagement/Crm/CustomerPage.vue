<template>
  <div class="iv bk" translate="no">
    <template v-if="c">
      <page-header :title="c.name || c.phone || '—'" :subtitle="[c.name && c.phone, c.address].filter(Boolean).join(' · ')">
        <template #actions>
          <reach-buttons :customer="c" />
          <button v-if="can('customer-edit')" type="button" class="btn btn-light btn-sm" @click="dialog = 'edit'">{{ say("Edit", "বদলান") }}</button>
          <button v-if="can('customer-contact-history-create')" type="button" class="btn btn-primary btn-sm" @click="dialog = 'note'"><i class="fa-solid fa-pen" aria-hidden="true"></i> {{ say("Write a note", "নোট লিখুন") }}</button>
        </template>
      </page-header>

      <div class="facts">
        <span class="status-badge" :class="seg_class(c.segment)">{{ segment(c.segment) }}</span>
        <label>{{ say("Group", "গ্রুপ") }}: <select v-if="can('customer-edit')" :value="c.group_id || ''" class="form-control form-control-sm" @change="setGroup($event.target.value)"><option value="">{{ say("No group", "কোনো গ্রুপ নেই") }}</option><option v-for="g in c.groups" :key="g.id" :value="g.id">{{ g.title }}</option></select><b v-else>{{ c.group || say("No group", "কোনো গ্রুপ নেই") }}</b></label>
        <span v-if="c.from">{{ say("Came from", "এসেছে") }}: <b>{{ from(c.from) }}</b></span>
        <span>{{ say("Since", "শুরু") }}: <b>{{ day(c.since) }}</b></span>
        <span v-if="c.account"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ say("Has an account on the website", "ওয়েবসাইটে অ্যাকাউন্ট আছে") }}</span>
      </div>

      <div class="facts wears">
        <template v-if="c.size || c.height || c.likes">
          <span v-if="c.size">{{ say("Size", "সাইজ") }}: <b>{{ c.size }}</b></span><span v-if="c.height">{{ say("Height", "লম্বা") }}: <b>{{ c.height }}</b></span><span v-if="c.likes">{{ say("Likes", "পছন্দ") }}: <b>{{ c.likes }}</b></span>
        </template>
        <button v-else-if="can('customer-edit')" type="button" class="btn btn-light btn-sm" @click="dialog = 'edit'">+ {{ say("Write size and likes", "মাপ ও পছন্দ লিখুন") }}</button>
      </div>

      <div class="iv-sums">
        <div>{{ say("Orders", "অর্ডার") }}<strong>{{ c.history.total }}</strong><small>{{ say(`${c.history.delivered} taken · ${c.history.returned} returned · ${c.history.cancelled} cancelled`, `${c.history.delivered}টা নিয়েছেন · ${c.history.returned}টা ফেরত · ${c.history.cancelled}টা বাতিল`) }}</small></div>
        <div>{{ say("Bought in all", "মোট কেনা") }}<strong>{{ tk(c.bought) }}</strong><small>{{ say("Delivered, less returns", "ডেলিভারি হওয়া, ফেরত বাদে") }}</small></div>
        <div :class="{ bad: c.due }">{{ say("Due", "বাকি") }}<strong>{{ tk(c.due) }}</strong><small v-if="c.due && can('account-transaction-view')"><router-link :to="{ name: 'BooksReceivable' }">{{ say("Customer due", "কাস্টমারের বাকি") }}</router-link></small></div>
        <div>{{ say("Given back", "ফেরত দেওয়া টাকা") }}<strong>{{ tk(c.returned) }}</strong></div>
      </div>

      <div class="grid2">
        <section>
          <h2>{{ say("Orders", "অর্ডার") }}</h2>
          <list-card><tbody>
              <tr v-for="o in c.orders" :key="o.id"><td><router-link class="name" :to="`/order/details/${o.slug}`"><b>{{ o.number }}</b></router-link><small>{{ day(o.time) }} · {{ o.pos ? say("Shop", "দোকান") : say("Online", "অনলাইন") }}</small></td><td><span class="status-badge" :class="state_class(o.status)">{{ state(o.status) }}</span></td><td class="num">{{ tk(o.total) }}<small v-if="o.back">{{ say("Back", "ফেরত") }}: {{ tk(o.back) }}</small><small v-if="o.due" class="low">{{ say("Due", "বাকি") }}: {{ tk(o.due) }}</small></td></tr>
              <tr v-if="!c.orders.length"><td class="none">{{ c.sees_orders ? say("No order yet", "এখনো কোনো অর্ডার নেই") : say("Your role cannot see orders", "আপনার রোলে অর্ডার দেখার অনুমতি নেই") }}</td></tr>
            </tbody></list-card>
        </section>
        <div>
          <section>
            <h2>{{ say("Next call", "পরের ফোন") }}</h2>
            <list-card><tbody>
                <tr v-for="k in c.calls" :key="k.id"><td><b :class="{ out: k.date < c.today, low: k.date === c.today }">{{ day(k.date) }}</b><small>{{ k.why }}</small></td><td class="acts"><template v-if="can('customer-next-contact-date-edit')"><button type="button" class="btn btn-primary btn-sm" @click="open('done', k)">{{ say("Called", "কথা হয়েছে") }}</button><button type="button" class="btn btn-light btn-sm" @click="open('move', k)">{{ say("Another day", "অন্য দিন") }}</button></template></td></tr>
                <tr v-if="!c.calls.length"><td>{{ say("No call planned", "কোনো ফোনের দিন ঠিক নেই") }}</td><td class="acts"><button v-if="can('customer-next-contact-date-create')" type="button" class="btn btn-light btn-sm" @click="open('move', null)">{{ say("Choose a day", "দিন ঠিক করুন") }}</button></td></tr>
              </tbody></list-card>
          </section>
          <section>
            <h2>{{ say("Notes", "নোট") }}</h2>
            <list-card><tbody>
                <tr v-for="n in c.notes" :key="n.id"><td><div class="text">{{ n.text }}</div><small>{{ [day(n.date), n.by].filter(Boolean).join(" · ") }}</small></td></tr>
                <tr v-if="!c.notes.length"><td class="none">{{ say("Nothing written yet", "এখনো কিছু লেখা হয়নি") }}</td></tr>
              </tbody></list-card>
          </section>
          <section v-if="c.messages.length">
            <h2>{{ say("Messages from the website", "ওয়েবসাইট থেকে পাঠানো মেসেজ") }}</h2>
            <list-card><tbody><tr v-for="m in c.messages" :key="m.id"><td><div class="text">{{ m.text }}</div><small>{{ [day(m.time), topic(m.topic), stage(m.stage)].filter(Boolean).join(" · ") }}</small></td></tr></tbody></list-card>
          </section>
        </div>
      </div>
      <button v-if="can('customer-delete')" type="button" class="btn btn-light btn-sm" @click="remove">{{ say("Delete this customer", "এই কাস্টমার মুছুন") }}</button>

      <customer-form v-if="dialog === 'edit'" :customer="c" :groups="c.groups" @close="dialog = ''" @saved="done" />
      <call-dialog v-else-if="dialog" :customer="c" :mode="dialog" :call="call" :today="c.today" @close="dialog = ''" @saved="done" />
    </template>
    <p v-else-if="missing" class="none">{{ say("This customer was not found", "এই কাস্টমার পাওয়া যায়নি") }}</p>
  </div>
</template>

<script setup>
import { ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { can, day, get, say, send, tk } from "../../AccountManagement/Books/books.js";
import CallDialog from "./CallDialog.vue";
import CustomerForm from "./CustomerForm.vue";
import ReachButtons from "./ReachButtons.vue";
import { from, seg_class, segment, stage, state, state_class, topic } from "./crm.js";

const [id, router] = [useRoute().params.id, useRouter()];
const [c, dialog, call, missing] = [ref(null), ref(""), ref(null), ref(false)];
const load = () => get(`/crm/customers/${id}`).then((d) => (c.value = d)).catch(() => (missing.value = !c.value));
load();
const open = (mode, k) => ([call.value, dialog.value] = [k, mode]);
function done() {
  [dialog.value, call.value] = ["", null];
  window.s_alert(say("Saved", "সেভ হয়েছে"));
  load();
}
const setGroup = (group) => send(`/crm/customers/${id}`, { only_group: true, group: group || null }).then(() => window.s_alert(say("Saved", "সেভ হয়েছে"))).catch(() => {}).finally(load);
async function remove() {
  if (!(await window.s_confirm(say("Delete this customer? Their orders stay. If they order again, they come back here.", "এই কাস্টমার মুছবেন? অর্ডারগুলো থাকবে। আবার অর্ডার করলে কাস্টমার নিজেই ফিরে আসবে।"), say("Delete", "মুছুন")))) return;
  await send(`/crm/customers/${id}/delete`).then(() => router.push({ name: "CrmCustomers" })).catch(() => {});
}
</script>

<style scoped>
.facts { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 20px; margin: 0 0 16px; color: var(--text-secondary); font-size: 0.88rem; }
.facts label { display: inline-flex; align-items: center; gap: 6px; margin: 0; }
.facts select { width: auto; }
.facts b { color: var(--text-primary); font-weight: 600; }
.text { white-space: pre-line; overflow-wrap: anywhere; }
</style>
