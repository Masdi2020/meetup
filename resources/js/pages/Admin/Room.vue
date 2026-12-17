<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { ActionIconButton, AddButton } from '@/components/atoms';
import RoomStatusSwitch from '@/components/atoms/RoomStatusSwitch.vue';
import { PageHeader, StatCard } from '@/components/molecules';
import {
    AdminSearchPanel,
    AppModal,
    DetailModal,
} from '@/components/organisms';
import RoomForm from '@/components/organisms/RoomForm.vue';
import { useAdminFilters } from '@/composables/admin/useAdminFilters';
import { useModalManager } from '@/composables/useModal';
import {
    index,
    toggleAvailability as toggleRoomAvailability,
} from '@/routes/admin/rooms';
import type { AdminRoom as Room, FacilityOption } from '@/types/admin';
const props = defineProps<{
    rooms: Room[];
    facilities?: FacilityOption[];
    filters: {
        search: string;
    };
}>();

const search = ref(props.filters.search ?? '');
const showDetailModal = computed(() => isModalOpen('detail'));
const { openModal, closeModal, isModalOpen } = useModalManager<
    'detail' | 'form'
>();
const showFormModal = computed(() => isModalOpen('form'));
const editingCardId = ref<number | null>(null);
const selectedRoom = ref<Room | null>(null);
const updatingStatus = ref(false);

const rooms = computed(() => props.rooms);
const { applyFilters, resetFilters } = useAdminFilters(index.url(), {
    debouncedSources: [search],
    query: () => ({ search: search.value }),
    reset: () => {
        search.value = '';
    },
});

const hasEditingCard = computed(() =>
    rooms.value.some((room) => room.id === editingCardId.value),
);

const totalCapacity = computed(() =>
    rooms.value.reduce((total, room) => total + room.capacity, 0),
);

function openCreateModal() {
    selectedRoom.value = null;
    openModal('form');
}

function openEditModal(room: Room) {
    selectedRoom.value = room;
    openModal('form');
}

function closeFormModal() {
    closeModal();
    selectedRoom.value = null;
}

function openDetailModal(room: Room) {
    selectedRoom.value = room;
    openModal('detail');
}

function closeDetailModal() {
    closeModal();
    selectedRoom.value = null;
}

function toggleAvailability(room: Room) {
    if (updatingStatus.value) {
        return;
    }

    updatingStatus.value = true;
    router.patch(
        toggleRoomAvailability.url(room.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                updatingStatus.value = false;
            },
        },
    );
}
</script>

