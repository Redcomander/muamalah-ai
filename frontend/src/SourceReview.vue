<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { request, requestEnvelope, SessionError } from './session'

type Status = 'staged' | 'published' | 'withdrawn'
interface Entry {
  slug: string
  version: string
  title: string
  referenceTier: string | null
  sourceCategory: string | null
  authorityScope: string | null
  jurisdiction: string | null
}
interface Detail extends Entry {
  attribution: string
  provenance: string
  rightsNote: string
  accessLevel: string
  locator: string | null
  publishedAt: string | null
  withdrawnAt: string | null
  excerpt: string | null
  indonesianTranslation: string | null
}

const statuses = { staged: 'Menunggu', published: 'Terbit', withdrawn: 'Ditarik' }
const tiers: Record<string, string> = { primary_normative: 'Sumber Hukum', secondary_study: 'Bahan Kajian' }
const categories: Record<string, string> = {
  religious_evidence: 'Dalil syar’i', jurisprudence: 'Fiqh dan metodologi',
  institutional_guidance: 'Panduan institusi', legal_regulatory: 'Hukum dan regulasi',
  academic_research: 'Penelitian akademik', educational_material: 'Materi pembelajaran',
}
const route = useRoute()
const router = useRouter()
const course = computed(() => String(route.params.course))
const base = computed(() => '/courses/' + encodeURIComponent(course.value))
const status = ref<Status>('staged')
const entries = ref<Entry[]>([])
const selected = ref<Entry | null>(null)
const detail = ref<Detail | null>(null)
const cursor = ref<string | null>(null)
const queueLoading = ref(false)
const detailLoading = ref(false)
const queueError = ref('')
const detailError = ref('')
const notice = ref('')
const reason = ref('')
const confirming = ref(false)
const saving = ref(false)
const detailTitle = ref<HTMLElement>()
const confirmationTitle = ref<HTMLElement>()
const decision = computed(() => detail.value?.withdrawnAt ? null : detail.value?.publishedAt ? 'withdraw' : 'publish')
const reviewLabel = computed(() => decision.value === 'withdraw' ? 'Tarik sumber' : 'Terbitkan versi')
let queueRequest = 0
let detailRequest = 0

function versionPath(entry: Entry) {
  return '/' + encodeURIComponent(entry.slug) + '/' + encodeURIComponent(entry.version)
}

async function message(error: unknown, fallback: string) {
  if (error instanceof SessionError) {
    if (error.status === 401) await router.replace({ name: 'login' })
    if (error.status === 404) return 'Telaah sumber ini tidak tersedia untuk akunmu.'
  }
  return fallback
}

async function loadQueue(append = false) {
  const id = ++queueRequest
  const params = new URLSearchParams({ status: status.value })
  if (append && cursor.value) params.set('cursor', cursor.value)
  queueLoading.value = true
  queueError.value = ''
  if (!append) {
    ++detailRequest
    entries.value = []
    selected.value = null
    detail.value = null
    detailError.value = ''
    detailLoading.value = false
    cursor.value = null
    confirming.value = false
  }
  try {
    const result = await requestEnvelope<Entry[]>(base.value + '/reference-review?' + params)
    if (id !== queueRequest) return
    entries.value = [...entries.value, ...(result?.data ?? [])]
    cursor.value = result?.meta?.nextCursor ?? null
  } catch (error) {
    if (id === queueRequest) queueError.value = await message(error, 'Antrean belum dapat dimuat.')
  } finally {
    if (id === queueRequest) queueLoading.value = false
  }
}

async function inspect(entry: Entry) {
  const id = ++detailRequest
  selected.value = entry
  detail.value = null
  detailError.value = ''
  reason.value = ''
  confirming.value = false
  detailLoading.value = true
  try {
    const record = await request<Detail>(base.value + '/reference-review' + versionPath(entry))
    if (id !== detailRequest) return
    detail.value = record
    detailLoading.value = false
    await nextTick()
    detailTitle.value?.focus()
  } catch (error) {
    if (id === detailRequest) detailError.value = await message(error, 'Detail belum dapat dimuat.')
  } finally {
    if (id === detailRequest) detailLoading.value = false
  }
}

async function confirmDecision() {
  confirming.value = true
  await nextTick()
  confirmationTitle.value?.focus()
}

