<template>
    <Head title="Session Dashboard" />
    <ToastContainer />

    <div class="min-h-screen bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900">Session Dashboard</h1>
                <a :href="route('home')" class="text-blue-600 hover:text-blue-900">Start New</a>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 mb-8">
                <div class="flex justify-between">
                   <div>
                       <p class="text-sm text-gray-500">Session ID</p>
                       <p class="font-mono text-sm">{{ session.id }}</p>
                   </div>
                </div>
            </div>

            <!-- Comparison Preview -->
            <div v-if="selectedFile && selectedFile.status === 'done'" class="mb-8 bg-white p-4 rounded-lg shadow transition-all duration-500 ease-in-out">
                 <h3 class="text-lg font-medium text-gray-900 mb-4">Preview: {{ selectedFile.original_name }}</h3>
                 <BeforeAfterSlider
                     :beforeSrc="route('files.original', selectedFile.id)"
                     :afterSrc="route('files.download', selectedFile.id)"
                 />
                 <div class="mt-2 text-center text-sm text-gray-500">
                     Use slider to compare Original vs Optimized
                 </div>
            </div>

            <!-- Upload More -->
            <div class="mb-8">
                 <button @click="showUpload = !showUpload" class="text-sm text-blue-600 underline">Upload more files</button>
                 <div v-if="showUpload" class="mt-4">
                     <DropzoneUpload @files-selected="handleMoreFiles" :disabled="uploading" />
                     <p v-if="uploading" class="mt-2 text-sm text-gray-500">Uploading...</p>
                 </div>
            </div>

            <div class="flex justify-end mb-4">
                 <a v-if="hasDoneFiles" :href="route('sessions.download-all', session.id)" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 transition-colors duration-150">
                    Download All (ZIP)
                 </a>
            </div>

            <FileQueueList
                :files="files"
                :selectedId="selectedFile ? selectedFile.id : null"
                @select="selectFile"
                @retry="retryFile"
                @delete="deleteFile"
            />
        </div>
    </div>
</template>

<script>
import { Head, router } from '@inertiajs/vue3';
import FileQueueList from '@/Components/FileQueueList.vue';
import DropzoneUpload from '@/Components/DropzoneUpload.vue';
import BeforeAfterSlider from '@/Components/BeforeAfterSlider.vue';
import ToastContainer from '@/Components/ToastContainer.vue';

export default {
    components: { Head, FileQueueList, DropzoneUpload, BeforeAfterSlider, ToastContainer },
    props: {
        session: Object,
    },
    data() {
        return {
            files: this.session.assets,
            polling: null,
            showUpload: false,
            uploading: false,
            selectedId: null,
        }
    },
    computed: {
        hasDoneFiles() {
            return this.files.some(f => f.status === 'done');
        },
        selectedFile() {
            if (this.selectedId) {
                return this.files.find(f => f.id === this.selectedId);
            }
            // Default to first done file
            return this.files.find(f => f.status === 'done');
        }
    },
    mounted() {
        this.startPolling();
        this.saveToHistory();
    },
    beforeUnmount() {
        this.stopPolling();
    },
    methods: {
        saveToHistory() {
            const sessions = JSON.parse(localStorage.getItem('compressor_sessions') || '[]');
            if (!sessions.find(s => s.id === this.session.id)) {
                sessions.push({
                    id: this.session.id,
                    created_at: this.session.created_at,
                    assets_count: this.files.length
                });
                if (sessions.length > 30) sessions.shift();
                localStorage.setItem('compressor_sessions', JSON.stringify(sessions));
            }
        },
        startPolling() {
            this.polling = setInterval(() => {
                this.fetchStatus();
            }, 2000);
        },
        stopPolling() {
            clearInterval(this.polling);
        },
        async fetchStatus() {
            try {
                const response = await window.axios.get(route('sessions.status', this.session.id));
                this.files = response.data.assets;

                // If currently selected file disappears (deleted), deselect
                if (this.selectedId && !this.files.find(f => f.id === this.selectedId)) {
                    this.selectedId = null;
                }
            } catch (error) {
                console.error("Polling error", error);
            }
        },
        async handleMoreFiles(files) {
            this.uploading = true;
            const formData = new FormData();
            files.forEach(file => {
                 formData.append('files[]', file);
            });

            try {
                await window.axios.post(route('files.store', this.session.id), formData);
                this.uploading = false;
                this.showUpload = false;
                this.fetchStatus();
                window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Files uploaded!', type: 'success' } }));
            } catch (e) {
                this.uploading = false;
                window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Upload failed.', type: 'error' } }));
            }
        },
        retryFile(id) {
            router.post(route('files.retry', id), {}, {
                preserveScroll: true,
                onSuccess: () => this.fetchStatus()
            });
        },
        deleteFile(id) {
            if(!confirm('Are you sure?')) return;
            router.delete(route('files.destroy', id), {
                preserveScroll: true,
                onSuccess: () => {
                    this.fetchStatus();
                    window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'File deleted.', type: 'success' } }));
                }
            });
        },
        selectFile(id) {
            this.selectedId = id;
        }
    }
}
</script>
