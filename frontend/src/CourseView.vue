<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { request, SessionError } from './session'
import type { LessonSummary } from './lessons'

interface Course {
  slug: string
  title: string
  description: string
  role: 'student' | 'lecturer'
  canReviewReferences?: boolean
}

const route = useRoute()
const router = useRouter()
const slug = typeof route.params.course === 'string' ? route.params.course : ''
const courses = ref<Course[]>([])
const course = ref<Course | null>(null)
const lessons = ref<LessonSummary[]>([])
const status = ref<'loading' | 'ready' | 'missing' | 'failed'>('loading')

async function load() {
  status.value = 'loading'
  try {
    if (slug) {
      const path = '/courses/' + encodeURIComponent(slug)
      const [detail, index] = await Promise.all([
        request<Course>(path), request<LessonSummary[]>(path + '/lessons'),
      ])
      if (!detail || !index) throw new Error('Course or lesson response missing.')
      course.value = detail
      lessons.value = index
    } else {
      courses.value = await request<Course[]>('/courses') ?? []
    }
    status.value = 'ready'
  } catch (reason) {
    if (reason instanceof SessionError && reason.status === 401) {
      await router.replace({ name: 'login' })
      return
    }
    status.value = reason instanceof SessionError && reason.status === 404 ? 'missing' : 'failed'
  }
}

onMounted(load)
</script>

<template>
  <section class="course-library">
    <header class="library-heading" :class="{ 'course-heading': course }">
      <div>
        <RouterLink v-if="slug" class="library-back" :to="{ name: 'onboarding' }">
          <span aria-hidden="true">&#8592;</span> Kembali ke kelas
        </RouterLink>
        <p v-if="course" class="course-role">{{ course.role === 'lecturer' ? 'Pengajar' : 'Peserta' }}</p>
        <h1>{{ course?.title ?? 'Kelas saya' }}</h1>
        <p v-if="course" class="course-lede">{{ course.description }}</p>
        <p v-else-if="!slug" class="course-lede">Lihat kelas yang diberikan oleh pengelola.</p>
      </div>
      <div v-if="course" class="library-mark" aria-hidden="true">
        <i></i><i></i><i></i>
      </div>
    </header>

    <div v-if="status === 'loading'" class="library-message" role="status">Memuat kelas&hellip;</div>
    <div v-else-if="status === 'missing'" class="library-message">
      <h2>Kelas tidak tersedia</h2>
      <p>Periksa tautan atau hubungi pengelola untuk meminta akses.</p>
    </div>
    <div v-else-if="status === 'failed'" class="library-message">
      <p class="error" role="alert">Kelas belum dapat dimuat.</p>
      <button class="button secondary" @click="load">Coba lagi</button>
    </div>
    <section v-else-if="course" aria-labelledby="lessons-heading" class="lesson-index">
      <h2 id="lessons-heading">Materi kelas</h2>
      <RouterLink class="button secondary" :to="{ name: 'course-tutor', params: { course: course.slug } }">
        AI Tutor <span aria-hidden="true">&rarr;</span>
      </RouterLink>
      <RouterLink class="button secondary" :to="{ name: 'course-research', params: { course: course.slug } }">
        Research Explorer <span aria-hidden="true">&rarr;</span>
      </RouterLink>
      <RouterLink v-if="course.canReviewReferences" class="button secondary" :to="{ name: 'source-review', params: { course: course.slug } }">
        Meja Telaah Sumber <span aria-hidden="true">&rarr;</span>
      </RouterLink>
      <ol v-if="lessons.length" class="course-index" aria-label="Daftar pelajaran">
        <li v-for="item in lessons" :key="item.slug">
          <RouterLink class="course-entry" :to="{ name: 'lesson', params: { course: course.slug, lesson: item.slug } }">
            <span class="lesson-position" aria-hidden="true">{{ item.position }}</span>
            <span class="entry-copy">
              <span class="entry-title">{{ item.title }}</span>
              <span v-if="course.role === 'student'" class="course-role">{{ item.completed ? 'Selesai dibaca' : 'Belum ditandai selesai' }}</span>
            </span>
            <span class="entry-arrow" aria-hidden="true">&#8599;</span>
          </RouterLink>
        </li>
      </ol>
      <p v-else class="description">Belum ada materi yang diterbitkan.</p>
    </section>
    <ul v-else-if="courses.length" class="course-index" aria-label="Daftar kelas">
      <li v-for="item in courses" :key="item.slug">
        <RouterLink class="course-entry" :to="{ name: 'onboarding', params: { course: item.slug } }">
          <span class="entry-mark" aria-hidden="true"><i></i></span>
          <span class="entry-copy">
            <span class="course-role">{{ item.role === 'lecturer' ? 'Pengajar' : 'Peserta' }}</span>
            <span class="entry-title">{{ item.title }}</span>
            <span class="entry-description">{{ item.description }}</span>
          </span>
          <span class="entry-arrow" aria-hidden="true">&#8599;</span>
        </RouterLink>
      </li>
    </ul>
    <div v-else class="library-message library-empty">
      <div class="library-mark" aria-hidden="true"><i></i><i></i><i></i></div>
      <div>
        <h2>Belum ada kelas</h2>
        <p>Hubungi pengelola agar akunmu ditambahkan ke kelas.</p>
      </div>
    </div>

    <RouterLink v-if="status === 'ready'" class="library-next" to="/learning-path">
      Buka Learning Path <span aria-hidden="true">&#8594;</span>
    </RouterLink>
  </section>
