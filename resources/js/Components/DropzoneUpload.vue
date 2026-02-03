<template>
  <div
    class="border-2 border-dashed rounded-lg p-12 text-center transition-colors duration-200 cursor-pointer focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
    :class="{
      'border-gray-300 bg-gray-50 hover:bg-gray-100': !isDragActive,
      'border-blue-500 bg-blue-50': isDragActive,
      'opacity-50 cursor-not-allowed': disabled
    }"
    @dragenter.prevent="isDragActive = true"
    @dragleave.prevent="isDragActive = false"
    @dragover.prevent="isDragActive = true"
    @drop.prevent="handleDrop"
    @click="triggerFileInput"
    @keydown.enter="triggerFileInput"
    @keydown.space="triggerFileInput"
    tabindex="0"
    role="button"
    aria-label="Upload images"
  >
    <input
      type="file"
      ref="fileInput"
      class="hidden"
      multiple
      accept="image/jpeg,image/png,image/webp,image/gif,image/avif"
      @change="handleFileSelect"
      :disabled="disabled"
    />

    <div class="pointer-events-none">
      <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
      </svg>
      <p class="mt-2 text-sm text-gray-600 font-medium">
        <span class="text-blue-600">Click to upload</span> or drag and drop
      </p>
      <p class="mt-1 text-xs text-gray-500">JPG, PNG, WEBP, AVIF, GIF up to 50MB</p>
    </div>
  </div>
</template>

<script>
export default {
  props: {
    disabled: Boolean,
  },
  data() {
    return {
      isDragActive: false,
    };
  },
  methods: {
    triggerFileInput() {
      if (!this.disabled) {
        this.$refs.fileInput.click();
      }
    },
    handleDrop(e) {
      this.isDragActive = false;
      if (this.disabled) return;
      const files = Array.from(e.dataTransfer.files);
      this.validateAndEmit(files);
    },
    handleFileSelect(e) {
      if (this.disabled) return;
      const files = Array.from(e.target.files);
      this.validateAndEmit(files);
      this.$refs.fileInput.value = null;
    },
    validateAndEmit(files) {
      const validFiles = files.filter(f => {
          if (f.size > 50 * 1024 * 1024) {
              window.dispatchEvent(new CustomEvent('toast', { detail: { message: `File ${f.name} is too large (>50MB)`, type: 'error' } }));
              return false;
          }
          return true;
      });

      if (validFiles.length > 0) {
        this.$emit('files-selected', validFiles);
      }
    }
  },
};
</script>