async function save() {
  const record = detail.value
  const action = decision.value
  const coursePath = base.value
  if (!record || !action || !confirming.value || saving.value || !reason.value.trim()) return
  saving.value = true
  try {
    await request(coursePath + '/references' + versionPath(record) + '/review', {
      decision: action, reason: reason.value.trim(),
    })
    if (coursePath !== base.value) return
    notice.value = action === 'publish' ? 'Versi diterbitkan.' : 'Versi ditarik dari katalog dan Tutor.'
    status.value = action === 'publish' ? 'published' : 'withdrawn'
    await loadQueue()
    const updated = entries.value.find(entry => versionPath(entry) === versionPath(record))
    if (updated) await inspect(updated)
  } catch (error) {
    if (coursePath !== base.value) return
    if (error instanceof SessionError && error.status === 409) {
      notice.value = 'Status versi sudah berubah. Periksa antrean terbaru sebelum memilih tindakan.'
      await loadQueue()
    } else {
      notice.value = await message(error, 'Keputusan belum dapat dikonfirmasi. Muat ulang antrean untuk memeriksa status versi.')
      await loadQueue()
    }
  } finally {
    saving.value = false
  }
}

watch(course, () => {
  status.value = 'staged'
  notice.value = ''
  void loadQueue()
}, { immediate: true })
</script>

<template>
  <section class="review-desk">
    <RouterLink class="library-back" :to="{ name: 'onboarding', params: { course } }">← Kembali ke kelas</RouterLink>
    <h1>Meja Telaah Sumber</h1>
    <p v-if="notice" class="review-notice" role="status">{{ notice }}</p>
    <div class="review-grid">
      <aside class="review-queue" aria-label="Antrean telaah">
        <div class="review-tabs" role="group" aria-label="Status versi">
          <button v-for="(label, key) in statuses" :key="key" type="button" :aria-pressed="status === key"
            :disabled="saving" @click="status = key; notice = ''; loadQueue()">{{ label }}</button>
        </div>
        <ul v-if="entries.length">
          <li v-for="entry in entries" :key="versionPath(entry)">
            <button type="button" :disabled="saving"
              :aria-pressed="selected !== null && versionPath(selected) === versionPath(entry)" @click="inspect(entry)">
              <strong>{{ entry.title }}</strong>
              <small>{{ entry.version }} · {{ tiers[entry.referenceTier ?? ''] ?? 'Belum diklasifikasi' }}</small>
            </button>
          </li>
        </ul>
        <p v-if="queueLoading" role="status">Memuat antrean…</p>
        <template v-else-if="queueError">
          <p role="alert">{{ queueError }}</p>
          <button class="button secondary" @click="loadQueue()">Muat ulang</button>
        </template>
        <p v-else-if="!entries.length">Tidak ada versi di antrean ini.</p>
        <button v-else-if="cursor" class="button secondary" :disabled="saving" @click="loadQueue(true)">Muat versi lain</button>
      </aside>

      <section class="review-document" aria-label="Detail sumber">
        <p v-if="detailLoading" role="status">Memuat dokumen…</p>
        <template v-else-if="detailError">
          <p role="alert">{{ detailError }}</p>
          <button v-if="selected" class="button secondary" @click="inspect(selected)">Coba lagi</button>
        </template>
        <template v-else-if="detail">
          <p class="review-meta">{{ detail.version }} · {{ tiers[detail.referenceTier ?? ''] ?? 'Belum diklasifikasi' }}</p>
          <h2 ref="detailTitle" tabindex="-1">{{ detail.title }}</h2>
          <dl>
            <div><dt>Atribusi</dt><dd>{{ detail.attribution }}</dd></div>
            <div><dt>Asal sumber</dt><dd>{{ detail.provenance }}</dd></div>
            <div><dt>Hak akses</dt><dd>{{ detail.accessLevel === 'excerpt' ? 'Kutipan' : 'Metadata saja' }} · {{ detail.rightsNote }}</dd></div>
            <div v-if="detail.sourceCategory"><dt>Kategori</dt><dd>{{ categories[detail.sourceCategory] ?? detail.sourceCategory }}</dd></div>
            <div v-if="detail.authorityScope"><dt>Cakupan otoritas</dt><dd>{{ detail.authorityScope }}</dd></div>
            <div v-if="detail.jurisdiction"><dt>Yurisdiksi</dt><dd>{{ detail.jurisdiction }}</dd></div>
            <div v-if="detail.locator"><dt>Lokasi kutipan</dt><dd>{{ detail.locator }}</dd></div>
          </dl>
          <p v-if="detail.withdrawnAt" class="review-notice">Sumber ditarik. Hanya metadata yang tersedia.</p>
          <template v-else-if="detail.excerpt">
            <h3>Kutipan asli</h3>
            <blockquote dir="auto">{{ detail.excerpt }}</blockquote>
            <template v-if="detail.indonesianTranslation">
              <h3>Terjemahan Indonesia</h3>
              <blockquote lang="id">{{ detail.indonesianTranslation }}</blockquote>
            </template>
          </template>
        </template>
        <p v-else-if="entries.length">Pilih versi dari antrean untuk melihat sumbernya.</p>
      </section>

      <aside v-if="detail && !detailLoading && decision" class="review-decision" aria-labelledby="review-decision-title">
        <h2 id="review-decision-title">Keputusan telaah</h2>
        <form @submit.prevent="confirming ? save() : confirmDecision()">
          <label for="review-reason">Alasan keputusan</label>
          <textarea id="review-reason" v-model="reason" rows="4" required maxlength="255" :readonly="confirming"></textarea>
          <template v-if="confirming">
            <p ref="confirmationTitle" tabindex="-1">{{ reviewLabel }} {{ detail.version }}?</p>
            <p>{{ decision === 'withdraw' ? 'Versi ini tidak dapat diterbitkan ulang.' : 'Versi ini akan tersedia sesuai hak aksesnya.' }}</p>
            <button type="submit" class="button primary" :disabled="saving">{{ saving ? 'Menyimpan…' : reviewLabel }}</button>
            <button type="button" class="button secondary" :disabled="saving" @click="confirming = false">Batal</button>
          </template>
          <button v-else type="submit" class="button primary" :disabled="!reason.trim()">
            {{ decision === 'withdraw' ? 'Tinjau penarikan' : 'Tinjau penerbitan' }}
          </button>
        </form>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.review-desk h1 { font: 400 clamp(2rem, 4vw, 3rem)/1.15 var(--serif); margin-block: 1rem 2rem; }
