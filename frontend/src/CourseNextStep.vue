<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { request } from './session'

const actions = {
  read_lesson: ['Baca pelajaran', 'lesson'],
  practice: ['Buka latihan', 'lesson-quiz'],
  take_competency_check: ['Mulai cek kompetensi', 'lesson-competency'],
  review_result: ['Lihat hasil kompetensi', 'lesson-competency'],
} as const
const reasons = {
  focused_practice_completed: 'Latihan fokus sudah selesai. Hasil cek kompetensi tetap sama; tinjau pembahasannya bila diperlukan.',
  reading_incomplete: 'Pelajaran ini belum ditandai selesai.',
  not_assessed: 'Kamu sudah membaca pelajarannya. Belum ada hasil cek kompetensi untuk versi ini.',
  available_checks_completed: 'Semua cek kompetensi yang tersedia sudah kamu selesaikan.',
  provisional_foundation: 'Hasil cek terakhir menyarankan penguatan dasar.',
}
interface Course { slug: string; title: string; role: string }
interface Step {
  lesson: { slug: string; title: string }
  reason: keyof typeof reasons
  action: keyof typeof actions
  evidence: { competency: string; competencyLabel: string } | null
}
const courses = ref<Course[]>([])
const route = useRoute()
const selected = ref('')
const step = ref<Step | null>(null)
const status = ref<'loading' | 'ready' | 'error'>('loading')
const retry = ref(0)
async function loadCourses() {
  status.value = 'loading'
  try {
    courses.value = ((await request<Course[]>('/courses')) ?? []).filter(c => c.role === 'student')
    selected.value = courses.value.find(course => course.slug === route.query.course)?.slug
      ?? courses.value[0]?.slug ?? ''
    if (!selected.value) status.value = 'ready'
  } catch { status.value = 'error' }
}
watch([selected, retry], async ([slug], _, onCleanup) => {
  if (!slug) return
  let active = true
  onCleanup(() => { active = false })
  status.value = 'loading'
  step.value = null
  try {
    const data = await request<{ recommendation: Step | null }>('/courses/' + encodeURIComponent(slug) + '/path')
    if (active) {
      step.value = data?.recommendation ?? null
      status.value = 'ready'
    }
  } catch { if (active) status.value = 'error' }
})
onMounted(loadCourses)
</script>

<template>
  <section v-if="courses.length || status !== 'ready'" class="mx-auto mt-6 max-w-lg" aria-labelledby="next-step-title">
    <h2 id="next-step-title">Langkah berikutnya di kelasmu</h2>
    <label v-if="courses.length > 1">Kelas
      <select v-model="selected"><option v-for="c in courses" :key="c.slug" :value="c.slug">{{ c.title }}</option></select>
    </label>
    <p v-else-if="courses.length" class="course-role">{{ courses[0].title }}</p>
    <div aria-live="polite">
      <p v-if="status === 'loading'">Memuat rekomendasi…</p>
      <template v-else-if="status === 'error'">
        <p>Rekomendasi belum dapat dimuat.</p>
        <button class="button secondary" @click="selected ? retry++ : loadCourses()">Coba lagi</button>
      </template>
      <template v-else-if="step">
        <h3 class="entry-title">{{ step.lesson.title }}</h3>
        <p>{{ reasons[step.reason] }} <span v-if="step.evidence">Fokus: {{ step.evidence.competencyLabel }}.</span></p>
        <RouterLink class="button secondary" :to="{
          name: actions[step.action][1],
          params: { course: selected, lesson: step.lesson.slug },
          query: step.action === 'practice' ? { focus: step.evidence?.competency } : {},
        }">{{ actions[step.action][0] }}</RouterLink>
      </template>
      <p v-else>Belum ada langkah yang direkomendasikan untuk kelas ini.</p>
    </div>
  </section>
</template>
