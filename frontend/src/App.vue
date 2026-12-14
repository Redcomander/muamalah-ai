<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { session } from './session'

const route = useRoute()
const router = useRouter()
const content = ref<HTMLElement>()
const signingOut = ref(false)
const logoutError = ref(false)
onMounted(async () => {
  await router.isReady()
  if (!session.user && !route.meta.requiresAccount && route.name !== 'login') {
    await session.restore().catch(() => null)
  }
})
watch(() => route.path, async () => {
  await nextTick()
  content.value?.focus()
})

async function logout() {
  signingOut.value = true
  logoutError.value = false
  try {
    await session.logout()
    await router.push('/')
  } catch {
    logoutError.value = true
  } finally {
    signingOut.value = false
  }
}
</script>

<template>
  <a class="skip" href="#main-content" @click.prevent="content?.focus()">Lewati ke konten</a>
  <header class="site-header">
    <div class="wrap masthead">
      <RouterLink class="brand" to="/">Muamalah AI</RouterLink>
      <nav v-if="session.user" class="student-nav" aria-label="Navigasi belajar">
        <RouterLink :to="{ name: 'landing' }">Beranda</RouterLink>
        <RouterLink :to="{ name: 'onboarding' }" :class="{ 'section-active': ['onboarding', 'lesson', 'lesson-quiz', 'lesson-competency', 'course-tutor', 'course-research', 'source-review'].includes(String(route.name)) }">Kelas</RouterLink>
        <RouterLink :to="{ name: 'path' }" :class="{ 'section-active': route.name === 'diagnostic' || route.query.from === 'path' }" lang="en">Learning Path</RouterLink>
      </nav>
      <button v-if="session.user" class="button secondary" :disabled="signingOut" @click="logout">Keluar</button>
      <RouterLink v-else-if="route.name === 'landing'" class="button secondary" to="/masuk">Masuk</RouterLink>
      <RouterLink v-else class="button secondary" to="/">Beranda</RouterLink>
    </div>
  </header>
  <main id="main-content" ref="content" class="wrap main" :class="{ 'with-student-nav': session.user }" tabindex="-1">
    <p v-if="logoutError" role="alert" class="error">Tidak bisa keluar. Coba lagi.</p>
    <RouterView v-slot="{ Component, route: current }">
      <component :is="Component" :key="current.path" class="view-enter" />
    </RouterView>
  </main>
</template>
