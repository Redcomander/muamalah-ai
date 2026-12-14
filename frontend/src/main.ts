import { createApp } from 'vue'
import { createRouter, createWebHashHistory } from 'vue-router'
import '@fontsource-variable/lora'
import '@fontsource-variable/plus-jakarta-sans'
import './style.css'
import App from './App.vue'
import StudentView from './StudentView.vue'
import CourseView from './CourseView.vue'
import CourseTutor from './CourseTutor.vue'
import ResearchExplorer from './ResearchExplorer.vue'
import SourceReview from './SourceReview.vue'
import LessonReader from './LessonReader.vue'
import LessonQuiz from './LessonQuiz.vue'
import { session } from './session'

const screens = [
  ['/', 'landing'], ['/daftar', 'register'], ['/masuk', 'login'],
  ['/diagnostik', 'diagnostic'],
  ['/learning-path', 'path'], ['/contoh-akad', 'example'],
] as const

const router = createRouter({
  history: createWebHashHistory(),
  routes: [
    { path: '/kelas/:course/pelajaran/:lesson/kompetensi', name: 'lesson-competency',
      component: LessonQuiz, meta: { requiresAccount: true } },
    { path: '/kelas/:course/riset', name: 'course-research', component: ResearchExplorer, meta: { requiresAccount: true } },
    { path: '/kelas/:course/telaah-sumber', name: 'source-review', component: SourceReview, meta: { requiresAccount: true } },
    { path: '/kelas/:course/tutor', name: 'course-tutor', component: CourseTutor, meta: { requiresAccount: true } },
    ...screens.map(([path, name]) => ({
      path, name, component: StudentView, props: { screen: name },
      meta: { requiresAccount: ['diagnostic', 'path'].includes(name) },
    })),
    {
      path: '/kelas/:course?',
      alias: '/onboarding/:course?',
      name: 'onboarding',
      component: CourseView,
      meta: { requiresAccount: true },
    },
    {
      path: '/kelas/:course/pelajaran/:lesson',
      name: 'lesson',
      component: LessonReader,
      meta: { requiresAccount: true },
    },
    {
      path: '/kelas/:course/pelajaran/:lesson/quiz',
      name: 'lesson-quiz',
      component: LessonQuiz,
      meta: { requiresAccount: true },
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach(async to => {
  if (!to.meta.requiresAccount) return
  try {
    if (!session.user && !await session.restore()) return { name: 'login' }
  } catch {
    return { name: 'login', query: { unavailable: '1' } }
  }
})

createApp(App).use(router).mount('#app')
