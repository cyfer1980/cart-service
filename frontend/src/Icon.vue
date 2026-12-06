<script setup lang="ts">
defineProps<{ name: string }>();
</script>

<template>
    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <template v-if="name === 'whey'">
            <path d="M8 7.2c0-1.4 1.8-2.4 4-2.4s4 1 4 2.4" />
            <path d="M8 7.2v9.6c0 1.4 1.8 2.4 4 2.4s4-1 4-2.4V7.2" />
            <path d="M8 11.2c0 1.2 1.8 2 4 2s4-.8 4-2" />
        </template>
        <template v-else-if="name === 'creatine'">
            <path d="M9 8.5V7a1.5 1.5 0 0 1 1.5-1.5h3A1.5 1.5 0 0 1 15 7v1.5" />
            <rect x="7.5" y="8.5" width="9" height="10" rx="2" />
            <path d="M12 11.5v4M10.2 13.5h3.6" />
        </template>
        <template v-else-if="name === 'shaker'">
            <path d="M9.2 8h5.6l-.7 10.4a1.8 1.8 0 0 1-1.8 1.6h-.8a1.8 1.8 0 0 1-1.8-1.6L9.2 8z" />
            <path d="M9.6 8V6.4A1.4 1.4 0 0 1 11 5h2a1.4 1.4 0 0 1 1.4 1.4V8" />
            <path d="M10.2 12.2h3.6" />
        </template>
        <template v-else-if="name === 'tee'">
            <path d="M9.2 6.4 7.2 5 4.5 7.4 6.4 9.2 7.6 8.2V19h8.8V8.2l1.2 1 1.9-1.8L16.8 5l-2 1.4a3.6 3.6 0 0 1-5.6 0z" />
        </template>
        <template v-else-if="name === 'bar'">
            <rect x="3.5" y="8" width="17" height="8" rx="2.4" />
            <path d="M8 8v8M16 8v8" />
        </template>
        <template v-else-if="name === 'bag'">
            <path d="M7 10h10a2 2 0 0 1 2 2v5.5a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V12a2 2 0 0 1 2-2z" />
            <path d="M9 10V8.2a3 3 0 0 1 6 0V10" />
            <path d="M5 14h14" />
        </template>
        <template v-else-if="name === 'cart'">
            <circle cx="9" cy="19" r="1.3" />
            <circle cx="17" cy="19" r="1.3" />
            <path d="M4 5.5h2.2l1.5 9a1.6 1.6 0 0 0 1.6 1.3H17a1.6 1.6 0 0 0 1.5-1.2L20 8.2H7.2" />
        </template>
        <template v-else-if="name === 'catalog'">
            <rect x="4" y="4" width="7" height="7" rx="1.5" />
            <rect x="13" y="4" width="7" height="7" rx="1.5" />
            <rect x="4" y="13" width="7" height="7" rx="1.5" />
            <rect x="13" y="13" width="7" height="7" rx="1.5" />
        </template>
        <template v-else-if="name === 'user'">
            <circle cx="12" cy="8" r="3" />
            <path d="M5.5 19a6.5 6.5 0 0 1 13 0" />
        </template>
        <template v-else-if="name === 'ticket'">
            <path d="M4.5 8.2A1.5 1.5 0 0 1 6 6.7h12a1.5 1.5 0 0 1 1.5 1.5v1.3a1.8 1.8 0 0 0 0 3.4v1.4A1.5 1.5 0 0 1 18 16.3H6a1.5 1.5 0 0 1-1.5-1.5v-1.4a1.8 1.8 0 0 0 0-3.4z" />
            <path d="M12 6.7v9.6" />
        </template>
        <template v-else-if="name === 'truck'">
            <path d="M3.5 7.5h10.2v8.2H3.5z" />
            <path d="M13.7 10.4h3.6l2.7 2.8v2.5h-6.3" />
            <circle cx="7.2" cy="17.4" r="1.4" />
            <circle cx="16.6" cy="17.4" r="1.4" />
        </template>
        <template v-else-if="name === 'bolt'">
            <path d="M13 3.5 6.2 13h4.6l-.8 7.5L17.8 11h-4.7z" />
        </template>
        <template v-else-if="name === 'gift'">
            <rect x="4" y="10" width="16" height="9" rx="1.6" />
            <path d="M4 14h16M12 10v9" />
            <path d="M12 10c-1.6-3.2-5.4-2.4-4.2-.8S11 9.2 12 10c1-0.8 3.6-2.2 4.6-.8S13.6 6.8 12 10" />
        </template>
        <template v-else-if="name === 'receipt'">
            <path d="M7 4.5h10.2v15l-1.8-1.1-1.7 1.1-1.7-1.1-1.7 1.1-1.7-1.1L7 19.5z" />
            <path d="M9.2 8.5h5.6M9.2 12h5.6M9.2 15.5h3.2" />
        </template>
        <template v-else-if="name === 'card'">
            <rect x="3.5" y="6" width="17" height="12" rx="2" />
            <path d="M3.5 10h17" />
            <path d="M7 14.5h4" />
        </template>
        <template v-else-if="name === 'trash'">
            <path d="M5 7.5h14" />
            <path d="M9.2 7.5V6.2A1.2 1.2 0 0 1 10.4 5h3.2a1.2 1.2 0 0 1 1.2 1.2v1.3" />
            <path d="M7.2 7.5l.7 11a1.4 1.4 0 0 0 1.4 1.3h5.4a1.4 1.4 0 0 0 1.4-1.3l.7-11" />
        </template>
        <template v-else-if="name === 'plus'">
            <path d="M12 5v14M5 12h14" />
        </template>
        <template v-else-if="name === 'minus'">
            <path d="M5 12h14" />
        </template>
        <template v-else-if="name === 'runner'">
            <circle cx="15" cy="5.2" r="1.6" />
            <path d="M8 20.5 11.2 14l2.2 1.6 1.8-2.2" />
            <path d="M10.2 11.2 13 9.2l2.4 1.2 2.8-1" />
            <path d="M7.2 14.8 10.6 13" />
        </template>
    </svg>
</template>