</template>

<style scoped>
.course-library { max-inline-size: 980px; margin-inline: auto; }
.library-heading {
  display: grid;
  gap: 24px;
  align-items: center;
  padding-block: 4px 28px;
  border-block-end: 1px solid var(--rule);
}
.library-heading h1 { font-size: clamp(2.5rem, 7vw, 4.6rem); line-height: 1.06; letter-spacing: -.035em; }
.course-heading { grid-template-columns: minmax(0, 1fr) auto; }
.course-heading h1 { font-size: clamp(2.35rem, 6vw, 4rem); }
.course-lede { margin-block-start: 12px; color: var(--muted); max-inline-size: 55ch; }
.library-back, .library-next {
  display: inline-flex;
  align-items: center;
  gap: .6rem;
  min-block-size: 44px;
  color: var(--action);
  font-weight: 700;
  text-underline-offset: .25em;
}
.library-back { margin-block-end: 16px; }
.library-next { margin-block-start: 16px; }
.library-back:hover, .library-next:hover { text-decoration: underline; }
.course-role { display: block; color: var(--muted); font-size: .8125rem; font-weight: 650; }
.course-heading .course-role { margin-block-end: 8px; }
.course-index { list-style: none; }
.lesson-index { padding-block-start: 22px; }
.lesson-index h2 { font: 450 1.5rem/1.3 var(--serif); margin-block-end: 12px; }
.lesson-position { color: var(--muted); font: 450 1.25rem/1 var(--serif); text-align: center; }
.course-entry {
  display: grid;
  grid-template-columns: 52px minmax(0, 1fr) 40px;
  align-items: center;
  gap: clamp(12px, 3vw, 26px);
  padding: 20px 6px;
  border-block-end: 1px solid var(--rule);
  transition: background-color 180ms ease-out;
}
.course-entry:hover, .course-entry:focus-visible {
  background: color-mix(in srgb, var(--selected) 62%, var(--canvas));
}
.entry-copy { min-inline-size: 0; }
.entry-title {
  display: block;
  color: var(--ink);
  font: 500 clamp(1.3rem, 3vw, 2rem)/1.2 var(--serif);
  overflow-wrap: anywhere;
}
.entry-description { display: block; color: var(--muted); margin-block-start: 6px; }
.entry-arrow {
  display: grid;
  place-items: center;
  inline-size: 36px;
  block-size: 36px;
  border: 1px solid var(--rule);
  border-radius: 50%;
  color: var(--action);
  font-size: 1.25rem;
  transition: background-color 180ms ease-out, color 180ms ease-out;
}
.course-entry:hover .entry-arrow, .course-entry:focus-visible .entry-arrow {
  background: var(--action);
  color: var(--inverse);
}
.entry-mark {
  display: grid;
  place-items: center;
  inline-size: 48px;
  block-size: 52px;
  background: var(--selected);
  border-radius: 5px 18px 5px 5px;
  color: var(--action);
}
.entry-mark i {
  inline-size: 20px;
  block-size: 26px;
  border: 1px solid currentColor;
  border-radius: 9px 9px 2px 2px;
  box-shadow: inset 0 0 0 3px var(--selected), inset 0 0 0 4px currentColor;
}
.library-message {
  display: grid;
  gap: 8px;
  justify-items: start;
  padding-block: 26px;
  border-block-end: 1px solid var(--rule);
}
.library-message h2 { font-family: var(--serif); font-size: clamp(1.35rem, 4vw, 1.8rem); font-weight: 450; }
.library-message p { max-inline-size: 54ch; }
.library-message p:not(.error) { color: var(--muted); }
.library-empty { grid-template-columns: auto minmax(0, 1fr); align-items: center; gap: 20px; }
.library-mark {
  display: grid;
  place-items: center;
  inline-size: clamp(70px, 16vw, 154px);
  aspect-ratio: 1;
  background: var(--selected);
  border-radius: 48% 48% 8px 8px;
  color: var(--action);
}
.library-mark i {
  grid-area: 1 / 1;
  inline-size: 65%;
  aspect-ratio: 1;
  border: 1px solid currentColor;
  border-radius: 50% 50% 6px 6px;
  opacity: .63;
}
.library-mark i:nth-child(2) { inline-size: 47%; }
.library-mark i:nth-child(3) { inline-size: 28%; }
.library-empty .library-mark { inline-size: 64px; }
@media (max-width: 480px) {
  .library-heading { padding-block-end: 20px; }
  .course-heading { grid-template-columns: minmax(0, 1fr); }
  .course-heading .library-mark { display: none; }
  .course-entry { grid-template-columns: 36px minmax(0, 1fr) 30px; padding-inline: 0; }
  .entry-mark { inline-size: 34px; block-size: 42px; }
  .entry-arrow { inline-size: 30px; block-size: 30px; }
  .entry-description { font-size: .875rem; }
}
</style>
