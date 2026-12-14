<script setup lang="ts">
import { computed, ref, watch } from 'vue'

const props = defineProps<{ unlocked: boolean }>()
const current = computed(() => props.unlocked ? 'akad' : 'diagnostic')
const active = ref(current.value)
watch(current, next => { active.value = next })

const stops = computed(() => [
  {
    id: 'diagnostic', title: 'Diagnostik awal', status: props.unlocked ? 'Selesai' : 'Mulai di sini',
    symbol: props.unlocked ? '✓' : '◇',
    summary: 'Jawab satu pertanyaan untuk memeriksa pemahaman awal tentang akad.',
    reason: props.unlocked ? 'Jawaban yang tepat sudah tersimpan untuk akunmu.' : 'Jawab dengan tepat untuk membuka rekomendasi pertama.',
    action: { name: 'diagnostic' }, actionLabel: props.unlocked ? 'Ulangi diagnostik' : 'Mulai diagnostik',
  },
  {
    id: 'akad', title: 'Dasar akad', status: props.unlocked ? 'Direkomendasikan' : 'Terkunci',
    symbol: props.unlocked ? '✧' : '–',
    summary: 'Tinjau contoh pemesanan buku dan temukan ketentuan yang belum disepakati.',
    reason: props.unlocked ? 'Terbuka karena kamu menjawab diagnostik awal dengan tepat.' : 'Selesaikan diagnostik awal dengan jawaban yang tepat.',
    action: props.unlocked ? { name: 'example', query: { from: 'path' } } : null, actionLabel: 'Mulai belajar',
  },
  {
    id: 'practice', title: 'Latihan singkat', status: 'Belum tersedia', symbol: '–',
    summary: 'Latih pemahaman tentang ketentuan transaksi.',
    reason: 'Latihan ini belum tersedia di purwarupa.',
    action: null, actionLabel: '',
  },
  {
    id: 'case', title: 'Studi kasus transaksi', status: 'Belum tersedia', symbol: '–',
    summary: 'Terapkan konsep akad pada situasi baru.',
    reason: 'Studi kasus lanjutan belum tersedia di purwarupa.',
    action: null, actionLabel: '',
  },
])
</script>

<template>
  <ol class="trail" aria-label="Tahapan Unit 1">
    <li v-for="stop in stops" :key="stop.id" class="trail-step" :class="{ 'trail-open': active === stop.id }">
      <div class="station">
        <i class="station-connector" aria-hidden="true"></i>
        <button
          type="button"
          class="station-button"
          :class="{ current: current === stop.id, complete: stop.status === 'Selesai', unavailable: !stop.action }"
          :aria-current="current === stop.id ? 'step' : undefined"
          :aria-expanded="active === stop.id"
          :aria-controls="'trail-detail-' + stop.id"
          @click="active = active === stop.id ? '' : stop.id"
        >
          <span class="station-gem" aria-hidden="true"><span>{{ stop.symbol }}</span></span>
          <span class="station-label">
            <strong>{{ stop.title }}</strong>
            <small>{{ stop.status }}</small>
          </span>
        </button>
      </div>
      <Transition name="reveal">
        <section v-show="active === stop.id" :inert="active !== stop.id" :id="'trail-detail-' + stop.id" class="trail-detail" :aria-labelledby="'trail-title-' + stop.id">
          <h2 :id="'trail-title-' + stop.id">{{ stop.title }}</h2>
          <p class="trail-summary">{{ stop.summary }}</p>
          <dl class="trail-reason">
            <dt>{{ stop.action ? 'Mengapa tahap ini?' : 'Akses tahap' }}</dt>
            <dd>{{ stop.reason }}</dd>
          </dl>
          <RouterLink v-if="stop.action" class="trail-action" :to="stop.action">
            {{ stop.actionLabel }} <span aria-hidden="true">&#8599;</span>
          </RouterLink>
        </section>
      </Transition>
    </li>
  </ol>
</template>

