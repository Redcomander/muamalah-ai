<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { request, SessionError } from './session'

interface Quiz {
  revision: string
  unlocked: boolean
  questions: Record<string, { prompt: string; choices: Record<string, string> }>
  completedResult?: Result | null
}
interface Result {
  score: number
  total: number
  feedback: Record<string, { correct: boolean; explanation: string }>
  masteryEvidence?: Record<string, { competencyLabel: string; band: keyof typeof bandLabels }>
}
interface Submission {
  submissionId: string
  revision: string
  answers: Record<string, string>
}

const route = useRoute()
const router = useRouter()
const competency = route.name === 'lesson-competency'
const activity = competency ? 'Cek Kompetensi' : 'Latihan'
const bandLabels = { foundation: 'Dasar', developing: 'Berkembang', proficient: 'Cakap', mastered: 'Dikuasai' }
const params = { course: String(route.params.course), lesson: String(route.params.lesson) }
const lessonLink = { name: 'lesson', params }
const focus = !competency && typeof route.query.focus === 'string' ? route.query.focus : ''
const path = '/courses/' + encodeURIComponent(params.course) + '/lessons/' + encodeURIComponent(params.lesson)
  + (competency ? '/competency-check' : '/quiz') + (focus ? '?focus=' + encodeURIComponent(focus) : '')
const quiz = ref<Quiz | null>(null)
const status = ref<'loading' | 'locked' | 'unavailable' | 'failed' | 'ready'>('loading')
const step = ref(0)
const answers = ref<Record<string, string>>({})
const result = ref<Result | null>(null)
const pending = ref<Submission | null>(null)
const saving = ref(false)
const error = ref('')
const conflict = ref(false)
const heading = ref<HTMLElement>()
const questions = computed(() => Object.entries(quiz.value?.questions ?? {}))
const current = computed(() => questions.value[step.value])
const isLast = computed(() => step.value === questions.value.length - 1)

async function focusHeading() {
  await nextTick()
  heading.value?.focus()
}

function resetAttempt() {
  step.value = 0
  answers.value = {}
  pending.value = null
  result.value = null
  error.value = ''
  conflict.value = false
}

async function load() {
  resetAttempt()
  status.value = 'loading'
  try {
    const data = await request<Quiz>(path)
    if (!data || (data.unlocked && !data.completedResult && !Object.keys(data.questions).length)) throw new Error('Quiz missing.')
    quiz.value = data
    result.value = data.completedResult ?? null
    status.value = data.unlocked ? 'ready' : 'locked'
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) {
      await router.replace({ name: 'login' })
      return
    }
    status.value = reason instanceof SessionError && reason.status === 404 ? 'unavailable' : 'failed'
  }
  await focusHeading()
}

async function recoverCompleted() {
  try {
    const data = await request<Quiz>(path)
    if (data?.completedResult) {
      error.value = ''
      result.value = data.completedResult
      await focusHeading()
      return true
    }
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) {
      await router.replace({ name: 'login' })
      return true
    }
  }
  return false
}

function goTo(index: number) {
  step.value = index
  void focusHeading()
}

async function advance() {
  if (!quiz.value || !current.value || !answers.value[current.value[0]] || saving.value || conflict.value) return
  if (!isLast.value) {
    goTo(step.value + 1)
    return
  }

  saving.value = true
  error.value = ''
  try {
    // Freeze the payload so an uncertain response can be retried without creating a second attempt.
    pending.value ??= {
      submissionId: crypto.randomUUID(),
      revision: quiz.value.revision,
      answers: { ...answers.value },
    }
    const saved = await request<Result>(path, pending.value)
    if (!saved) throw new Error('Result not confirmed.')
    result.value = saved
    await focusHeading()
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) {
      await router.replace({ name: 'login' })
    } else if (reason instanceof SessionError && reason.status === 404) {
      status.value = 'unavailable'
      await focusHeading()
    } else if (reason instanceof SessionError && [409, 422].includes(reason.status)) {
      if (competency && reason.status === 409 && await recoverCompleted()) return
      conflict.value = true
      error.value = competency
        ? 'Soal atau status pengiriman berubah. Muat ulang untuk memeriksa hasil atau membuka soal terbaru.'
        : 'Soal atau jawaban tidak lagi cocok. Muat ulang untuk memulai latihan baru.'
    } else {
      error.value = 'Hasil belum diterima. Coba kirim ulang jawaban yang sama.'
    }
  } finally {
    saving.value = false
  }
}

