<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { Lesson } from './lessons'
import { request, SessionError } from './session'

const route = useRoute()
const router = useRouter()
const courseSlug = String(route.params.course)
const lessonSlug = String(route.params.lesson)
const coursePath = '/courses/' + encodeURIComponent(courseSlug)
const lessonPath = coursePath + '/lessons/' + encodeURIComponent(lessonSlug)
const back = { name: 'onboarding', params: { course: courseSlug } }
const course = ref<{ title: string; role: 'student' | 'lecturer' } | null>(null)
const lesson = ref<Lesson | null>(null)
const status = ref<'loading' | 'ready' | 'missing' | 'failed'>('loading')
const saving = ref(false)
const saveError = ref('')

async function load() {
  status.value = 'loading'
  try {
    const [context, content] = await Promise.all([
      request<NonNullable<typeof course.value>>(coursePath),
      request<Lesson>(lessonPath),
    ])
    if (!context || !content) throw new Error('Course or lesson response missing.')
    course.value = context
    lesson.value = content
    status.value = 'ready'
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) {
      await router.replace({ name: 'login' })
      return
    }
    status.value = reason instanceof SessionError && reason.status === 404 ? 'missing' : 'failed'
  }
}

async function complete() {
  if (!lesson.value || lesson.value.completed || course.value?.role !== 'student' || saving.value) return
  saving.value = true
  saveError.value = ''
  try {
    const saved = await request<{ completed: boolean }>(lessonPath + '/completion', undefined, 'PUT')
    if (!saved?.completed) throw new Error('Completion was not confirmed.')
    lesson.value.completed = true
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) {
      await router.replace({ name: 'login' })
    } else if (reason instanceof SessionError && reason.status === 404) {
      await load()
      if (status.value === 'ready') saveError.value = 'Akses untuk menandai pelajaran ini berubah.'
    } else {
      saveError.value = 'Penyelesaian belum dapat disimpan. Coba lagi.'
    }
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <section class="lesson-reader">
    <RouterLink class="reader-back" :to="back">
      <span aria-hidden="true">&#8592;</span> {{ course ? 'Kembali ke ' + course.title : 'Kembali ke kelas' }}
    </RouterLink>

    <p v-if="status === 'loading'" role="status">Memuat pelajaran&hellip;</p>
    <div v-else-if="status === 'missing'" class="reader-message">
      <h1>Pelajaran tidak tersedia</h1>
      <p>Periksa tautan atau kembali ke kelas.</p>
    </div>
    <div v-else-if="status === 'failed'" class="reader-message">
      <h1>Pelajaran belum dapat dimuat</h1>
      <button class="button secondary" @click="load">Coba lagi</button>
    </div>

    <template v-else-if="lesson && course">
      <header class="reader-header">
        <p class="eyebrow">Pelajaran {{ lesson.position }}</p>
        <h1>{{ lesson.title }}</h1>
      </header>
      <div class="reader-spread">
        <aside class="reader-context" aria-labelledby="reading-context">
          <h2 id="reading-context">Status bacaan</h2>
          <p v-if="course.role === 'student'" role="status">{{ lesson.completed ? 'Selesai dibaca' : 'Belum ditandai selesai' }}</p>
          <p v-else>Pratinjau pengajar</p>
          <p class="description">Penyelesaian bacaan bukan penilaian penguasaan materi.</p>
        </aside>
        <article class="reader-article" :aria-label="lesson.title">
          <section v-for="(section, index) in lesson.sections" :key="index" class="reading-section">
            <h2>{{ section.heading }}</h2>
            <p v-for="(paragraph, position) in section.paragraphs" :key="position">{{ paragraph }}</p>
          </section>
          <footer v-if="course.role === 'student'" class="reader-completion">
            <p v-if="saveError" class="error" role="alert">{{ saveError }}</p>
            <button class="button primary" :disabled="saving || lesson.completed" @click="complete">
              {{ lesson.completed ? 'Selesai dibaca' : saving ? 'Menyimpan…' : 'Tandai selesai' }}
            </button>
            <RouterLink v-if="lesson.completed && lesson.quizAvailable" class="button secondary"
              :to="{ name: 'lesson-quiz', params: { course: courseSlug, lesson: lessonSlug } }">
              Mulai latihan <span aria-hidden="true">&#8594;</span>
            </RouterLink>
            <RouterLink v-if="lesson.completed && lesson.competencyCheckAvailable" class="button secondary"
              :to="{ name: 'lesson-competency', params: { course: courseSlug, lesson: lessonSlug } }">
              Cek Kompetensi <span aria-hidden="true">&#8594;</span>
            </RouterLink>
          </footer>
        </article>
      </div>
    </template>
  </section>
</template>

<style scoped>
.lesson-reader { width: min(100%, 980px); margin-inline: auto; }
.reader-back {
  display: inline-flex; align-items: center; gap: .6rem; min-height: 44px;
  margin-block-end: 16px; color: var(--action); font-weight: 700;
}
.reader-back:hover { text-decoration: underline; text-underline-offset: .3em; }
.reader-header { display: grid; gap: 8px; padding-block-end: 26px; border-block-end: 1px solid var(--rule); }
.reader-header h1 { max-width: 20ch; overflow-wrap: anywhere; }
.reader-spread { display: grid; gap: 26px; padding-block-start: 24px; }
.reader-context { display: grid; align-content: start; gap: 4px; font-size: .875rem; }
.reader-context h2 { font-weight: 700; font-size: .875rem; }
.reader-context .description { max-width: 37ch; }
.reader-article { display: grid; gap: clamp(24px, 4vw, 38px); min-width: 0; }
.reading-section { display: grid; gap: 10px; max-width: 66ch; font: 400 1.06rem/1.75 var(--serif); overflow-wrap: anywhere; }
.reading-section h2 { font: 480 clamp(1.35rem, 4vw, 1.75rem)/1.3 var(--serif); color: var(--action); }
.reader-completion { display: grid; justify-items: start; gap: 10px; padding-block-start: 20px; border-block-start: 1px solid var(--rule); }
.reader-message { display: grid; gap: 12px; justify-items: start; }
@media (min-width: 850px) {
  .reader-spread { grid-template-columns: minmax(0, 1fr) minmax(0, 210px); gap: clamp(28px, 5vw, 76px); }
  .reader-context { grid-column: 2; grid-row: 1; padding-inline-start: 14px; border-inline-start: 1px solid var(--rule); align-self: start; }
  .reader-article { grid-column: 1; grid-row: 1; }
}
</style>
