<template>
  <div class="relative w-full h-64 md:h-96 overflow-hidden rounded-lg select-none bg-gray-100" ref="container">
    <!-- After Image (Optimized) - Background -->
    <img :src="afterSrc" class="absolute top-0 left-0 w-full h-full object-contain" alt="Optimized" />

    <!-- Before Image (Original) - Foreground, clipped -->
    <div class="absolute top-0 left-0 h-full overflow-hidden border-r-2 border-white" :style="{ width: sliderPosition + '%' }">
      <img :src="beforeSrc" class="absolute top-0 left-0 h-full object-contain max-w-none" :style="{ width: containerWidth + 'px' }" alt="Original" />
    </div>

    <!-- Slider Handle Visual -->
    <div class="absolute top-0 bottom-0 w-0" :style="{ left: sliderPosition + '%' }">
      <div class="absolute top-1/2 -mt-4 -ml-4 w-8 h-8 bg-white rounded-full shadow-lg flex items-center justify-center cursor-ew-resize z-20 pointer-events-none">
        <svg class="w-4 h-4 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /> <!-- Left arrowish -->
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19l7-7-7-7" /> <!-- Right arrowish -->
        </svg>
      </div>
    </div>

    <!-- Range Input Overlay (Interaction Layer) -->
    <input
      type="range"
      min="0"
      max="100"
      v-model="sliderPosition"
      class="absolute top-0 left-0 w-full h-full opacity-0 cursor-ew-resize z-30 m-0 p-0"
    />

    <!-- Labels -->
    <span class="absolute bottom-4 left-4 bg-black bg-opacity-50 text-white text-xs px-2 py-1 rounded z-20 pointer-events-none">Original</span>
    <span class="absolute bottom-4 right-4 bg-blue-600 bg-opacity-75 text-white text-xs px-2 py-1 rounded z-20 pointer-events-none">Optimized</span>
  </div>
</template>

<script>
export default {
  props: {
    beforeSrc: String,
    afterSrc: String,
  },
  data() {
    return {
      sliderPosition: 50,
      containerWidth: 0,
    };
  },
  mounted() {
    this.updateWidth();
    window.addEventListener('resize', this.updateWidth);
  },
  updated() {
      this.updateWidth(); // Update on re-render if prop changed
  },
  beforeUnmount() {
    window.removeEventListener('resize', this.updateWidth);
  },
  methods: {
    updateWidth() {
      if (this.$refs.container) {
        this.containerWidth = this.$refs.container.offsetWidth;
      }
    }
  }
};
</script>