async function retry() {
  resetAttempt()
  await focusHeading()
}

onMounted(load)
</script>

<template>
  <section class="quiz-room">
    <RouterLink class="quiz-back" :to="lessonLink"><span aria-hidden="true">&larr;</span> Kembali ke pelajaran</RouterLink>
    <header class="quiz-mast">
      <p class="eyebrow">{{ competency ? 'Peta pemahaman' : 'Latihan mandiri' }}</p>
      <h1>{{ competency ? 'Cek Kompetensi' : 'Ruang Uji' }}</h1>
    </header>

    <p v-if="status === 'loading'" role="status">Memuat soal&hellip;</p>
    <div v-else-if="status !== 'ready'" class="quiz-state">
      <h2 ref="heading" tabindex="-1">{{ status === 'locked' ? 'Selesaikan bacaan dulu' : activity + (status === 'unavailable' ? ' tidak tersedia' : ' belum dapat dimuat') }}</h2>
      <p v-if="status === 'locked'">Tandai bacaan selesai di halaman pelajaran untuk membuka soal.</p>
      <button v-if="status === 'failed'" class="button secondary" @click="load">Coba lagi</button>
    </div>

    <div v-else class="quiz-layout">
      <div v-if="result" class="quiz-debrief quiz-reveal">
        <p class="eyebrow">{{ competency ? 'Hasil Cek Kompetensi' : 'Hasil latihan' }}</p>
        <h2 ref="heading" class="quiz-title" tabindex="-1">{{ result.score }} dari {{ result.total }} benar</h2>
        <ol class="quiz-review">
          <li v-for="(feedback, id) in result.feedback" :key="id">
            <p class="feedback-status" :class="{ error: !feedback.correct }">
              {{ feedback.correct ? 'Benar' : 'Belum tepat' }}
            </p>
            <h3>{{ result.masteryEvidence?.[id]?.competencyLabel ?? quiz?.questions[id]?.prompt }}</h3>
            <p v-if="result.masteryEvidence?.[id]" class="description">
              Perkiraan awal: {{ bandLabels[result.masteryEvidence[id].band] }}
            </p>
            <p>{{ feedback.explanation }}</p>
          </li>
        </ol>
        <div class="quiz-actions">
          <RouterLink class="button secondary" :to="lessonLink">Ke pelajaran</RouterLink>
          <RouterLink v-if="competency || focus" class="button primary" :to="{ name: 'path', query: { course: route.params.course } }">
            Lihat Learning Path
          </RouterLink>
          <button v-if="!competency" class="button" :class="focus ? 'secondary' : 'primary'" @click="retry">Ulangi latihan</button>
        </div>
      </div>

      <div v-else-if="current" class="quiz-stage">
        <div class="quiz-progress">
          <p>Soal {{ step + 1 }} dari {{ questions.length }}</p>
          <ol aria-hidden="true">
            <li v-for="([id], index) in questions" :key="id"
              :class="{ visited: answers[id], active: index === step }"></li>
          </ol>
        </div>
        <form :key="current[0]" class="quiz-reveal" @submit.prevent="advance">
          <h2 id="quiz-question" ref="heading" class="quiz-title" tabindex="-1">{{ current[1].prompt }}</h2>
          <fieldset class="quiz-choices" aria-labelledby="quiz-question" :disabled="!!pending">
            <label v-for="(choice, key) in current[1].choices" :key="key" class="quiz-choice">
              <span class="quiz-letter" aria-hidden="true">{{ key }}</span>
              <span>{{ choice }}</span>
              <input v-model="answers[current[0]]" type="radio" name="answer" :value="key">
            </label>
          </fieldset>
          <p v-if="error" class="error" role="alert">{{ error }}</p>
          <p v-if="competency && isLast" class="description">Satu pengiriman untuk versi ini. Hasilnya bukan nilai kelas.</p>
          <div class="quiz-actions">
            <button v-if="step > 0 && !pending" type="button" class="button secondary" @click="goTo(step - 1)">Sebelumnya</button>
            <button v-if="conflict" type="button" class="button primary" @click="load">Muat ulang soal</button>
            <button v-else type="submit" class="button primary" :disabled="!answers[current[0]] || saving">
              {{ saving ? 'Mengirim…' : pending ? 'Kirim ulang' : isLast ? (competency ? 'Kirim jawaban' : 'Periksa jawaban') : 'Lanjut' }}
              <span v-if="!saving && !isLast" aria-hidden="true">&rarr;</span>
            </button>
          </div>
        </form>
      </div>

      <aside class="quiz-note">
        <span class="note-marker" aria-hidden="true"></span>
        <h2>Catatan belajar</h2>
        <p v-if="competency">{{ result ? 'Perkiraan awal berdasarkan jawaban ini, bukan nilai kelas.' : 'Jawaban membantu memetakan pemahaman. Tidak ada batas waktu.' }}</p>
        <p v-else>{{ result ? 'Skor ini untuk latihan, bukan nilai kelas atau ukuran penguasaan.' : 'Tidak ada batas waktu. Pembahasan muncul setelah semua jawaban dikirim.' }}</p>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.quiz-room { width: min(100%, 1000px); margin-inline: auto; }