<template>
    <div class="app-page">
        <PageHeader
            title="Ruangan"
            description="Kelola seluruh ruangan yang tersedia."
        >
            <AddButton label="Ruangan" @click="openCreateModal" />
        </PageHeader>

        <div class="stats-grid">
            <StatCard label="Total Ruangan" :value="rooms.length" />
            <StatCard label="Total Kapasitas" :value="totalCapacity" />
        </div>
        <AdminSearchPanel
            v-model="search"
            placeholder="Cari ruangan..."
            @search="applyFilters"
            @reset="resetFilters"
        />

        <ul v-if="rooms.length" class="grid gap-3 md:hidden">
            <li
                v-for="room in rooms"
                :key="room.id"
                class="ui-card min-w-0 px-3 py-2"
            >
                <RoomForm
                    v-if="editingCardId === room.id"
                    compact
                    :room="room"
                    :facilities="facilities ?? []"
                    @close="editingCardId = null"
                />
                <template v-else>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="font-semibold wrap-anywhere">
                                {{ room.name }}
                            </h2>
                            <p
                                class="mt-1 text-sm wrap-anywhere text-slate-600"
                            >
                                {{ room.location }} · {{ room.capacity }} orang
                            </p>
                        </div>
                        <ActionIconButton
                            action="edit"
                            :label="`Edit ${room.name}`"
                            :disabled="hasEditingCard || updatingStatus"
                            @click="editingCardId = room.id"
                        />
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <p
                            class="min-w-0 flex-1 text-xs leading-relaxed wrap-anywhere text-slate-600"
                        >
                            <span class="sr-only">Fasilitas: </span
                            >{{
                                room.facilities.join(', ') ||
                                'Belum ada fasilitas'
                            }}
                        </p>
                        <RoomStatusSwitch
                            :active="room.is_available"
                            :room-name="room.name"
                            :disabled="updatingStatus"
                            @click="toggleAvailability(room)"
                        />
                    </div>
                </template>
            </li>
        </ul>
        <p v-if="!rooms.length" class="ui-card empty-state" role="status">
            {{
                search
                    ? 'Ruangan tidak ditemukan. Coba nama lain.'
                    : 'Belum ada ruangan. Gunakan tombol tambah untuk membuat ruangan pertama.'
            }}
        </p>
        <div v-else class="ui-card hidden overflow-x-auto md:block">
            <table class="w-full min-w-[900px]">
                <thead class="bg-gray-100">
                    <tr class="text-left text-sm">
                        <th class="px-5 py-4">Nama</th>
                        <th class="px-5 py-4">Lokasi</th>
                        <th class="px-5 py-4">Kapasitas</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4">Fasilitas</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <tr
                        v-for="room in rooms"
                        :key="room.id"
                        class="border-t hover:bg-gray-50"
                    >
                        <td class="px-5 py-4 font-medium">
                            {{ room.name }}
                        </td>

                        <td class="px-5 py-4">
                            {{ room.location }}
                        </td>

                        <td class="px-5 py-4">{{ room.capacity }} Orang</td>

                        <td class="px-5 py-4">
                            <RoomStatusSwitch
                                :active="room.is_available"
                                :room-name="room.name"
                                :disabled="updatingStatus"
                                @click="toggleAvailability(room)"
                            />
                        </td>

                        <td class="px-5 py-4">
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="facility in room.facilities"
                                    :key="facility"
                                    class="rounded-full bg-blue-100 px-2 py-1 text-xs text-blue-700"
                                >
                                    {{ facility }}
                                </span>
                            </div>
                        </td>

                        <td class="px-5 py-4">
                            <div class="flex justify-end gap-2">
                                <ActionIconButton
                                    action="detail"
                                    @click="openDetailModal(room)"
                                />

                                <ActionIconButton
                                    action="edit"
                                    @click="openEditModal(room)"
                                />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <DetailModal
            v-if="showDetailModal && selectedRoom"
            title="Detail Ruangan"
            max-width="xl"
            @close="closeDetailModal"
        >
            <div class="space-y-3 text-sm text-gray-700">
                <div>
                    <p class="font-semibold text-gray-500">Nama</p>
                    <p>{{ selectedRoom.name }}</p>
                </div>

                <div>
                    <p class="font-semibold text-gray-500">Lokasi</p>
                    <p>{{ selectedRoom.location }}</p>
                </div>

                <div>
                    <p class="font-semibold text-gray-500">Kapasitas</p>
                    <p>{{ selectedRoom.capacity }} orang</p>
                </div>

                <div>
                    <p class="font-semibold text-gray-500">Status</p>
                    <p>
                        <span
                            :class="
                                selectedRoom.is_available
                                    ? 'bg-emerald-100 text-emerald-700'
                                    : 'bg-gray-200 text-gray-700'
                            "
                            class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold"
                        >
                            {{
                                selectedRoom.is_available ? 'Aktif' : 'Nonaktif'
                            }}
                        </span>
                    </p>
                </div>

                <div>
                    <p class="font-semibold text-gray-500">Fasilitas</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <span
                            v-for="facility in selectedRoom.facilities"
                            :key="facility"
                            class="rounded-full bg-blue-100 px-2 py-1 text-xs text-blue-700"
                        >
                            {{ facility }}
                        </span>
                    </div>
                </div>
            </div>
        </DetailModal>

        <AppModal
            v-if="showFormModal"
            :title="selectedRoom ? 'Edit Ruangan' : 'Tambah Ruangan'"
            max-width="xl"
            @close="closeFormModal"
        >
            <RoomForm
                :room="selectedRoom"
                :facilities="facilities ?? []"
                @close="closeFormModal"
            />
        </AppModal>
    </div>
</template>
