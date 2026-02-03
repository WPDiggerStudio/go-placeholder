<template>
  <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-200">
    <h3 class="text-lg font-medium text-gray-900 mb-4">Compression Settings</h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- Output Format -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Output Format</label>
        <select
          :value="modelValue.format"
          @input="$emit('update:modelValue', { ...modelValue, format: $event.target.value })"
          class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md"
        >
          <option value="original">Keep Original</option>
          <option value="jpg">JPG</option>
          <option value="png">PNG</option>
          <option value="webp" v-if="capabilities.formats.webp">WEBP</option>
          <option value="avif" v-if="capabilities.formats.avif">AVIF</option>
        </select>
      </div>

      <!-- Quality/Preset (Simplified for MVP) -->
      <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Compression Level</label>
        <div class="flex items-center space-x-4 mt-2">
           <label class="inline-flex items-center">
             <input type="radio" class="form-radio" name="quality" value="60"
               :checked="modelValue.quality == 60"
               @change="$emit('update:modelValue', { ...modelValue, quality: 60 })">
             <span class="ml-2">High (Smaller)</span>
           </label>
           <label class="inline-flex items-center">
             <input type="radio" class="form-radio" name="quality" value="80"
               :checked="modelValue.quality == 80"
               @change="$emit('update:modelValue', { ...modelValue, quality: 80 })">
             <span class="ml-2">Balanced</span>
           </label>
           <label class="inline-flex items-center">
             <input type="radio" class="form-radio" name="quality" value="90"
               :checked="modelValue.quality == 90"
               @change="$emit('update:modelValue', { ...modelValue, quality: 90 })">
             <span class="ml-2">Low (Better Quality)</span>
           </label>
        </div>
      </div>

      <!-- Resize -->
      <div class="col-span-1 md:col-span-2 border-t border-gray-200 pt-4 mt-2">
          <label class="block text-sm font-medium text-gray-700 mb-2">Resize (Optional)</label>
          <div class="flex space-x-4">
              <div class="w-1/3">
                  <label class="block text-xs text-gray-500">Mode</label>
                  <select
                      :value="modelValue.resize_mode || 'keep'"
                      @input="$emit('update:modelValue', { ...modelValue, resize_mode: $event.target.value })"
                      class="mt-1 block w-full text-sm border-gray-300 rounded-md"
                  >
                      <option value="keep">No Resize</option>
                      <option value="fit">Fit Within</option>
                      <option value="crop">Cover (Crop)</option>
                      <option value="stretch">Exact (Stretch)</option>
                  </select>
              </div>
              <div class="w-1/3">
                  <label class="block text-xs text-gray-500">Width</label>
                  <input type="number"
                      :value="modelValue.width"
                      @input="$emit('update:modelValue', { ...modelValue, width: $event.target.value })"
                      class="mt-1 block w-full text-sm border-gray-300 rounded-md" placeholder="px">
              </div>
              <div class="w-1/3">
                  <label class="block text-xs text-gray-500">Height</label>
                  <input type="number"
                      :value="modelValue.height"
                      @input="$emit('update:modelValue', { ...modelValue, height: $event.target.value })"
                      class="mt-1 block w-full text-sm border-gray-300 rounded-md" placeholder="px">
              </div>
          </div>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  props: {
    modelValue: {
      type: Object,
      default: () => ({ format: 'original', quality: 80 }),
    },
    capabilities: {
      type: Object,
      required: true,
    }
  },
  emits: ['update:modelValue'],
};
</script>