.quiz-back { display: inline-flex; align-items: center; gap: .6rem; min-height: 44px; color: var(--action); font-weight: 700; }
.quiz-back:hover { text-decoration: underline; text-underline-offset: .3em; }
.quiz-mast { display: grid; gap: 4px; padding-block: 16px 22px; margin-block-end: 24px; border-bottom: 1px solid var(--rule); }
.quiz-layout, .quiz-state { display: grid; gap: 32px; }
.quiz-state { gap: 12px; justify-items: start; }
.quiz-stage, .quiz-debrief { min-width: 0; }
.quiz-progress { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 20px; margin-block-end: 22px; font-size: .875rem; color: var(--muted); font-weight: 700; }
.quiz-progress ol { display: flex; flex-wrap: wrap; gap: 11px; padding-inline: 4px; }
.quiz-progress li, .note-marker { inline-size: 10px; block-size: 10px; border: 1px solid var(--control); border-radius: 2px; transform: rotate(45deg); }
.quiz-progress .visited { background: var(--action); border-color: var(--action); }
.quiz-progress .active { outline: 1px solid var(--action); outline-offset: 3px; }
.quiz-title { font: 460 clamp(1.5rem, 4vw, 2.5rem)/1.25 var(--serif); overflow-wrap: anywhere; }
.quiz-debrief .quiz-title { font-size: clamp(2rem, 5vw, 3rem); margin-block: 6px 22px; }
.quiz-choices, .quiz-review { min-width: 0; padding: 0; margin-block: 24px 16px; border-top: 1px solid var(--rule); }
.quiz-choice { grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 12px; padding: 10px; min-height: 58px; border-bottom: 1px solid var(--rule); cursor: pointer; overflow-wrap: anywhere; transition: background-color 180ms ease-out; }
.quiz-choice:hover { background: var(--surface); }
.quiz-choice:has(:checked) { background: var(--selected); }
.quiz-choice:has(:focus-visible) { outline: 2px solid var(--focus); outline-offset: -2px; }
.quiz-choice input { width: 18px; height: 18px; }
.quiz-choices:disabled .quiz-choice { cursor: default; }
.quiz-letter { display: grid; place-items: center; min-width: 30px; height: 30px; border: 1px solid var(--control); border-radius: 6px; color: var(--action); font-weight: 700; }
.quiz-choice:has(:checked) .quiz-letter { background: var(--action); color: var(--inverse); border-color: var(--action); }
.quiz-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 10px; margin-block-start: 22px; }
.quiz-review li { display: grid; gap: 4px; padding-block: 14px; border-bottom: 1px solid var(--rule); overflow-wrap: anywhere; }
.feedback-status { font-size: .875rem; font-weight: 750; color: var(--action); }
.feedback-status.error { color: var(--danger); }
.quiz-note { display: grid; align-content: start; gap: 8px; padding-block-start: 20px; border-top: 1px solid var(--rule); }
.note-marker { display: block; border-color: var(--action); background: var(--selected); margin: 4px; }
.quiz-note h2 { font: 500 1.15rem/1.4 var(--serif); }
.quiz-note p { color: var(--muted); font-size: .875rem; }
.quiz-reveal { animation: quiz-in 180ms ease-out both; }
@keyframes quiz-in { from { opacity: 0; transform: translateY(5px); } }
@media (min-width: 850px) {
  .quiz-layout { grid-template-columns: minmax(0, 1fr) minmax(0, 210px); gap: clamp(32px, 7vw, 88px); }
  .quiz-note { align-self: start; padding: 0 0 0 16px; border-top: 0; border-inline-start: 1px solid var(--rule); }
}
</style>
