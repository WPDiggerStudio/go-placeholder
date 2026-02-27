<template>
  <Head title="Optimization History" />
  <div class="min-h-screen bg-slate-950 px-6 py-10 text-slate-100">
    <div class="mx-auto max-w-5xl">
      <div class="mb-8 flex items-center justify-between">
        <h1 class="text-3xl font-bold">Recent sessions</h1>
        <a :href="route('home')" class="rounded-lg border border-slate-700 px-4 py-2 text-sm">New Optimization</a>
      </div>
      <div v-if="sessions.length" class="space-y-3">
        <a v-for="session in sessions" :key="session.id" :href="route('sessions.show', session.id)" class="block rounded-xl border border-slate-800 bg-slate-900 p-4 hover:border-slate-600">
          <p class="font-medium">Session {{ session.id }}</p>
          <p class="text-sm text-slate-400">{{ session.assets_count }} assets • {{ session.created_at }}</p>
        </a>
      </div>
      <div v-else class="rounded-xl border border-dashed border-slate-700 p-10 text-center text-slate-400">No history yet.</div>
    </div>
  </div>
</template>

<script setup>
import { Head } from '@inertiajs/vue3';
defineProps({ sessions: { type: Array, default: () => [] } });
</script>
