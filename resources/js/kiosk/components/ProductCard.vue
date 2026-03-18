<template>
  <div
    @click="$emit('add', product)"
    class="relative flex flex-col bg-gray-800 rounded-2xl overflow-hidden cursor-pointer hover:ring-2 hover:ring-orange-500 active:scale-95 transition-all shadow-lg"
    :class="{ 'opacity-50 cursor-not-allowed': !product.is_available }"
  >
    <div class="aspect-square bg-gray-700 overflow-hidden">
      <img
        v-if="product.image_path"
        :src="`/storage/${product.image_path}`"
        :alt="product.name"
        class="w-full h-full object-cover"
      />
      <div v-else class="w-full h-full flex items-center justify-center text-5xl">🍔</div>
    </div>

    <div class="p-4 flex flex-col flex-1">
      <h3 class="font-bold text-lg text-white leading-tight">{{ product.name }}</h3>
      <p v-if="product.description" class="text-gray-400 text-sm mt-1 line-clamp-2">{{ product.description }}</p>
      <div class="mt-auto pt-3 flex items-center justify-between">
        <span class="text-2xl font-bold text-orange-400">{{ formatPrice(product.price) }}</span>
        <span class="text-gray-400 text-sm">~{{ product.preparation_time }}min</span>
      </div>
    </div>

    <div v-if="quantity > 0" class="absolute top-3 right-3 w-9 h-9 rounded-full bg-orange-500 flex items-center justify-center font-bold text-white text-sm shadow-lg">
      {{ quantity }}
    </div>

    <div v-if="!product.is_available" class="absolute inset-0 flex items-center justify-center bg-black/50">
      <span class="bg-red-600 text-white px-4 py-2 rounded-full font-bold">Indisponível</span>
    </div>
  </div>
</template>

<script setup>
const props = defineProps({
    product: { type: Object, required: true },
    quantity: { type: Number, default: 0 },
});
defineEmits(['add']);

function formatPrice(value) {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
}
</script>