.review-grid { display: grid; grid-template-columns: minmax(0, 16rem) minmax(0, 1fr) minmax(0, 15rem); border-block-start: 1px solid var(--rule); }
.review-grid > * { min-width: 0; padding: 1.25rem; overflow-wrap: anywhere; }
.review-document, .review-decision { border-inline-start: 1px solid var(--rule); }
.review-document h2 { font: 400 clamp(1.6rem, 3vw, 2.4rem)/1.2 var(--serif); margin-block: .4rem 1.25rem; }
.review-meta, small, dt { color: var(--muted); font-size: .875rem; }
.review-queue ul { list-style: none; padding: 0; margin-block: 1rem; }
.review-queue li { border-block-end: 1px solid var(--rule); }
.review-queue li button { display: grid; width: 100%; text-align: start; gap: .3rem; }
.review-tabs { display: flex; flex-wrap: wrap; gap: .25rem; }
.review-queue button { min-height: 44px; padding: .45rem; cursor: pointer; }
.review-queue button[aria-pressed="true"] { background: var(--selected); color: var(--action); }
.review-document dl > div { display: grid; grid-template-columns: minmax(6rem, .35fr) minmax(0, 1fr); gap: .75rem; border-block-start: 1px solid var(--rule); padding-block: .6rem; }
.review-document h3 { margin-block: 1.5rem .5rem; font-weight: 700; }
.review-document blockquote { max-width: 64ch; padding-inline-start: 1rem; border-inline-start: 1px solid var(--control); font: 400 1.125rem/1.65 var(--serif); white-space: pre-wrap; }
.review-decision h2 { font-weight: 700; margin-block-end: 1rem; }
.review-decision form { display: grid; gap: .75rem; }
.review-decision textarea { width: 100%; background: var(--surface); color: var(--ink); border: 1px solid var(--control); border-radius: .5rem; padding: .65rem; }
.review-notice { padding: .75rem; background: var(--selected); margin-block: 1rem; }
@media (max-width: 900px) {
  .review-grid { grid-template-columns: minmax(0, 13rem) minmax(0, 1fr); }
  .review-decision { grid-column: 2; }
}
@media (max-width: 640px) {
  .review-grid { display: block; }
  .review-grid > * { padding-inline: 0; border-inline: 0; border-block-end: 1px solid var(--rule); }
}
</style>
