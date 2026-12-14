<script setup>
import { onMounted, onUnmounted } from 'vue'

const props = defineProps({
    photo: Object,
    current: Number,
    total: Number
})

const emit = defineEmits(['close', 'next', 'prev'])

// Handle keyboard navigation
const handleKeydown = (e) => {
    switch(e.key) {
        case 'Escape':
            emit('close')
            break
        case 'ArrowLeft':
            emit('prev')
            break
        case 'ArrowRight':
            emit('next')
            break
    }
}

onMounted(() => {
    document.addEventListener('keydown', handleKeydown)
    document.body.style.overflow = 'hidden'
})

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown)
    document.body.style.overflow = ''
})
</script>

<template>
    <div
        class="fixed inset-0 z-50 bg-black bg-opacity-95 flex items-center justify-center"
        @click="emit('close')"
    >
        <!-- Close button -->
        <button
            @click="emit('close')"
            class="absolute top-4 right-4 p-2 text-white hover:bg-white hover:bg-opacity-20 rounded-full transition-colors z-10"
        >
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>

        <!-- Previous button -->
        <button
            v-if="current > 1"
            @click.stop="emit('prev')"
            class="absolute left-4 p-3 text-white hover:bg-white hover:bg-opacity-20 rounded-full transition-colors z-10"
        >
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
        </button>

        <!-- Next button -->
        <button
            v-if="current < total"
            @click.stop="emit('next')"
            class="absolute right-4 p-3 text-white hover:bg-white hover:bg-opacity-20 rounded-full transition-colors z-10"
        >
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
        </button>

        <!-- Image container -->
        <div class="max-w-7xl max-h-screen p-4" @click.stop>
            <img
                :src="photo.url"
                :alt="photo.caption || 'Photo'"
                class="max-w-full max-h-[80vh] object-contain mx-auto"
            />

            <!-- Photo info -->
            <div class="mt-4 text-center">
                <!-- Caption -->
                <p v-if="photo.caption" class="text-white text-lg mb-2">
                    {{ photo.caption }}
                </p>

                <!-- Counter -->
                <p class="text-gray-400 text-sm">
                    {{ current }} / {{ total }}
                </p>

                <!-- Dimensions -->
                <p class="text-gray-500 text-xs mt-1">
                    {{ photo.width }} × {{ photo.height }}
                </p>
            </div>
        </div>

        <!-- Download button -->
        <a
            :href="photo.url"
            :download="photo.original_name"
            class="absolute bottom-4 right-4 px-4 py-2 bg-white bg-opacity-20 text-white rounded-lg hover:bg-opacity-30 transition-colors"
            @click.stop
        >
            <svg class="w-5 h-5 inline mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
            </svg>
            Download
        </a>
    </div>
</template>
