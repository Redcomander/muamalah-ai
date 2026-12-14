<script setup lang="ts">
defineProps<{ source: {
  title: string; version: string; attribution: string; type: string; locator: string
  provenance: string; rightsNote: string; accessLevel: string; excerpt: string | null; indonesianTranslation?: string | null
  translationKind?: 'reviewed' | 'machine' | null
} }>()
</script>

<template>
  <dl class="source-fields">
    <div><dt>Judul</dt><dd class="source-title" dir="auto">{{ source.title }}</dd></div>
    <div><dt>Atribusi</dt><dd dir="auto">{{ source.attribution }}</dd></div>
    <div><dt>Versi</dt><dd>{{ source.version }}</dd></div>
    <div><dt>Lokasi</dt><dd dir="auto">{{ source.locator }}</dd></div>
    <div><dt>Jenis</dt><dd>{{ source.type === 'original_practice_note' ? 'Catatan latihan internal' : source.type }}</dd></div>
    <div><dt>Akses</dt><dd>{{ source.accessLevel === 'excerpt' ? 'Kutipan diizinkan' : 'Metadata saja' }}</dd></div>
  </dl>
  <div v-if="source.accessLevel === 'excerpt' && source.excerpt && source.indonesianTranslation">
    <p class="description">{{ source.translationKind === 'machine' ? 'Terjemahan mesin (belum ditinjau).' : 'Terjemahan Indonesia (bukan terjemahan resmi penerbit).' }}</p>
    <p lang="id">{{ source.indonesianTranslation }}</p>
    <p class="description">Kutipan asli</p>
    <blockquote dir="auto">{{ source.excerpt }}</blockquote>
  </div>
  <blockquote v-else-if="source.accessLevel === 'excerpt' && source.excerpt" dir="auto">{{ source.excerpt }}</blockquote>
  <p v-else>Kutipan tidak tersedia untuk sumber ini.</p>
  <p class="description">{{ source.provenance }}</p>
  <p class="description">{{ source.rightsNote }}</p>
</template>

<style scoped>
.source-fields div { padding-block: .5rem; border-bottom: 1px solid var(--rule); }
dt { color: var(--muted); font-size: .87rem; }
.source-title, blockquote { font-family: var(--serif); }
.source-title { font-weight: 650; }
blockquote { font-size: 1.13rem; line-height: 1.75; }
</style>
