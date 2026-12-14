<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { request, SessionError } from './session'
import SourceDetails from './SourceDetails.vue'

interface Citation { id: string; slug: string; version: string; title: string }
interface Answer {
  status: 'answered' | 'insufficient_evidence'
  claims: { text: string; indonesianTranslation?: string | null; citationIds: string[] }[]
  citations: Citation[]
  limitations: string[]
}
interface Source {
  title: string; version: string; attribution: string; type: string; locator: string
  provenance: string; rightsNote: string; accessLevel: string; excerpt: string | null; indonesianTranslation?: string | null
}

const router = useRouter()
const course = String(useRoute().params.course)
const path = '/courses/' + encodeURIComponent(course)
const title = ref('')
const ready = ref(false)
const courseError = ref('')
const question = ref('')
const submitted = ref('')
const answer = ref<Answer | null>(null)
const busy = ref(false)
const error = ref('')
const resultHeading = ref<HTMLElement>()
const panel = ref<HTMLDialogElement>()
const closeButton = ref<HTMLButtonElement>()
const source = ref<Source | null>(null)
const sourceStatus = ref<'loading' | 'ready' | 'unavailable' | 'failed'>('loading')
const selected = ref<Citation | null>(null)
const withdrawn = ref<string[]>([])
let sourceRequest = 0
let trigger: HTMLElement | undefined

const claims = computed(() => answer.value?.claims.filter(claim =>
  !claim.citationIds.some(id => withdrawn.value.includes(id))) ?? [])

async function loadCourse() {
  courseError.value = ''
  try {
    const data = await request<{ title: string }>(path)
    if (!data) throw new Error('Course missing')
    title.value = data.title
    ready.value = true
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) return router.replace({ name: 'login' })
    courseError.value = reason instanceof SessionError && reason.status === 404
      ? 'Kelas tidak tersedia.' : 'Kelas belum dapat dimuat.'
  }
}

async function ask() {
  const text = question.value.trim()
  if (!text || text.length > 500 || busy.value) return
  panel.value?.close()
  busy.value = true
  answer.value = null
  error.value = ''
  withdrawn.value = []
  submitted.value = text
  try {
    answer.value = await request<Answer>(path + '/tutor/answers', { question: text })
    if (!answer.value) throw new Error('Answer missing')
    await nextTick()
    resultHeading.value?.focus()
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) return router.replace({ name: 'login' })
    error.value = reason instanceof SessionError && reason.status === 404
      ? 'Akses kelas tidak tersedia.' : 'Kutipan belum dapat dimuat. Coba lagi.'
  } finally {
    busy.value = false
  }
}

async function openCitation(citation: Citation, event?: MouseEvent) {
  if (event) trigger = event.currentTarget as HTMLElement
  selected.value = citation
  source.value = null
  sourceStatus.value = 'loading'
  const id = ++sourceRequest
  if (!panel.value?.open) {
    if (matchMedia('(max-width: 849px)').matches) panel.value?.showModal()
    else panel.value?.show()
    closeButton.value?.focus()
  }
  try {
    const record = await request<Source>(path + '/references/' + encodeURIComponent(citation.slug) + '/' + encodeURIComponent(citation.version))
    if (id !== sourceRequest || !panel.value?.open) return
    if (!record) throw new Error('Source missing')
    if (record.accessLevel !== 'excerpt' || record.excerpt === null) {
      markUnavailable(citation)
      return
    }
    source.value = record
    sourceStatus.value = 'ready'
  } catch (reason) {
    if (id !== sourceRequest || !panel.value?.open) return
    if (reason instanceof SessionError && reason.status === 401) return router.replace({ name: 'login' })
    if (reason instanceof SessionError && [403, 404].includes(reason.status)) markUnavailable(citation)
    else sourceStatus.value = 'failed'
  }
}

function markUnavailable(citation: Citation) {
  withdrawn.value.push(citation.id)
  sourceStatus.value = 'unavailable'
}

function onClose() {
  sourceRequest++
  if (trigger?.isConnected) trigger.focus()
  else resultHeading.value?.focus()
  trigger = undefined
}

onMounted(loadCourse)
</script>

