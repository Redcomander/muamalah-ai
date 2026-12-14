<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { request, requestEnvelope, SessionError } from './session'
import SourceDetails from './SourceDetails.vue'

interface Reference {
  slug: string; version: string; title: string; attribution: string; type: string
  locator: string; provenance: string; rightsNote: string; accessLevel: string
}
type Source = Reference & { excerpt: string | null; indonesianTranslation?: string | null }

const router = useRouter()
const course = String(useRoute().params.course)
const path = '/courses/' + encodeURIComponent(course) + '/references'
const query = ref('')
const type = ref('')
const access = ref('')
const types = ref<string[]>([])
const rows = ref<Reference[]>([])
const cursor = ref<string | null>(null)
const loading = ref(false)
const error = ref('')
const failedPage = ref(false)
const searched = ref(false)
const dialog = ref<HTMLDialogElement>()
const source = ref<Source | null>(null)
const sourceStatus = ref<'loading' | 'ready' | 'failed' | 'unavailable'>('loading')
const selected = ref<Reference>()
let applied = new URLSearchParams()
let listRequest = 0
let sourceRequest = 0
let trigger: HTMLElement | undefined

function typeLabel(value: string) {
  return value === 'original_practice_note' ? 'Catatan latihan internal' : value
}

async function load(more = false) {
  if (more && (!cursor.value || loading.value)) return
  const token = ++listRequest
  const params = new URLSearchParams(applied)
  if (more && cursor.value) params.set('cursor', cursor.value)
  loading.value = true
  error.value = ''
  try {
    const result = await requestEnvelope<Reference[]>(path + '?' + params)
    if (token !== listRequest) return
    if (!result) throw new Error('List missing')
    rows.value = more ? [...rows.value, ...result.data] : result.data
    types.value = [...new Set([...types.value, ...result.data.map(row => row.type)])].sort()
    cursor.value = result.meta?.nextCursor ?? null
    searched.value = true
  } catch (reason) {
    if (token !== listRequest) return
    if (reason instanceof SessionError && reason.status === 401) return router.replace({ name: 'login' })
    error.value = reason instanceof SessionError && reason.status === 404
      ? 'Referensi kelas tidak tersedia.' : 'Referensi belum dapat dimuat.'
    failedPage.value = more
  } finally {
    if (token === listRequest) loading.value = false
  }
}

function search() {
  applied = new URLSearchParams()
  if (query.value.trim()) applied.set('q', query.value.trim())
  if (type.value.trim()) applied.set('type', type.value.trim())
  if (access.value) applied.set('accessLevel', access.value)
  rows.value = []
  cursor.value = null
  searched.value = false
  void load()
}

async function inspect(row: Reference, event?: MouseEvent) {
  if (event) trigger = event.currentTarget as HTMLElement
  const token = ++sourceRequest
  selected.value = row
  source.value = null
  sourceStatus.value = 'loading'
  if (!dialog.value?.open) dialog.value?.showModal()
  try {
    const detail = await request<Source>(path + '/' + encodeURIComponent(row.slug) + '/' + encodeURIComponent(row.version))
    if (token !== sourceRequest || !dialog.value?.open) return
    if (!detail) throw new Error('Source missing')
    source.value = detail
    sourceStatus.value = 'ready'
  } catch (reason) {
    if (token !== sourceRequest || !dialog.value?.open) return
    if (reason instanceof SessionError && reason.status === 401) return router.replace({ name: 'login' })
    sourceStatus.value = reason instanceof SessionError && [403, 404].includes(reason.status) ? 'unavailable' : 'failed'
  }
}

function closeSource() {
  sourceRequest++
  source.value = null
  trigger?.focus()
}

onMounted(() => void load())
</script>

