<script setup lang="ts">
import UserBookingForm from '@/components/organisms/UserBookingForm.vue';
import type { BookingRoom } from '@/types/room';

defineProps<{ rooms: BookingRoom[] }>();
</script>

<template>
    <UserBookingForm :rooms="rooms" />
</template>
