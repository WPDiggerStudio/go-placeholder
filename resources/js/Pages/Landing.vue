<template>
    <Head title="CompressorForge Pro" />

    <div class="min-h-screen bg-gray-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-4xl">
            <h2 class="mt-6 text-center text-3xl font-extrabold text-gray-900">
                CompressorForge Pro
            </h2>
            <p class="mt-2 text-center text-sm text-gray-600">
                High-end image optimization. Drag, drop, done.
            </p>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-4xl">
            <div class="bg-white py-8 px-4 shadow sm:rounded-lg sm:px-10 space-y-6">

                <CompressionSettings
                    v-model="settings"
                    :capabilities="capabilities"
                />

                <DropzoneUpload
                    @files-selected="handleFiles"
                    :disabled="uploading"
                />

                <div v-if="uploading" class="text-center text-blue-600">
                    <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-blue-600 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Starting session...
                </div>

            </div>
        </div>
    </div>
</template>

<script>
import { Head, router } from '@inertiajs/vue3';
import CompressionSettings from '@/Components/CompressionSettings.vue';
import DropzoneUpload from '@/Components/DropzoneUpload.vue';

export default {
    components: {
        Head,
        CompressionSettings,
        DropzoneUpload,
    },
    props: {
        capabilities: Object,
    },
    data() {
        return {
            settings: {
                format: 'original',
                quality: 80,
            },
            uploading: false,
        };
    },
    methods: {
        async handleFiles(files) {
            this.uploading = true;
            try {
                 // 1. Create Session
                 const response = await window.axios.post(route('sessions.store'), {
                     settings: this.settings,
                 }, {
                     headers: { 'Accept': 'application/json' }
                 });

                 const sessionId = response.data.id;

                 // 2. Upload Files
                 const formData = new FormData();
                 files.forEach(file => {
                     formData.append('files[]', file);
                 });

                 await window.axios.post(route('files.store', sessionId), formData, {
                     headers: {
                         'Content-Type': 'multipart/form-data'
                     }
                 });

                 // 3. Visit Session
                 router.visit(route('sessions.show', sessionId));

             } catch (error) {
                 console.error(error);
                 this.uploading = false;
                 alert('Error starting session. Check console.');
             }
        }
    }
};
</script>
