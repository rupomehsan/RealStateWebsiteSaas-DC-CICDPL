<template>
  <div class="iv bk" translate="no">
    <page-header :title="say('Automatic calls and WhatsApp texts', 'নিজে থেকে ফলো-আপ ও WhatsApp লেখা')" :subtitle="say('Calls that put themselves on the list, and texts you send often.', 'কখন ফলো-আপ নিজে তালিকায় আসবে, আর যে লেখাগুলো বারবার পাঠান।')" />
    <form v-if="s" @submit.prevent="save">
      <section>
        <h2>{{ say("Automatic calls", "নিজে থেকে ফলো-আপ") }}</h2>
        <div class="grid2">
          <div v-for="r in ['delivered', 'away']" :key="r" class="box">
            <label class="on"><input v-model="s.rules[r].on" type="checkbox" class="form-check-input" /> <b>{{ names[r] }}</b></label>
            <p class="hint">{{ about[r] }}</p>
            <template v-if="s.rules[r].on">
              <label class="iv-lab">{{ say("After how many days", "কত দিন পর") }}<input v-model.number="s.rules[r].days" class="form-control" type="number" min="1" max="730" required /></label>
              <label class="iv-lab mb-0">{{ say("What the call is for", "কী জন্য ফোন") }}<input v-model.trim="s.rules[r].why" class="form-control" maxlength="500" required /></label>
            </template>
          </div>
        </div>
      </section>
      <section>
        <h2>{{ say("WhatsApp texts", "WhatsApp লেখা") }}</h2>
        <p class="hint">{{ say("These words fill themselves in:", "এগুলো নিজে বসে যায়:") }} <code v-pre>{নাম}</code> <code v-pre>{দোকান}</code> <code v-pre>{বাকি}</code></p>
        <div class="grid2">
          <div v-for="(t, i) in s.texts" :key="i" class="box">
            <label class="iv-lab">{{ say("Name of the text", "লেখার নাম") }}<input v-model.trim="t.title" class="form-control" maxlength="60" required /></label>
            <label class="iv-lab">{{ say("Text", "লেখা") }}<textarea v-model="t.text" class="form-control" rows="4" maxlength="1000" required></textarea></label>
            <button type="button" class="btn btn-light btn-sm" @click="s.texts.splice(i, 1)">{{ say("Delete", "মুছুন") }}</button>
          </div>
        </div>
        <button v-if="s.texts.length < 20" type="button" class="btn btn-light btn-sm mt-2" @click="s.texts.push({ title: '', text: '' })">+ {{ say("New text", "নতুন লেখা") }}</button>
      </section>
      <button type="submit" class="btn btn-primary" :disabled="busy">{{ say("Save", "সেভ করুন") }}</button>
    </form>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { get, say, send } from "../../AccountManagement/Books/books.js";
import { forget_texts } from "./crm.js";

const [s, busy] = [ref(null), ref(false)];
get("/crm/settings").then((d) => (s.value = d)).catch(() => {});
const names = computed(() => ({ delivered: say("After a delivery", "ডেলিভারির পর"), away: say("Has not bought for long", "অনেকদিন না কিনলে") }));
const about = computed(() => ({
  delivered: say("For online orders. Counter sales are left out: they tried it on there.", "শুধু অনলাইন অর্ডারে। দোকানে এসে যারা কিনেছেন, তারা দেখেই নিয়েছেন।"),
  away: say("Counted from their last order.", "শেষ অর্ডারের দিন থেকে গোনা হয়।"),
}));
async function save() {
  if (busy.value) return;
  busy.value = true;
  await send("/crm/settings", s.value).then((d) => { s.value = d; forget_texts(); window.s_alert(say("Saved", "সেভ হয়েছে")); }).catch(() => {});
  busy.value = false;
}
</script>

<style scoped>
.on { display: flex; align-items: center; gap: 10px; margin: 0 0 8px; color: var(--text-primary); }
code { margin-right: 6px; }
</style>
