<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { FileText, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { ActionIconButton } from '@/components/atoms';
import BookingFilePicker from '@/components/molecules/BookingFilePicker.vue';
import ConfirmModal from '@/components/organisms/ConfirmModal.vue';
import type { BookingResultFile } from '@/types/booking';

const props = defineProps<{
    bookingId: number;
    routes: {
        documentation: (booking: number) => string;
        meetingMinutes: (booking: number) => string;
        show: (params: { booking: number; attachment: number }) => string;
        destroy: (params: { booking: number; attachment: number }) => string;
    };
    documentations: BookingResultFile[];
    meetingMinutes: BookingResultFile | null;
    meetingMinutesLink: BookingResultFile | null;
    editable: boolean;
}>();
const emit = defineEmits<{ busy: [value: boolean] }>();
const documentationFilesForm = useForm({ documentation: [] as File[] });
const documentationLinkForm = useForm({ documentation_url: '' });
const minutesFileForm = useForm({
    meeting_minutes: null as File | null,
});
const minutesLinkForm = useForm({
    meeting_minutes_url: '',
});
const previews = ref<Array<{ file: File; url: string }>>([]);
const attachmentToDelete = ref<BookingResultFile | null>(null);
const deleting = ref(false);
const feedback = ref('');
const deleteError = ref('');
const documentationFiles = computed(() =>
    props.documentations.filter((attachment) => attachment.url === null),
);
const documentationLinks = computed(() =>
    props.documentations.filter((attachment) => attachment.url !== null),
);
const busy = computed(
    () =>
        documentationFilesForm.processing ||
        documentationLinkForm.processing ||
        minutesFileForm.processing ||
        minutesLinkForm.processing ||
        deleting.value,
);
watch(busy, (value) => emit('busy', value), { flush: 'sync' });

function clearDocumentationFiles() {
    previews.value.forEach(({ url }) => URL.revokeObjectURL(url));
    previews.value = [];
    documentationFilesForm.reset();
    documentationFilesForm.clearErrors();
}
function clearDocumentationLink() {
    documentationLinkForm.reset();
    documentationLinkForm.clearErrors();
}
function clearMinutesFile() {
    minutesFileForm.reset();
    minutesFileForm.clearErrors();
}
function clearMinutesLink() {
    minutesLinkForm.reset();
    minutesLinkForm.clearErrors();
}
function selectDocumentation(files: File[]) {
    if (!files.length || busy.value) {
        return;
    }

    feedback.value = '';
    documentationFilesForm.clearErrors();

    if (
        documentationFiles.value.length + previews.value.length + files.length >
        3
    ) {
        documentationFilesForm.setError(
            'documentation',
            'Maksimal 3 foto dokumentasi. Hapus foto yang tersimpan sebelum menambahkan lagi.',
        );

        return;
    }

    if (
        files.some(
            (file) =>
                !/\.(jpe?g|png)$/i.test(file.name) ||
                file.size > 5 * 1024 * 1024,
        )
    ) {
        documentationFilesForm.setError(
            'documentation',
            'Gunakan foto JPG atau PNG dengan ukuran maksimal 5 MB per file.',
        );

        return;
    }

    previews.value.push(
        ...files.map((file) => ({ file, url: URL.createObjectURL(file) })),
    );
    documentationFilesForm.documentation = previews.value.map(
        ({ file }) => file,
    );
}
function removePreview(index: number) {
    const [preview] = previews.value.splice(index, 1);
    URL.revokeObjectURL(preview.url);
    documentationFilesForm.documentation = previews.value.map(
        ({ file }) => file,
    );
    documentationFilesForm.clearErrors();
}
function updateDocumentationUrl() {
    documentationLinkForm.clearErrors();
    feedback.value = '';
}
function selectMinutes([file]: File[]) {
    if (!file || busy.value || props.meetingMinutes) {
        return;
    }

    feedback.value = '';
    minutesFileForm.clearErrors();

    if (!/\.(pdf|doc|docx)$/i.test(file.name) || file.size > 5 * 1024 * 1024) {
        minutesFileForm.setError(
            'meeting_minutes',
            'Gunakan PDF, DOC, atau DOCX dengan ukuran maksimal 5 MB.',
        );

        return;
    }

    minutesFileForm.meeting_minutes = file;
}
function updateMinutesUrl() {
    minutesLinkForm.clearErrors();
    feedback.value = '';
}
function saveDocumentationFiles() {
    if (
        busy.value ||
        !props.editable ||
        !previews.value.length ||
        documentationFiles.value.length >= 3
    ) {
        return;
    }

    feedback.value = '';
    documentationFilesForm.post(props.routes.documentation(props.bookingId), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearDocumentationFiles();
            feedback.value = 'Foto dokumentasi berhasil disimpan.';
        },
    });
}
function saveDocumentationLink() {
    if (
        busy.value ||
        !props.editable ||
        !documentationLinkForm.documentation_url.trim() ||
        documentationLinks.value.length > 0
    ) {
        return;
    }

    feedback.value = '';
    documentationLinkForm.post(props.routes.documentation(props.bookingId), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearDocumentationLink();
            feedback.value = 'Tautan dokumentasi berhasil disimpan.';
        },
    });
}
function saveMinutesFile() {
    if (
        busy.value ||
        !props.editable ||
        !minutesFileForm.meeting_minutes ||
        props.meetingMinutes
    ) {
        return;
    }

    feedback.value = '';
    minutesFileForm.post(props.routes.meetingMinutes(props.bookingId), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearMinutesFile();
            feedback.value = 'File notulensi berhasil disimpan.';
        },
    });
}
function saveMinutesLink() {
    if (
        busy.value ||
        !props.editable ||
        !minutesLinkForm.meeting_minutes_url.trim() ||
        props.meetingMinutesLink
    ) {
        return;
    }

    feedback.value = '';
    minutesLinkForm.post(props.routes.meetingMinutes(props.bookingId), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearMinutesLink();
            feedback.value = 'Tautan notulensi berhasil disimpan.';
        },
    });
}
function deleteAttachment() {
    if (busy.value || !props.editable || !attachmentToDelete.value) {
        return;
    }

    deleting.value = true;
    feedback.value = '';
    deleteError.value = '';
    router.delete(
        props.routes.destroy({
            booking: props.bookingId,
            attachment: attachmentToDelete.value.id,
        }),
        {
            preserveScroll: true,
            onSuccess: () => {
                attachmentToDelete.value = null;
                feedback.value = 'Lampiran berhasil dihapus.';
            },
            onError: () => {
                deleteError.value =
                    'Lampiran gagal dihapus. Silakan coba lagi.';
            },
            onFinish: () => {
                deleting.value = false;
            },
        },
    );
}
onBeforeUnmount(() => {
    clearDocumentationFiles();
    emit('busy', false);
});
</script>

