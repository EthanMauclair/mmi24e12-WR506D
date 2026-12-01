<script setup>
import { useI18n } from 'vue-i18n'

// Illustration des maquettes : une armoire, une commode et un cintre
const { t } = useI18n()
</script>

<template>
  <svg viewBox="0 0 320 160" width="100%" height="160" role="img" :aria-label="t('illustration')" style="display: block">
    <g fill="#fff" stroke="#6B1D3E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
      <rect x="40" y="22" width="96" height="114" rx="4" />
      <path d="M88 22v114" fill="none" />
      <path d="M52 136v8M124 136v8" fill="none" />
      <rect x="170" y="70" width="100" height="66" rx="4" />
      <path d="M170 92h100M170 114h100" fill="none" />
      <path d="M210 81h20M210 103h20M210 125h20" fill="none" />
    </g>
    <g fill="#6B1D3E">
      <circle cx="80" cy="80" r="3" />
      <circle cx="96" cy="80" r="3" />
    </g>
    <g fill="none" stroke="#6B1D3E" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
      <path d="M220 22a7 7 0 1 1 7 7c-4 1-7 3-7 6v3" />
      <path d="M220 40l-32 17a3 3 0 0 0 1.5 5.6h61a3 3 0 0 0 1.5-5.6z" />
    </g>
  </svg>
</template>
