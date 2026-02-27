<template>
  <Head title="CompressorForge Pro" />
  <div class="min-h-screen bg-slate-950 text-slate-100">
    <div class="mx-auto max-w-6xl px-6 py-12">
      <h1 class="text-4xl font-bold">CompressorForge Pro</h1>
      <p class="mt-3 text-slate-300">Fast image optimization for guests and teams.</p>

      <div class="mt-8 grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
          <CompressionSettings v-model="settings" :capabilities="capabilities" />
          <div class="mt-6">
            <DropzoneUpload @files-selected="startSession" :disabled="uploading" />
          </div>
          <p v-if="uploading" class="mt-2 text-sm text-slate-400">Creating session…</p>
        </div>
        <div class="rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
          <h2 class="text-lg font-semibold">Premium</h2>
          <ul class="mt-3 space-y-2 text-sm text-slate-300">
            <li>• Bulk optimization and ZIP workflow</li>
            <li>• API keys and WordPress plugin</li>
            <li>• Usage tracking and optimization history</li>
          </ul>
          <a :href="route('history')" class="mt-6 inline-block rounded-lg bg-indigo-500 px-4 py-2 text-sm font-semibold text-white">View History</a>
        </div>
      </div>
    </div>
    <ToastContainer />
  </div>
</template>

<script>
import { Head } from '@inertiajs/vue3';
import DropzoneUpload from '@/Components/DropzoneUpload.vue';
import CompressionSettings from '@/Components/CompressionSettings.vue';
import ToastContainer from '@/Components/ToastContainer.vue';

export default {
  components: { Head, DropzoneUpload, CompressionSettings, ToastContainer },
  props: { capabilities: Object },
  data() {
    return { settings: { format: 'original', quality: 80, resize_mode: 'keep' }, uploading: false };
  },
  methods: {
    async startSession(files) {
      this.uploading = true;
      try {
        const create = await window.axios.post(route('sessions.store'), { settings: this.settings }, { headers: { Accept: 'application/json' } });
        const sessionId = create.data.id;
        const form = new FormData();
        files.forEach((file) => form.append('files[]', file));
        await window.axios.post(route('files.store', sessionId), form);
        window.location.href = route('sessions.show', sessionId);
      } catch (error) {
        window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Could not start optimization session.', type: 'error' } }));
      } finally {
        this.uploading = false;
      }
    },
  },
};
</script>