<template>
    <div class="space-y-5">
        <p v-if="!editable" class="text-sm text-slate-500">
            Hasil rapat dapat diunggah setelah peminjaman selesai.
        </p>
        <p
            v-if="feedback"
            role="status"
            class="rounded-lg bg-green-50 p-3 text-sm text-green-700"
        >
            {{ feedback }}
        </p>
        <section
            v-if="editable || documentations.length > 0"
            class="space-y-3 rounded-xl border border-slate-200 p-4"
            :aria-busy="
                documentationFilesForm.processing ||
                documentationLinkForm.processing
            "
        >
            <h3 class="font-semibold text-slate-800">Dokumentasi</h3>
            <p class="text-xs text-slate-500">
                Foto tersimpan: {{ documentationFiles.length }}/3 · Tautan:
                {{ documentationLinks.length }}/1
            </p>
            <BookingFilePicker
                v-if="editable"
                label="Pilih foto dokumentasi"
                hint="JPG atau PNG · Maks. 5 MB per foto · Maks. 3 foto per booking"
                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                multiple
                :disabled="busy || documentationFiles.length >= 3"
                @select="selectDocumentation"
            />
            <p
                v-if="editable && documentationFiles.length >= 3"
                class="text-xs text-slate-500"
            >
                Hapus foto tersimpan terlebih dahulu untuk menambahkan foto.
            </p>
            <label v-if="editable" class="block space-y-1">
                <span class="text-sm font-medium text-slate-700"
                    >Tautan dokumentasi · Maks. 1 tautan</span
                >
                <input
                    v-model="documentationLinkForm.documentation_url"
                    type="text"
                    inputmode="url"
                    class="ui-control w-full"
                    placeholder="https://contoh.com/dokumentasi"
                    :disabled="busy || documentationLinks.length > 0"
                    aria-label="Tautan dokumentasi"
                    @input="updateDocumentationUrl"
                />
            </label>
            <p
                v-if="editable && documentationLinks.length > 0"
                class="text-xs text-slate-500"
            >
                Hapus tautan tersimpan terlebih dahulu untuk menambahkan tautan.
            </p>
            <div
                v-if="documentations.length || previews.length"
                class="grid grid-cols-2 gap-3 sm:grid-cols-3"
            >
                <div
                    v-for="attachment in documentations"
                    :key="attachment.id"
                    class="relative min-w-0 overflow-hidden rounded-lg border border-slate-200"
                    :class="attachment.url ? 'w-56 max-w-full' : ''"
                >
                    <a
                        v-if="attachment.url"
                        :href="attachment.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block p-3 pr-12 text-sm break-all text-blue-700 hover:underline"
                        :aria-label="`Buka ${attachment.original_filename}`"
                    >
                        {{ attachment.original_filename }}
                        <span class="mt-1 block text-xs text-slate-500"
                            >Buka tautan di tab baru</span
                        >
                    </a>
                    <a
                        v-else
                        :href="
                            routes.show({
                                booking: bookingId,
                                attachment: attachment.id,
                            })
                        "
                        target="_blank"
                        rel="noopener noreferrer"
                        :aria-label="`Lihat ${attachment.original_filename}`"
                        ><img
                            :src="
                                routes.show({
                                    booking: bookingId,
                                    attachment: attachment.id,
                                })
                            "
                            :alt="attachment.original_filename"
                            class="aspect-video w-full object-cover"
                        />
                        <p
                            class="truncate p-2 text-xs text-slate-600"
                            :title="attachment.original_filename"
                        >
                            {{ attachment.original_filename }}
                        </p></a
                    >
                    <ActionIconButton
                        v-if="editable"
                        action="delete"
                        :label="`Hapus ${attachment.original_filename}`"
                        class="absolute top-2 right-2"
                        :disabled="busy"
                        @click="
                            attachmentToDelete = attachment;
                            deleteError = '';
                        "
                    />
                </div>
                <div
                    v-for="(preview, index) in previews"
                    :key="preview.url"
                    class="relative min-w-0 overflow-hidden rounded-lg border-2 border-dashed border-blue-300 bg-blue-50"
                >
                    <img
                        :src="preview.url"
                        :alt="preview.file.name"
                        class="aspect-video w-full object-cover"
                    />
                    <button
                        type="button"
                        class="absolute top-2 right-2 rounded-full bg-white p-1 text-slate-700 shadow focus-visible:ring-2 focus-visible:ring-blue-500 disabled:opacity-50"
                        :aria-label="`Batalkan ${preview.file.name}`"
                        :title="`Batalkan ${preview.file.name}`"
                        :disabled="busy"
                        @click="removePreview(index)"
                    >
                        <X :size="18" aria-hidden="true" />
                    </button>
                    <div class="p-2 text-xs">
                        <p
                            class="truncate text-slate-700"
                            :title="preview.file.name"
                        >
                            {{ preview.file.name }}
                        </p>
                        <p class="mt-1 text-blue-700">Belum disimpan</p>
                    </div>
                </div>
            </div>
            <p
                v-else
                class="rounded-lg bg-slate-50 p-4 text-center text-sm text-slate-500"
            >
                Belum ada dokumentasi.
            </p>
            <p
                v-if="documentationFilesForm.errors.documentation"
                role="alert"
                class="text-sm text-red-600"
            >
                {{ documentationFilesForm.errors.documentation }}
            </p>
            <p
                v-if="documentationLinkForm.errors.documentation_url"
                role="alert"
                class="text-sm text-red-600"
            >
                {{ documentationLinkForm.errors.documentation_url }}
            </p>
            <div
                v-if="previews.length"
                class="flex flex-wrap items-center justify-end gap-2"
            >
                <span
                    v-if="previews.length"
                    class="mr-auto text-xs text-slate-500"
                    >{{ previews.length }} foto dipilih</span
                >
                <button
                    type="button"
                    class="ui-button"
                    :disabled="busy"
                    @click="clearDocumentationFiles"
                >
                    Batal pilih foto
                </button>
                <button
                    type="button"
                    class="ui-button ui-button--primary"
                    :disabled="busy || !editable"
                    @click="saveDocumentationFiles"
                >
                    {{
                        documentationFilesForm.processing
                            ? 'Menyimpan...'
                            : 'Simpan foto'
                    }}
                </button>
            </div>
            <p
                v-if="documentationFilesForm.progress"
                role="status"
                class="text-xs text-blue-700"
            >
                Mengunggah {{ documentationFilesForm.progress.percentage }}%
            </p>
            <div
                v-if="documentationLinkForm.documentation_url.trim()"
                class="flex flex-wrap justify-end gap-2"
            >
                <button
                    type="button"
                    class="ui-button"
                    :disabled="busy"
                    @click="clearDocumentationLink"
                >
                    Batal tautan
                </button>
                <button
                    type="button"
                    class="ui-button ui-button--primary"
                    :disabled="busy || !editable"
                    @click="saveDocumentationLink"
                >
                    {{
                        documentationLinkForm.processing
                            ? 'Menyimpan...'
                            : 'Simpan tautan'
                    }}
                </button>
            </div>
        </section>
        <section
            v-if="editable || meetingMinutes || meetingMinutesLink"
            class="space-y-3 rounded-xl border border-slate-200 p-4"
            :aria-busy="
                minutesFileForm.processing || minutesLinkForm.processing
            "
        >
            <h3 class="font-semibold text-slate-800">Notulensi</h3>
            <p class="text-xs text-slate-500">
                File: {{ meetingMinutes ? 1 : 0 }}/1 · Tautan:
                {{ meetingMinutesLink ? 1 : 0 }}/1
            </p>
            <BookingFilePicker
                v-if="editable"
                label="Pilih file notulensi"
                hint="PDF, DOC, atau DOCX · Maks. 5 MB · Maks. 1 file per booking"
                accept=".pdf,.doc,.docx"
                :disabled="busy || meetingMinutes !== null"
                @select="selectMinutes"
            />
            <p v-if="editable && meetingMinutes" class="text-xs text-slate-500">
                Hapus file notulensi tersimpan terlebih dahulu untuk menambahkan
                file.
            </p>
            <label v-if="editable" class="block space-y-1">
                <span class="text-sm font-medium text-slate-700"
                    >Tautan notulensi · Maks. 1 tautan</span
                >
                <input
                    v-model="minutesLinkForm.meeting_minutes_url"
                    type="text"
                    inputmode="url"
                    class="ui-control w-full"
                    placeholder="https://contoh.com/notulensi"
                    :disabled="busy || meetingMinutesLink !== null"
                    aria-label="Tautan notulensi"
                    @input="updateMinutesUrl"
                />
            </label>
            <div
                v-if="meetingMinutesLink"
                class="relative inline-block w-56 max-w-full overflow-hidden rounded-lg border border-slate-200"
            >
                <a
                    :href="meetingMinutesLink.url ?? undefined"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="block p-3 pr-12 text-sm break-all text-blue-700 hover:underline"
                    :aria-label="`Buka ${meetingMinutesLink.original_filename}`"
                >
                    {{ meetingMinutesLink.original_filename }}
                    <span class="mt-1 block text-xs text-slate-500"
                        >Buka tautan di tab baru</span
                    >
                </a>
                <ActionIconButton
                    v-if="editable"
                    action="delete"
                    label="Hapus tautan notulensi"
                    class="absolute top-2 right-2"
                    :disabled="busy"
                    @click="
                        attachmentToDelete = meetingMinutesLink;
                        deleteError = '';
                    "
                />
            </div>
            <div
                v-if="meetingMinutes"
                class="flex items-center gap-3 rounded-lg bg-slate-50 p-3"
            >
                <FileText
                    :size="24"
                    class="shrink-0 text-slate-400"
                    aria-hidden="true"
                />
                <a
                    :href="
                        routes.show({
                            booking: bookingId,
                            attachment: meetingMinutes.id,
                        })
                    "
                    target="_blank"
                    rel="noopener noreferrer"
                    class="min-w-0 flex-1 text-sm break-words text-blue-700 hover:underline"
                    >{{ meetingMinutes.original_filename
                    }}<span class="mt-1 block text-xs text-slate-500"
                        >Lihat file tersimpan</span
                    ></a
                >
                <ActionIconButton
                    v-if="editable"
                    action="delete"
                    label="Hapus file notulensi"
                    :disabled="busy"
                    @click="
                        attachmentToDelete = meetingMinutes;
                        deleteError = '';
                    "
                />
            </div>
            <p
                v-if="!meetingMinutes && !meetingMinutesLink"
                class="rounded-lg bg-slate-50 p-4 text-center text-sm text-slate-500"
            >
                Belum ada notulensi.
            </p>
            <div
                v-if="minutesFileForm.meeting_minutes"
                class="flex items-center gap-3 rounded-lg border border-dashed border-blue-300 bg-blue-50 p-3"
            >
                <FileText
                    :size="24"
                    class="shrink-0 text-blue-500"
                    aria-hidden="true"
                />
                <div class="min-w-0 flex-1 text-sm break-words text-slate-700">
                    {{ minutesFileForm.meeting_minutes.name }}
                    <p class="mt-1 text-xs text-blue-700">Belum disimpan</p>
                </div>
                <button
                    type="button"
                    class="rounded-full p-1 text-slate-600 focus-visible:ring-2 focus-visible:ring-blue-500 disabled:opacity-50"
                    aria-label="Batalkan file notulensi"
                    title="Batalkan file notulensi"
                    :disabled="busy"
                    @click="clearMinutesFile"
                >
                    <X :size="18" aria-hidden="true" />
                </button>
            </div>
            <p
                v-if="minutesFileForm.errors.meeting_minutes"
                role="alert"
                class="text-sm text-red-600"
            >
                {{ minutesFileForm.errors.meeting_minutes }}
            </p>
            <p
                v-if="minutesLinkForm.errors.meeting_minutes_url"
                role="alert"
                class="text-sm text-red-600"
            >
                {{ minutesLinkForm.errors.meeting_minutes_url }}
            </p>
            <div
                v-if="minutesFileForm.meeting_minutes"
                class="flex flex-wrap justify-end gap-2"
            >
                <button
                    type="button"
                    class="ui-button"
                    :disabled="busy"
                    @click="clearMinutesFile"
                >
                    Batal file
                </button>
                <button
                    type="button"
                    class="ui-button ui-button--primary"
                    :disabled="busy || !editable"
                    @click="saveMinutesFile"
                >
                    {{
                        minutesFileForm.processing
                            ? 'Menyimpan...'
                            : 'Simpan file'
                    }}
                </button>
            </div>
            <p
                v-if="minutesFileForm.progress"
                role="status"
                class="text-xs text-blue-700"
            >
                Mengunggah {{ minutesFileForm.progress.percentage }}%
            </p>
            <div
                v-if="minutesLinkForm.meeting_minutes_url.trim()"
                class="flex flex-wrap justify-end gap-2"
            >
                <button
                    type="button"
                    class="ui-button"
                    :disabled="busy"
                    @click="clearMinutesLink"
                >
                    Batal tautan
                </button>
                <button
                    type="button"
                    class="ui-button ui-button--primary"
                    :disabled="busy || !editable"
                    @click="saveMinutesLink"
                >
                    {{
                        minutesLinkForm.processing
                            ? 'Menyimpan...'
                            : 'Simpan tautan'
                    }}
                </button>
            </div>
        </section>
        <ConfirmModal
            v-if="attachmentToDelete"
            title="Hapus hasil rapat"
            :message="
                deleteError ||
                `Hapus lampiran ${attachmentToDelete.original_filename}? Lampiran yang dihapus tidak dapat dikembalikan.`
            "
            confirm-label="Hapus"
            :processing="deleting"
            @close="!deleting && (attachmentToDelete = null)"
            @confirm="deleteAttachment"
        />
    </div>
</template>