<template>
  <section class="tutor">
    <RouterLink class="tutor-back" :to="{ name: 'onboarding', params: { course } }">
      <span aria-hidden="true">&larr;</span> Kembali ke {{ title || 'kelas' }}
    </RouterLink>
    <div class="tutor-spread">
      <div class="tutor-main">
        <h1>AI Tutor <span class="ceramic" aria-hidden="true"></span></h1>
        <p v-if="!ready && !courseError" role="status">Memuat kelas&hellip;</p>
        <div v-else-if="courseError" class="tutor-result">
          <p role="alert">{{ courseError }}</p>
          <button class="button secondary" @click="loadCourse">Coba lagi</button>
        </div>
        <template v-else>
          <form class="tutor-form" @submit.prevent="ask">
            <label for="tutor-question">Pertanyaan</label>
            <textarea id="tutor-question" v-model="question" rows="2" maxlength="500" required />
            <button class="button primary" :disabled="busy || !question.trim()">Cari kutipan</button>
            <p v-if="busy" role="status">Mencari kutipan&hellip;</p>
            <p v-if="error" class="error" role="alert">{{ error }}</p>
          </form>
          <section v-if="answer" class="tutor-result view-enter" aria-labelledby="tutor-result">
            <header>
              <h2 id="tutor-result" ref="resultHeading" tabindex="-1">{{ answer.status === 'answered' ? 'Kutipan terkait' : 'Bukti belum cukup' }}</h2>
              <span v-if="claims.length" class="description">Native · Berbasis sumber</span>
            </header>
            <p class="description">Untuk: {{ submitted }}</p>
            <blockquote v-for="claim in claims" :key="claim.citationIds.join('-')" dir="auto">
              <span v-if="claim.indonesianTranslation" lang="id">
                <span class="description">Terjemahan Indonesia (tidak resmi): </span>{{ claim.indonesianTranslation }}
              </span>
              <template v-else>{{ claim.text }}</template>
              <template v-for="(citation, index) in answer.citations" :key="citation.id">
                <button v-if="claim.citationIds.includes(citation.id)" type="button" class="citation"
                  :aria-label="'Buka sumber ' + (index + 1) + ': ' + citation.title"
                  aria-controls="tutor-source" @click="openCitation(citation, $event)">[{{ index + 1 }}]</button>
              </template>
            </blockquote>
            <p v-if="withdrawn.length" role="status">Kutipan dari sumber yang tidak tersedia telah disembunyikan.</p>
            <p v-for="note in answer.limitations" :key="note" class="description">{{ note }}</p>
          </section>
        </template>
      </div>

      <dialog id="tutor-source" ref="panel" class="source-panel" aria-labelledby="source-heading" @close="onClose"
        @keydown.esc.prevent="panel?.close()">
        <header>
          <h2 id="source-heading"><span class="ceramic" aria-hidden="true"></span> Detail sumber</h2>
          <button ref="closeButton" type="button" class="citation" @click="panel?.close()">Tutup</button>
        </header>
        <p v-if="sourceStatus === 'loading'" role="status">Memuat sumber&hellip;</p>
        <p v-else-if="sourceStatus === 'unavailable'" role="status">Sumber tidak tersedia.</p>
        <div v-else-if="sourceStatus === 'failed'">
          <p role="alert">Sumber belum dapat dimuat.</p>
          <button v-if="selected" class="button secondary" @click="openCitation(selected)">Coba lagi</button>
        </div>
        <SourceDetails v-else-if="source" :source="source" />
      </dialog>
    </div>
  </section>
</template>

<style scoped>
.tutor { width: min(100%, 1080px); margin-inline: auto; overflow-wrap: anywhere; }
.tutor-back { display: inline-flex; align-items: center; min-height: 44px; gap: .5rem; color: var(--action); font-weight: 700; margin-bottom: 1.25rem; }
.tutor-back:hover, .citation:hover { text-decoration: underline; text-underline-offset: .24em; }
.tutor h1 { color: var(--action); margin-bottom: 1.25rem; }
.ceramic { display: inline-block; width: .52rem; height: .52rem; margin-inline: .2em; border: 1px solid var(--action); transform: rotate(45deg); vertical-align: middle; }
.tutor-main { min-width: 0; max-width: 68ch; }
.tutor-form, .tutor-result { display: grid; gap: .85rem; }
.tutor-form .button, .tutor-result .button { justify-self: start; }
textarea { width: 100%; padding: .7rem; border: 1px solid var(--control); border-radius: 8px; background: var(--surface); resize: vertical; }
.tutor-result { border-top: 1px solid var(--rule); margin-top: 1.75rem; padding-top: 1rem; }
.tutor-result header, .source-panel header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .4rem 1rem; }
blockquote { font: 1.13rem/1.75 var(--serif); }
.citation { cursor: pointer; min-width: 44px; min-height: 44px; padding-inline: .35rem; color: var(--action); font-weight: 700; }
.source-panel { color: var(--ink); background: var(--surface); padding: 1.1rem; }
.source-panel[open] { display: grid; gap: .9rem; }
.source-panel::backdrop { background: rgb(12 32 28 / .5); }
.source-panel header { border-bottom: 1px solid var(--rule); }
@media (min-width: 850px) {
  .tutor-spread { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 310px); gap: clamp(28px, 5vw, 64px); }
  .source-panel { position: static; width: 100%; min-width: 0; align-self: start; max-width: none; padding: 0 0 0 1.25rem; background: var(--canvas); border-inline-start: 1px solid var(--rule); }
}
@media (max-width: 849px) {
  .source-panel { position: fixed; inset: auto 0 0; width: 100%; max-width: none; max-height: 82dvh; margin: 0; overflow: auto; border-radius: 14px 14px 0 0; }
}
</style>
