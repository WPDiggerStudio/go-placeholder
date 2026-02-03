<template>
  <div class="mt-8">
    <div class="flex justify-between items-center mb-4">
      <h3 class="text-lg font-medium text-gray-900">Files</h3>
    </div>

    <div class="bg-white shadow overflow-hidden sm:rounded-md">
      <ul role="list" class="divide-y divide-gray-200">
        <li
            v-for="file in files"
            :key="file.id"
            class="hover:bg-gray-50 cursor-pointer transition-colors duration-150"
            :class="{ 'bg-blue-50': selectedId === file.id }"
            @click="$emit('select', file.id)"
        >
          <div class="px-4 py-4 sm:px-6">
             <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-blue-600 truncate">{{ file.original_name }}</p>
                <div class="ml-2 flex-shrink-0 flex">
                   <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full"
                         :class="{
                           'bg-yellow-100 text-yellow-800': file.status === 'queued' || file.status === 'processing',
                           'bg-green-100 text-green-800': file.status === 'done',
                           'bg-red-100 text-red-800': file.status === 'failed',
                         }">
                     {{ file.status }}
                   </span>
                </div>
             </div>
             <div class="mt-2 sm:flex sm:justify-between">
                <div class="sm:flex">
                  <p class="flex items-center text-sm text-gray-500">
                     {{ formatBytes(file.original_size) }}
                     <span v-if="file.output_size" class="mx-1">→</span>
                     <span v-if="file.output_size">{{ formatBytes(file.output_size) }}</span>
                  </p>
                  <p class="mt-2 flex items-center text-sm text-gray-500 sm:mt-0 sm:ml-6" v-if="file.savings_percent !== null">
                    Savings: {{ file.savings_percent }}%
                  </p>
                </div>

                <div class="mt-2 flex items-center text-sm sm:mt-0">
                    <a v-if="file.status === 'done'" :href="route('files.download', file.id)" @click.stop class="text-blue-600 hover:text-blue-900 mr-4 font-medium">Download</a>
                    <button v-if="file.status === 'failed'" @click.stop="$emit('retry', file.id)" class="text-blue-600 hover:text-blue-900 mr-4 cursor-pointer">Retry</button>
                    <button @click.stop="$emit('delete', file.id)" class="text-red-600 hover:text-red-900 cursor-pointer">Delete</button>
                </div>
             </div>
             <div v-if="file.error_message" class="mt-2 text-xs text-red-500">
                 {{ file.error_message }}
             </div>
          </div>
        </li>
        <li v-if="files.length === 0" class="px-4 py-12 text-center text-gray-500">
            No files in session.
        </li>
      </ul>
    </div>
  </div>
</template>

<script>
export default {
    props: {
        files: Array,
        selectedId: [String, Number],
    },
    methods: {
        formatBytes(bytes, decimals = 2) {
            if (!+bytes) return '0 Bytes';
            const k = 1024;
            const dm = decimals < 0 ? 0 : decimals;
            const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return `${parseFloat((bytes / Math.pow(k, i)).toFixed(dm))} ${sizes[i]}`;
        }
    }
}
</script>