<template>
  <section class="research">
    <RouterLink class="research-back" :to="{ name: 'onboarding', params: { course } }">&larr; Kembali ke kelas</RouterLink>
    <h1>Research Explorer</h1>
    <form class="research-filters" @submit.prevent="search">
      <label>Judul atau atribusi <input v-model="query" type="search" maxlength="120"></label>
      <label>Jenis sumber <input v-model="type" list="research-types" maxlength="50" placeholder="Semua jenis"></label>
      <datalist id="research-types">
        <option v-for="item in types" :key="item" :value="item">{{ typeLabel(item) }}</option>
      </datalist>
      <label>Akses
        <select v-model="access">
          <option value="">Semua akses</option>
          <option value="excerpt">Kutipan tersedia</option>
          <option value="metadata_only">Metadata saja</option>
        </select>
      </label>
      <button class="button primary">Cari sumber</button>
    </form>
    <section class="research-results" aria-label="Hasil pencarian">
      <p v-if="loading" role="status">Memuat referensi&hellip;</p>
      <p v-else-if="searched && !rows.length && !error" role="status">Tidak ada sumber yang cocok.</p>
      <ul v-if="rows.length" class="research-list">
        <li v-for="row in rows" :key="JSON.stringify([row.slug, row.version])">
          <button type="button" class="research-row" aria-haspopup="dialog" @click="inspect(row, $event)">
            <span><strong dir="auto">{{ row.title }}</strong><span class="description" dir="auto">{{ row.attribution }} · {{ row.version }}</span></span>
            <span><span>{{ typeLabel(row.type) }}</span><span class="description">{{ row.accessLevel === 'excerpt' ? 'Kutipan tersedia' : 'Metadata saja' }}</span></span>
            <span aria-hidden="true">&nearr;</span>
          </button>
        </li>
      </ul>
      <p v-if="error" class="error" role="alert">{{ error }}</p>
      <button v-if="error" class="button secondary" @click="load(failedPage)">Coba lagi</button>
      <button v-else-if="cursor" class="button secondary" :disabled="loading" @click="load(true)">Muat lagi</button>
    </section>

    <dialog ref="dialog" class="research-detail" aria-labelledby="research-source-heading"
      @close="closeSource" @keydown.esc.prevent="dialog?.close()">
      <header>
        <h2 id="research-source-heading">Detail sumber</h2>
        <button type="button" class="button secondary" autofocus @click="dialog?.close()">Tutup</button>
      </header>
      <p v-if="sourceStatus === 'loading'" role="status">Memuat sumber&hellip;</p>
      <p v-else-if="sourceStatus === 'unavailable'" role="status">Sumber tidak tersedia.</p>
      <div v-else-if="sourceStatus === 'failed'">
        <p role="alert">Sumber belum dapat dimuat.</p>
        <button v-if="selected" class="button secondary" @click="inspect(selected)">Coba lagi</button>
      </div>
      <SourceDetails v-else-if="source" :source="source" />
    </dialog>
  </section>
</template>

<style scoped>
.research { width: min(100%, 1000px); margin-inline: auto; overflow-wrap: anywhere; }
.research-back { display: inline-flex; align-items: center; min-height: 44px; font-weight: 700; color: var(--action); margin-bottom: 1rem; }
.research-back:hover, .research-row:hover strong { text-decoration: underline; text-underline-offset: .2em; }
h1 { color: var(--action); }
.research-filters { display: grid; grid-template-columns: minmax(0, 2fr) repeat(2, minmax(0, 1fr)) auto; gap: 12px; align-items: end; margin-block: 1.25rem 2rem; }
.research-filters label { min-width: 0; }
.research-filters select { width: 100%; min-height: 48px; padding: 8px; border: 1px solid var(--control); border-radius: 8px; background: var(--surface); }
.research-results { display: grid; gap: 1rem; justify-items: start; }
.research-list { width: 100%; border-top: 1px solid var(--rule); }
.research-row { width: 100%; min-height: 64px; display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) auto; align-items: center; gap: 1rem; text-align: start; padding: .85rem .25rem; border-bottom: 1px solid var(--rule); cursor: pointer; }
.research-row > span { display: grid; }
.research-row strong { color: var(--action); font: 650 1.15rem/1.4 var(--serif); }
.research-detail { position: fixed; inset: 0; margin: auto; width: min(calc(100% - 32px), 540px); max-height: 88dvh; padding: 1.25rem; border-radius: 12px; background: var(--surface); color: var(--ink); overflow: auto; }
.research-detail[open] { display: grid; gap: .8rem; }
.research-detail::backdrop { background: rgb(12 32 28 / .5); }
.research-detail header { display: flex; align-items: center; justify-content: space-between; gap: .5rem; border-bottom: 1px solid var(--rule); padding-bottom: .5rem; }
@media (max-width: 700px) {
  .research-filters { grid-template-columns: minmax(0, 1fr); }
  .research-row { grid-template-columns: minmax(0, 1fr) auto; gap: .45rem; }
  .research-row > span:nth-child(2) { grid-column: 1; grid-row: 2; }
  .research-row > span:last-child { grid-column: 2; grid-row: 1; }
  .research-detail { inset: auto 0 0; width: 100%; max-width: none; border-radius: 12px 12px 0 0; }
}
</style>
