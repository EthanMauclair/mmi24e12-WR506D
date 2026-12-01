<script setup>
import { computed } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import CadreAdmin from '@/components/cadre/CadreAdmin.vue'
import CadreApp from '@/components/cadre/CadreApp.vue'
import { useSessionStore } from '@/stores/session'

const route = useRoute()
const session = useSessionStore()

// Un visiteur sans compte n'a pas de navigation : il consulte un profil, un look ou le marché
const cadre = computed(() => {
  if (route.meta.cadre === 'admin') {
    return CadreAdmin
  }
  return route.meta.cadre === 'app' && session.utilisateur ? CadreApp : null
})
</script>

<template>
  <component :is="cadre" v-if="cadre">
    <RouterView :key="route.path" />
  </component>
  <div v-else class="sans-cadre" :class="{ 'sans-cadre--visiteur': route.meta.cadre === 'app' }">
    <RouterView :key="route.path" />
  </div>
</template>

<style scoped>
.sans-cadre--visiteur {
  max-width: var(--largeur-contenu);
  margin: 0 auto;
  padding-bottom: 40px;
}

@media (min-width: 1024px) {
  .sans-cadre--visiteur {
    padding: 40px 48px 56px;
  }
}
</style>