<style scoped>
.trail {
  --trail-line: var(--control);
  list-style: none;
  width: min(100%, 940px);
  margin-inline: auto;
  padding: 20px 0 0;
}
.trail-step {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, .94fr);
  gap: clamp(16px, 5vw, 70px);
  align-items: start;
  min-block-size: 108px;
}
.station {
  position: relative;
  align-self: stretch;
  min-width: 0;
}
.station-connector {
  position: absolute;
  inset-block: 38px -38px;
  inset-inline-start: 32%;
  width: 26%;
  border: 1px dashed var(--trail-line);
  border-block: 0;
  border-inline-end: 0;
  border-radius: 30% 0 0 60%;
  opacity: .65;
  pointer-events: none;
}
.trail-step:nth-child(even) .station-connector {
  border-inline-start: 0;
  border-inline-end: 1px dashed var(--trail-line);
  border-radius: 0 58% 34% 0;
}
.trail-step:last-child .station-connector { display: none; }
.station-button {
  position: relative;
  display: grid;
  grid-template-columns: 56px minmax(0, 1fr);
  align-items: center;
  gap: 12px;
  width: min(68%, 240px);
  margin-inline-start: calc(32% - 28px);
  padding: 10px 0;
  text-align: start;
  cursor: pointer;
}
.trail-step:nth-child(even) .station-button {
  grid-template-columns: minmax(0, 1fr) 56px;
  margin-inline-start: calc(58% + 28px - min(68%, 240px));
  text-align: end;
}
.trail-step:nth-child(even) .station-gem { grid-column: 2; grid-row: 1; }
.station-gem {
  display: grid;
  place-items: center;
  justify-self: center;
  width: 42px;
  height: 42px;
  background: var(--surface);
  border: 1px solid var(--control);
  border-radius: 9px;
  color: var(--action);
  transform: rotate(45deg);
  transition: scale 180ms ease-out, background-color 180ms ease-out;
}
.station-gem span { transform: rotate(-45deg); font-size: 1.25rem; line-height: 1; font-weight: 700; }
.station-label { min-width: 0; width: fit-content; padding: 2px 4px; background: var(--canvas); }
.station-label strong, .station-label small { display: block; }
.station-label strong { line-height: 1.35; }
.station-label small { color: var(--muted); margin-block-start: 4px; font-size: .8125rem; }
.trail-step:nth-child(even) .station-label { justify-self: end; }
.station-button:hover .station-gem, .station-button:focus-visible .station-gem { scale: 1.07; }
.station-button.current .station-gem { background: var(--action); color: var(--inverse); border-color: var(--gold); box-shadow: 0 0 0 3px var(--canvas), 0 0 0 4px var(--gold); }
.station-button.complete .station-gem { background: var(--selected); border-color: var(--focus); }
.station-button.unavailable:not(.current) .station-gem { color: var(--muted); }
.trail-detail {
  position: relative;
  display: grid;
  align-content: start;
  gap: 10px;
  min-inline-size: 0;
  padding-block: 6px 22px;
  padding-inline-start: 18px;
}
.trail-detail::before {
  content: '';
  position: absolute;
  inset-block-start: 19px;
  inset-inline-start: 0;
  inline-size: 7px;
  block-size: 7px;
  border: 1px solid var(--action);
  border-radius: 1px;
  transform: rotate(45deg);
}
.trail-detail h2 {
  font: 450 clamp(1.55rem, 3.5vw, 2.1rem)/1.16 var(--serif);
  letter-spacing: -.025em;
}
.trail-summary {
  max-inline-size: 40ch;
  color: var(--muted);
}
.trail-reason {
  display: grid;
  gap: 3px;
  max-inline-size: 38ch;
  margin-block-start: 3px;
  padding-block-start: 10px;
  border-block-start: 1px solid var(--rule);
  font-size: .875rem;
}
.trail-reason dt { font-weight: 680; }
.trail-reason dd { color: var(--muted); }
.trail-action {
  justify-self: start;
  display: inline-flex;
  align-items: center;
  gap: .65rem;
  min-block-size: 44px;
  color: var(--action);
  font-weight: 700;
  text-underline-offset: .28em;
}
.trail-action:hover, .trail-action:focus-visible { text-decoration: underline; }
.trail-action span { transition: transform 180ms ease-out; }
.trail-action:hover span, .trail-action:focus-visible span { transform: translate(2px, -2px); }
@media (max-width: 699px) {
  .trail { width: min(100%, 440px); }
  .trail-step { grid-template-columns: minmax(0, 1fr); gap: 0; min-block-size: 92px; }
  .trail-open .station-connector { inset-block-end: 0; }
  .trail-detail { margin-block: 4px 10px; margin-inline-start: 12px; padding-block-end: 8px; }
}
@media (prefers-reduced-motion: reduce) {
  .station-gem, .trail-action span { transition: none; }
  .trail-action:hover span, .trail-action:focus-visible span { transform: none; }
}
</style>
