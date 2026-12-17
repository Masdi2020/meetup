<script setup lang="ts">
import { computed, ref } from 'vue';
import { ActionIconButton, AppSelect } from '@/components/atoms';
import { PageHeader, PagePagination, StatCard } from '@/components/molecules';
import { AdminSearchPanel, DetailModal } from '@/components/organisms';
import { useAdminFilters } from '@/composables/admin/useAdminFilters';
import { useModalManager } from '@/composables/useModal';
import { index } from '@/routes/admin/audits';
import type {
    AuditLog as Audit,
    AuditStats as Stats,
    PaginatedAudits,
} from '@/types/admin';

const props = defineProps<{
    audits: PaginatedAudits;
    stats: Stats;
    filters: {
        search: string;
        role: string;
    };
}>();

const search = ref(props.filters.search);
const roleFilter = ref(props.filters.role);
const { applyFilters, resetFilters, goToPage, loading } = useAdminFilters(
    index.url(),
    {
        debouncedSources: [search],
        instantSources: [roleFilter],
        query: () => ({ search: search.value, role: roleFilter.value }),
        reset: () => {
            search.value = '';
            roleFilter.value = '';
        },
    },
);

const selectedAudit = ref<Audit | null>(null);
const { openModal, closeModal, isModalOpen } = useModalManager<'detail'>();
const showDetail = computed(() => isModalOpen('detail'));

const filteredCount = computed(() => props.audits.total);

function showAuditDetail(audit: Audit) {
    selectedAudit.value = audit;
    openModal('detail');
}

function closeDetail() {
    closeModal();
    selectedAudit.value = null;
}

function formatDate(date: string) {
    return new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(date));
}

function formatRole(role?: string | null) {
    if (!role) {
        return '-';
    }

    if (role === 'super_admin') {
        return 'Super Admin';
    }

    return role.charAt(0).toUpperCase() + role.slice(1);
}

function badge(role?: string | null) {
    return role === 'admin' || role === 'super_admin'
        ? 'bg-indigo-100 text-indigo-700'
        : 'bg-green-100 text-green-700';
}

function formatEntity(entityType?: string | null) {
    if (!entityType) {
        return '-';
    }

    const parts = entityType.split('\\');

    return parts[parts.length - 1];
}

function formatValue(value: unknown) {
    if (value === null || value === undefined) {
        return '-';
    }

    if (typeof value === 'object') {
        return JSON.stringify(value, null, 2);
    }

    return String(value);
}
</script>

