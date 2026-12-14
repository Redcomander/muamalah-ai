<script setup lang="ts">
import { nextTick, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import LearningTrail from './LearningTrail.vue'
import CourseNextStep from './CourseNextStep.vue'
import { request, SessionError, session } from './session'

const props = defineProps<{ screen: 'landing' | 'register' | 'login' | 'diagnostic' | 'path' | 'example' }>()
const route = useRoute()
const router = useRouter()
const name = ref('')
const email = ref('')
const password = ref('')
const pending = ref(false)
const error = ref('')
const errorBox = ref<HTMLElement>()
const feedbackHeading = ref<HTMLElement>()
const questionHeading = ref<HTMLElement>()

async function submit() {
  if (pending.value) return
  pending.value = true
  error.value = ''
  try {
    if (props.screen === 'register') {
      await session.register({ name: name.value, email: email.value, password: password.value })
      await router.push({ name: 'login', query: { registered: '1' } })
    } else {
      await session.login({ email: email.value, password: password.value })
      await router.push({ name: 'onboarding' })
    }
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 422) {
      error.value = props.screen === 'login' ? 'Email atau kata sandi belum cocok.'
        : reason.fields.email ? 'Periksa alamat email atau gunakan alamat yang belum terdaftar.'
        : reason.fields.password ? 'Gunakan kata sandi minimal 12 karakter dan maksimal 72 byte.'
        : 'Periksa nama lengkap dan isian formulir.'
    } else if (reason instanceof SessionError && reason.status === 429) {
      error.value = 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'
    } else {
      error.value = 'Layanan akun belum dapat dihubungi. Coba lagi.'
    }
    await nextTick()
    errorBox.value?.focus()
  } finally {
    pending.value = false
  }
}

interface Diagnostic {
  question: { key: string; prompt: string; choices: Record<string, string> }
  passed: boolean
  recommendation: 'dasar-akad' | null
}
interface Answer { correct: boolean; explanation: string }

const diagnosticEndpoint = '/learning/starter-diagnostic'
const diagnostic = ref<Diagnostic | null>(null)
const selected = ref<string | null>(null)
const result = ref<Answer | null>(null)
const loadingDiagnostic = ref(false)
const submittingAnswer = ref(false)
const learningError = ref('')
let submission: { submissionId: string; questionKey: string; option: string } | null = null
const revealed = ref(false)

async function loadDiagnostic() {
  loadingDiagnostic.value = true
  learningError.value = ''
  try {
    diagnostic.value = await request<Diagnostic>(diagnosticEndpoint)
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) {
      await router.replace({ name: 'login' })
    } else {
      learningError.value = 'Progres belum dapat dimuat. Coba lagi.'
    }
  } finally {
    loadingDiagnostic.value = false
  }
}

onMounted(() => {
  if (props.screen === 'diagnostic' || props.screen === 'path') void loadDiagnostic()
})

async function confirmAnswer() {
  if (!selected.value || !diagnostic.value || submittingAnswer.value) return
  const questionKey = diagnostic.value.question.key
  if (!submission || submission.option !== selected.value || submission.questionKey !== questionKey) {
    submission = { submissionId: crypto.randomUUID(), questionKey, option: selected.value }
  }
  submittingAnswer.value = true
  learningError.value = ''
  try {
    result.value = await request<Answer>(diagnosticEndpoint, submission)
    submission = null
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) {
      await router.replace({ name: 'login' })
    } else if (reason instanceof SessionError && reason.status === 429) {
      learningError.value = 'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.'
    } else {
      learningError.value = 'Jawaban belum dapat dikonfirmasi. Pilihanmu tetap tersedia untuk dikirim ulang.'
    }
  } finally {
    submittingAnswer.value = false
  }
}

async function retry() {
  selected.value = null
  result.value = null
  await nextTick()
  questionHeading.value?.focus()
}
</script>

