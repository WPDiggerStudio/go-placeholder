<template>
    <Head title="History" />

    <div class="min-h-screen bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-bold text-gray-900 mb-8">History</h1>

            <div class="bg-white shadow overflow-hidden sm:rounded-md">
                <ul role="list" class="divide-y divide-gray-200">
                    <li v-for="session in allSessions" :key="session.id">
                        <a :href="route('sessions.show', session.id)" class="block hover:bg-gray-50">
                            <div class="px-4 py-4 sm:px-6">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-medium text-blue-600 truncate">
                                        Session {{ session.id }}
                                    </p>
                                    <div class="ml-2 flex-shrink-0 flex">
                                        <p class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            {{ session.assets_count !== undefined ? session.assets_count : 'Unknown' }} files
                                        </p>
                                    </div>
                                </div>
                                <div class="mt-2 sm:flex sm:justify-between">
                                    <div class="sm:flex">
                                        <p class="flex items-center text-sm text-gray-500">
                                            {{ new Date(session.created_at).toLocaleString() }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </li>
                    <li v-if="allSessions.length === 0" class="px-4 py-12 text-center text-gray-500">
                        No history found.
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<script>
import { Head } from '@inertiajs/vue3';

export default {
    components: { Head },
    props: {
        sessions: Array, // From backend (Auth users)
    },
    data() {
        return {
            guestSessions: [],
        };
    },
    computed: {
        allSessions() {
            // If props.sessions is populated (Auth), use it.
            // Else use guestSessions from local storage.
            if (this.sessions && this.sessions.length > 0) {
                return this.sessions;
            }
            return this.guestSessions;
        }
    },
    mounted() {
        if ((!this.sessions || this.sessions.length === 0)) {
            // Load from local storage
            const stored = JSON.parse(localStorage.getItem('compressor_sessions') || '[]');
            this.guestSessions = stored.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
        }
    }
};
</script>
