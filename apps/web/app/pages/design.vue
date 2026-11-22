<script setup lang="ts">
import { tokens } from '@afterhours/design-tokens'

const { data: meta } = await useAppMeta()
useHead({ title: 'Design system' })

const colorMode = useColorMode()
const scales = ['ink', 'volt', 'mint', 'amber', 'rose', 'sky'] as const
const steps = ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'] as const
const swatch = (scale: string, step: string) =>
  tokens.palette[`${scale}-${step}` as keyof typeof tokens.palette]

const roles = Object.keys(tokens.themes.dark) as (keyof typeof tokens.themes.dark)[]
const typeScale = ['5xl', '4xl', '3xl', '2xl', 'xl', 'lg', 'base', 'sm', 'xs'] as const

const query = ref('')
const notify = ref(true)
</script>

<template>
  <main class="mx-auto max-w-6xl px-4 py-12 sm:px-8 sm:py-20">
    <header class="flex flex-wrap items-end justify-between gap-6">
      <div>
        <p class="font-mono text-xs uppercase tracking-[0.2em] text-fg-muted">
          {{ meta?.name }} · design system
        </p>
        <h1 class="mt-3 text-4xl font-extrabold tracking-tight text-fg-strong sm:text-5xl">
          After dark, by default.
        </h1>
        <p class="mt-4 max-w-xl text-lg text-fg-muted">
          One accent, a plum-ink canvas, and type that does the work. Every value below comes from
          <code class="font-mono text-sm text-fg">packages/design-tokens</code>.
        </p>
      </div>
      <UButton
        :icon="colorMode.value === 'dark' ? 'i-lucide-sun' : 'i-lucide-moon'"
        color="neutral"
        variant="ghost"
        :label="colorMode.value === 'dark' ? 'Light' : 'Dark'"
        @click="colorMode.preference = colorMode.value === 'dark' ? 'light' : 'dark'"
      />
    </header>

    <section class="mt-20">
      <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-fg-muted">Palette</h2>
      <div class="mt-6 grid gap-3">
        <div v-for="scale in scales" :key="scale" class="grid grid-cols-[4rem_1fr] items-center gap-4">
          <span class="font-mono text-xs text-fg-muted">{{ scale }}</span>
          <div class="grid grid-cols-11 overflow-hidden rounded-sm">
            <div
              v-for="step in steps"
              :key="step"
              class="h-10"
              :style="{ background: swatch(scale, step) }"
              :title="`${scale}-${step} ${swatch(scale, step)}`"
            />
          </div>
        </div>
      </div>
    </section>

    <section class="mt-20 grid gap-12 lg:grid-cols-2">
      <div>
        <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-fg-muted">Type</h2>
        <ul class="mt-6 space-y-3">
          <li v-for="size in typeScale" :key="size" class="flex items-baseline gap-4">
            <span class="w-10 shrink-0 font-mono text-xs text-fg-dimmed">{{ size }}</span>
            <span
              class="truncate font-bold tracking-tight text-fg-strong"
              :style="{ fontSize: `var(--text-${size})`, lineHeight: `var(--text-${size}--line-height)` }"
            >
              Find your people
            </span>
          </li>
        </ul>
      </div>

      <div>
        <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-fg-muted">
          Roles · {{ colorMode.value }}
        </h2>
        <ul class="mt-6 grid grid-cols-2 gap-x-6 gap-y-2 sm:grid-cols-3">
          <li v-for="role in roles" :key="role" class="flex items-center gap-3">
            <span class="size-5 shrink-0 rounded-xs ring-1 ring-line" :style="{ background: `var(--color-${role})` }" />
            <span class="truncate font-mono text-xs text-fg-muted">{{ role }}</span>
          </li>
        </ul>
      </div>
    </section>

    <section class="mt-20">
      <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-fg-muted">Controls</h2>
      <div class="mt-6 flex flex-wrap items-center gap-3">
        <UButton label="Join club" size="lg" />
        <UButton label="Interested" color="neutral" variant="outline" size="lg" />
        <UButton label="Share" color="neutral" variant="ghost" icon="i-lucide-share" size="lg" />
        <UButton label="Leave" color="error" variant="soft" size="lg" />
      </div>
      <div class="mt-6 grid max-w-xl gap-4 sm:grid-cols-[1fr_auto] sm:items-center">
        <UInput v-model="query" icon="i-lucide-search" placeholder="Search clubs, people, events" size="lg" />
        <USwitch v-model="notify" label="Arrival alerts" />
      </div>
      <div class="mt-6 flex flex-wrap gap-2">
        <UBadge label="Seats" color="success" variant="soft" />
        <UBadge label="Standing" color="warning" variant="soft" />
        <UBadge label="Full" color="error" variant="soft" />
        <UBadge label="Detour" color="info" variant="soft" />
        <UBadge label="Tonight" variant="solid" />
      </div>
    </section>

    <section class="mt-20">
      <h2 class="text-xs font-semibold uppercase tracking-[0.2em] text-fg-muted">In context</h2>
      <div class="mt-6 grid gap-4 md:grid-cols-2">
        <article class="rounded-lg bg-surface p-6">
          <p class="text-sm font-medium text-fg-muted">Next bus · Commercial Area stop</p>
          <div class="mt-4 flex items-end justify-between">
            <div>
              <p class="text-2xl font-bold tracking-tight text-fg-strong">Unity Hall loop</p>
              <p class="mt-1 text-sm text-fg-muted">Then Brunei · Pharmacy · Main Library</p>
            </div>
            <p class="font-mono text-4xl font-medium tabular-nums text-primary">
              4<span class="ml-1 text-base text-fg-muted">min</span>
            </p>
          </div>
          <div class="mt-6 flex items-center gap-2">
            <UBadge label="Standing" color="warning" variant="soft" />
            <span class="text-xs text-fg-dimmed">Live · updated 6s ago</span>
          </div>
        </article>

        <article class="rounded-lg bg-surface p-6">
          <p class="text-sm font-medium text-fg-muted">Daily Drop · KNUST</p>
          <p class="mt-4 text-2xl font-bold leading-tight tracking-tight text-fg-strong">
            Best late-night food spot on campus. Go.
          </p>
          <div class="mt-6 flex items-center justify-between">
            <span class="text-sm text-fg-muted">1,284 answers</span>
            <UButton label="Answer" size="md" />
          </div>
        </article>
      </div>
      <p class="mt-4 text-xs text-fg-dimmed">
        Sample content for layout only. Route and stop names are placeholders until the Transport Unit confirms them.
      </p>
    </section>
  </main>
</template>