<template>
    <div class="app-page">
        <!-- Header -->
        <PageHeader
            title="Audit Log"
            description="Riwayat seluruh aktivitas pada sistem."
        />

        <!-- Statistics -->
        <div class="stats-grid">
            <StatCard label="Total Aktivitas" :value="props.stats.total" />
            <StatCard label="Hari Ini" :value="props.stats.today" tone="info" />
            <StatCard
                label="Aktivitas Admin"
                :value="props.stats.admin"
                tone="indigo"
            />
            <StatCard
                label="Aktivitas User"
                :value="props.stats.user"
                tone="success"
            />
        </div>

        <!-- Filter -->
        <AdminSearchPanel
            v-model="search"
            placeholder="Cari aktivitas atau nama pengguna..."
            :filter-columns="1"
            :filters-active="Boolean(roleFilter)"
            @search="applyFilters"
            @reset="resetFilters"
        >
            <template #filters>
                <AppSelect
                    v-model="roleFilter"
                    aria-label="Filter peran pengguna"
                    class="rounded-lg border px-4 py-2"
                >
                    <option value="">Semua peran</option>

                    <option value="super_admin">Super Admin</option>
                    <option value="admin">Admin</option>

                    <option value="user">User</option>
                </AppSelect>
            </template>

            <template #footer>
                <div class="text-sm text-gray-500">
                    Menampilkan {{ props.audits.data.length }} dari
                    {{ filteredCount }} aktivitas
                </div>
            </template>
        </AdminSearchPanel>

        <!-- Table -->
        <div class="ui-card">
            <p v-if="!audits.data.length" class="empty-state" role="status">
                {{
                    search || roleFilter
                        ? 'Tidak ada aktivitas yang cocok. Ubah pencarian atau filter peran.'
                        : 'Belum ada aktivitas yang tercatat.'
                }}
            </p>
            <div v-else class="overflow-x-auto">
                <table class="w-full min-w-[900px]">
                    <thead class="bg-gray-100">
                        <tr class="text-left text-sm">
                            <th class="px-5 py-4">Waktu</th>

                            <th class="px-5 py-4">Pengguna</th>

                            <th class="px-5 py-4">Aktivitas</th>

                            <th class="px-5 py-4">IP</th>

                            <th class="px-5 py-4 text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr
                            v-for="audit in props.audits.data"
                            :key="audit.id"
                            class="border-t hover:bg-gray-50"
                        >
                            <!-- Waktu -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                {{ formatDate(audit.created_at) }}
                            </td>

                            <!-- User -->
                            <td class="px-5 py-4">
                                <div>
                                    <div class="font-medium">
                                        {{ audit.user?.name ?? '-' }}
                                    </div>

                                    <span
                                        v-if="audit.user"
                                        :class="badge(audit.user.role)"
                                        class="rounded-full px-2 py-1 text-xs font-semibold"
                                    >
                                        {{ formatRole(audit.user.role) }}
                                    </span>
                                </div>
                            </td>

                            <!-- Activity -->
                            <td class="px-5 py-4">
                                <div class="font-medium">
                                    {{ audit.action }}
                                </div>

                                <div
                                    v-if="audit.comment"
                                    class="text-sm text-gray-500"
                                >
                                    {{ audit.comment }}
                                </div>

                                <div
                                    v-if="audit.entity_type"
                                    class="mt-1 text-xs text-gray-400"
                                >
                                    {{ formatEntity(audit.entity_type) }}
                                    #{{ audit.entity_id }}
                                </div>
                            </td>

                            <!-- IP -->
                            <td class="px-5 py-4">
                                {{ audit.ip_address ?? '-' }}
                            </td>

                            <!-- Action -->
                            <td class="px-5 py-4">
                                <div class="flex justify-end">
                                    <ActionIconButton
                                        action="detail"
                                        @click="showAuditDetail(audit)"
                                    />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <PagePagination
                label="Halaman audit"
                :current-page="audits.current_page"
                :last-page="audits.last_page"
                :total="audits.total"
                :from="audits.from"
                :to="audits.to"
                :loading="loading"
                @navigate="goToPage"
            />
        </div>

        <DetailModal
            v-if="showDetail && selectedAudit"
            :title="`Detail Audit #${selectedAudit.id}`"
            max-width="3xl"
            @close="closeDetail"
        >
            <p class="mb-5 text-sm text-gray-500">
                {{ formatDate(selectedAudit.created_at) }}
            </p>
            <div class="space-y-5">
                <div class="grid gap-field md:grid-cols-2">
                    <div>
                        <p class="text-sm text-gray-500">Pengguna</p>

                        <p class="font-medium">
                            {{ selectedAudit.user?.name ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Role</p>

                        <p class="font-medium">
                            {{ formatRole(selectedAudit.user?.role ?? null) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Aktivitas</p>

                        <p class="font-medium">
                            {{ selectedAudit.action }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">IP Address</p>

                        <p class="font-medium">
                            {{ selectedAudit.ip_address ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Entity</p>

                        <p class="font-medium">
                            {{ formatEntity(selectedAudit.entity_type) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Entity ID</p>

                        <p class="font-medium">
                            {{ selectedAudit.entity_id ?? '-' }}
                        </p>
                    </div>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Komentar</p>

                    <p class="mt-1">
                        {{ selectedAudit.comment ?? '-' }}
                    </p>
                </div>

                <!-- Old Values -->
                <div>
                    <p class="mb-2 text-sm font-medium text-gray-500">
                        Data Sebelum
                    </p>

                    <pre
                        class="overflow-x-auto rounded-lg bg-gray-100 p-4 text-sm"
                        >{{ formatValue(selectedAudit.old_values) }}</pre>
                </div>

                <!-- New Values -->
                <div>
                    <p class="mb-2 text-sm font-medium text-gray-500">
                        Data Sesudah
                    </p>

                    <pre
                        class="overflow-x-auto rounded-lg bg-gray-100 p-4 text-sm"
                        >{{ formatValue(selectedAudit.new_values) }}</pre>
                </div>
            </div>
        </DetailModal>
    </div>
</template>