<template>
  <section v-if="screen === 'landing'" class="hero grid-pair">
    <div class="intro">
      <p class="eyebrow">Fiqh Muamalah · Ekonomi Islam</p>
      <h1>Belajar muamalah, dari konsep ke praktik.</h1>
      <p class="description">Pahami dasar transaksi, uji pemahaman lewat studi kasus, dan ikuti <span lang="en">Learning Path</span> sesuai kemampuanmu.</p>
      <RouterLink class="button primary cta" :to="session.user ? '/kelas' : '/daftar'">{{ session.user ? 'Lanjutkan belajar' : 'Daftar' }}</RouterLink>
    </div>
    <aside class="panel curriculum">
      <h2>Di dalam <span lang="en">Learning Path</span></h2>
      <ul>
        <li>Dasar akad — kenali unsur dan tujuan akad.</li>
        <li>Studi kasus — terapkan konsep pada contoh transaksi.</li>
        <li>Refleksi — lihat topik yang masih perlu dipelajari.</li>
      </ul>
      <RouterLink class="button paper" to="/contoh-akad">Coba contoh akad</RouterLink>
    </aside>
  </section>

  <section v-else-if="screen === 'register' || screen === 'login'" class="grid-pair">
    <div class="intro">
      <h1>{{ screen === 'register' ? 'Daftar akun' : 'Masuk' }}</h1>
      <p class="description">{{ screen === 'register' ? 'Buat akun untuk mulai belajar.' : 'Lanjutkan pembelajaran dari aktivitas terakhirmu.' }}</p>
    </div>
    <form class="panel stack" @submit.prevent="submit">
      <p v-if="route.query.registered === '1'" role="status">Akun berhasil dibuat. Silakan masuk.</p>
      <p v-if="route.query.unavailable === '1'" class="error" role="alert">Sesi belum dapat diperiksa. Coba masuk lagi.</p>
      <p v-if="error" ref="errorBox" tabindex="-1" class="error" role="alert">{{ error }}</p>
      <label v-if="screen === 'register'">Nama lengkap
        <input v-model="name" autocomplete="name" placeholder="Masukkan nama lengkap" required maxlength="100" />
      </label>
      <label>Alamat email
        <input v-model="email" type="email" autocomplete="email" placeholder="nama@contoh.id" required maxlength="254" />
      </label>
      <label>Kata sandi
        <input v-model="password" type="password" :autocomplete="screen === 'register' ? 'new-password' : 'current-password'" placeholder="Masukkan kata sandi" required :minlength="screen === 'register' ? 12 : undefined" maxlength="72" :aria-describedby="screen === 'register' ? 'password-hint' : undefined" />
      </label>
      <p v-if="screen === 'register'" id="password-hint" class="description">Gunakan minimal 12 karakter.</p>
      <button class="button primary" :disabled="pending">{{ pending ? 'Memproses…' : screen === 'register' ? 'Daftar' : 'Masuk' }}</button>
      <RouterLink class="button secondary" :to="screen === 'register' ? '/masuk' : '/daftar'">{{ screen === 'register' ? 'Sudah punya akun? Masuk' : 'Belum punya akun? Daftar' }}</RouterLink>
    </form>
  </section>

  <section v-else-if="screen === 'diagnostic'" class="grid-pair">
    <div class="intro">
      <p class="eyebrow">Langkah 2 dari 2</p>
      <h1 lang="en">Diagnostic Assessment</h1>
      <p class="description">Latihan demo · Pilih jawaban yang paling tepat.</p>
    </div>
    <div class="panel accent stack">
      <p v-if="loadingDiagnostic" role="status">Memuat soal?</p>
      <template v-else-if="!diagnostic">
        <p v-if="learningError" class="error" role="alert">{{ learningError }}</p>
        <button class="button secondary" @click="loadDiagnostic">Coba lagi</button>
      </template>
      <template v-else>
        <h2 ref="questionHeading" tabindex="-1">{{ diagnostic.question.prompt }}</h2>
        <Transition name="reveal" mode="out-in" @after-enter="feedbackHeading?.focus()">
          <form v-if="!result" class="stack" @submit.prevent="confirmAnswer">
            <fieldset class="stack" :disabled="submittingAnswer">
              <legend class="sr-only">Pilihan jawaban</legend>
              <label v-for="(answer, option) in diagnostic.question.choices" :key="option" class="choice" :class="{ selected: selected === option }">
                <input v-model="selected" type="radio" name="answer" :value="option" />
                <span>{{ option }}. {{ answer }}</span>
              </label>
            </fieldset>
            <p v-if="learningError" class="error" role="alert">{{ learningError }}</p>
            <button class="button primary" :disabled="selected === null || submittingAnswer">
              {{ submittingAnswer ? 'Mengirim?' : 'Konfirmasi jawaban' }}
            </button>
          </form>
          <div v-else class="stack">
            <h3 ref="feedbackHeading" tabindex="-1">{{ result.correct ? 'Tepat' : 'Belum tepat' }}</h3>
            <p>{{ result.explanation }}</p>
            <RouterLink v-if="result.correct" class="button primary" to="/learning-path">Lihat <span lang="en">Learning Path</span></RouterLink>
            <button v-else type="button" class="button primary" @click="retry">Pilih jawaban lain</button>
          </div>
        </Transition>
      </template>
    </div>
  </section>

  <section v-else-if="screen === 'path'">
    <div class="intro text-center">
      <p class="eyebrow" lang="en">Learning Path</p>
      <h1>Unit 1 · Dasar akad</h1>
    </div>
    <p v-if="loadingDiagnostic" class="mt-6 text-center" role="status">Memuat progres…</p>
    <article v-else-if="!diagnostic" class="panel mx-auto mt-6 max-w-lg">
      <p v-if="learningError" class="error" role="alert">{{ learningError }}</p>
      <button class="button secondary" @click="loadDiagnostic">Coba lagi</button>
    </article>
    <LearningTrail v-else :unlocked="diagnostic.recommendation === 'dasar-akad'" />
    <CourseNextStep />
  </section>

  <section v-else class="grid-pair">
    <div class="intro">
      <p class="eyebrow">Dasar akad</p>
      <h1>Coba satu kasus</h1>
      <p class="description">Kenali apa yang perlu disepakati sebelum transaksi.</p>
    </div>
    <article class="panel accent stack">
      <p class="eyebrow">Contoh transaksi</p>
      <h2>Memesan buku</h2>
      <p>Rani memesan buku dari toko kampus. Harga sudah jelas, tetapi waktu pengambilan belum disepakati.</p>
      <button class="button primary" type="button" :aria-expanded="revealed" aria-controls="case-answer" @click="revealed = !revealed">
        {{ revealed ? 'Sembunyikan penjelasan' : 'Lihat yang belum jelas' }}
      </button>
      <Transition name="reveal">
        <p v-show="revealed" id="case-answer" class="explanation">Yang belum jelas adalah waktu pengambilan. Sepakati waktunya sebelum transaksi.</p>
      </Transition>
      <RouterLink class="button secondary" :to="route.query.from === 'path' && session.user ? '/learning-path' : '/'">
        {{ route.query.from === 'path' && session.user ? 'Kembali ke Learning Path' : 'Kembali ke Beranda' }}
      </RouterLink>
    </article>
  </section>
</template>
