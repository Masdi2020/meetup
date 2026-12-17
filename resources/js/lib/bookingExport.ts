import type { BookingStatus } from '@/types/booking';

export type BookingExportFormat = 'pdf' | 'xlsx' | 'csv';

export type BookingExportColumnKey =
    | 'number'
    | 'id'
    | 'borrower'
    | 'room'
    | 'activity'
    | 'date'
    | 'start'
    | 'end'
    | 'participants'
    | 'status'
    | 'request'
    | 'processed_notes'
    | 'submitted_at'
    | 'processed_at'
    | 'booking_id'
    | 'documentation_files'
    | 'documentation_links'
    | 'meeting_minutes_files'
    | 'meeting_minutes_links';

export interface BookingExportColumn {
    key: BookingExportColumnKey;
    label: string;
}

export interface BookingExportPayload {
    title?: string;
    columns: BookingExportColumn[];
    rows: Array<Partial<Record<BookingExportColumnKey, string | number>>>;
    meta: {
        total: number;
        exported_at: string;
    };
    attachments?: BookingExportAttachment[];
}

export interface BookingExportAttachment {
    booking_id: number;
    id: number;
    type: 'documentation' | 'meeting_minutes';
    original_filename: string;
    archive_path: string | null;
    url: string | null;
}

export const downloadBlob = (blob: Blob, filename: string) => {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
};

export const createBookingInformationIndex = (
    payload: BookingExportPayload,
): BookingExportPayload => {
    const identityColumn = payload.columns.some((column) => column.key === 'id')
        ? []
        : [{ key: 'id' as const, label: 'ID' }];
    const numberColumnIndex = payload.columns.findIndex(
        (column) => column.key === 'number',
    );
    const columns = [...payload.columns];

    if (identityColumn.length > 0) {
        columns.splice(numberColumnIndex + 1, 0, ...identityColumn);
    }

    return {
        ...payload,
        title: 'Informasi Peminjaman',
        columns,
        rows: payload.rows.map((row) => ({
            ...row,
            id: row.id ?? row.booking_id,
        })),
    };
};

export const createBookingAttachmentIndex = (
    payload: BookingExportPayload,
    includeDocumentation: boolean,
    includeMeetingMinutes: boolean,
): BookingExportPayload => {
    const attachmentsByBooking = new Map<number, BookingExportAttachment[]>();

    for (const attachment of payload.attachments ?? []) {
        const bookingAttachments =
            attachmentsByBooking.get(attachment.booking_id) ?? [];
        bookingAttachments.push(attachment);
        attachmentsByBooking.set(attachment.booking_id, bookingAttachments);
    }

    const identityColumn = payload.columns.some((column) => column.key === 'id')
        ? []
        : [{ key: 'id' as const, label: 'ID' }];
    const numberColumns = payload.columns.filter(
        (column) => column.key === 'number',
    );
    const contextColumns = payload.columns.filter((column) =>
        ['activity', 'date'].includes(column.key),
    );
    const attachmentColumns: BookingExportColumn[] = [];

    if (includeDocumentation) {
        attachmentColumns.push(
            { key: 'documentation_files', label: 'Dokumentasi (di ZIP)' },
            { key: 'documentation_links', label: 'Tautan Dokumentasi' },
        );
    }

    if (includeMeetingMinutes) {
        attachmentColumns.push(
            { key: 'meeting_minutes_files', label: 'Notulensi (di ZIP)' },
            { key: 'meeting_minutes_links', label: 'Tautan Notulensi' },
        );
    }

    return {
        ...payload,
        title:
            includeDocumentation && includeMeetingMinutes
                ? 'Indeks Dokumentasi dan Notulensi'
                : includeDocumentation
                  ? 'Indeks Dokumentasi'
                  : includeMeetingMinutes
                    ? 'Indeks Notulensi'
                    : 'Indeks Lampiran',
        columns: [
            ...numberColumns,
            ...identityColumn,
            ...payload.columns.filter((column) => column.key === 'id'),
            ...contextColumns.filter((column) => column.key !== 'id'),
            ...attachmentColumns,
        ],
        rows: payload.rows.map((row) => {
            const bookingId = Number(row.booking_id ?? row.id);
            const attachments = attachmentsByBooking.get(bookingId) ?? [];
            const valuesFor = (
                type: BookingExportAttachment['type'],
                field: 'archive_path' | 'url',
            ) =>
                attachments
                    .filter(
                        (attachment) =>
                            attachment.type === type &&
                            attachment[field] !== null,
                    )
                    .map((attachment) => attachment[field])
                    .join('\n');

            return {
                ...row,
                id: row.id ?? row.booking_id,
                ...(includeDocumentation && {
                    documentation_files: valuesFor(
                        'documentation',
                        'archive_path',
                    ),
                    documentation_links: valuesFor('documentation', 'url'),
                }),
                ...(includeMeetingMinutes && {
                    meeting_minutes_files: valuesFor(
                        'meeting_minutes',
                        'archive_path',
                    ),
                    meeting_minutes_links: valuesFor('meeting_minutes', 'url'),
                }),
            };
        }),
    };
};

export const createBookingExportFiles = async (
    format: BookingExportFormat,
    payload: BookingExportPayload,
    includeDocumentation: boolean,
    includeMeetingMinutes: boolean,
): Promise<{ information: Blob; attachmentIndex?: Blob }> => {
    const informationPayload = createBookingInformationIndex(payload);

    if (!includeDocumentation && !includeMeetingMinutes) {
        return {
            information: await createBookingExportBlob(
                format,
                informationPayload,
            ),
        };
    }

    const attachmentPayload = createBookingAttachmentIndex(
        payload,
        includeDocumentation,
        includeMeetingMinutes,
    );
    const [information, attachmentIndex] = await Promise.all([
        createBookingExportBlob(format, informationPayload),
        createBookingExportBlob(format, attachmentPayload),
    ]);

    return { information, attachmentIndex };
};

const cellValue = (
    row: BookingExportPayload['rows'][number],
    column: BookingExportColumn,
) => row[column.key] ?? '';

const isExternalLinkColumn = (key: BookingExportColumnKey) =>
    key === 'documentation_links' || key === 'meeting_minutes_links';

const isHttpUrl = (value: string) => {
    try {
        const url = new URL(value);

        return url.protocol === 'http:' || url.protocol === 'https:';
    } catch {
        return false;
    }
};

const safeCsvValue = (value: string | number) => {
    let text = String(value);

    // Prevent spreadsheet programs from interpreting user-entered text as a formula.
    if (/^[=+\-@\t\r]/.test(text)) {
        text = `'${text}`;
    }

    return `"${text.replaceAll('"', '""')}"`;
};

const exportCsv = (payload: BookingExportPayload): Blob => {
    const lines = [
        payload.columns.map((column) => safeCsvValue(column.label)).join(','),
        ...payload.rows.map((row) =>
            payload.columns
                .map((column) => safeCsvValue(cellValue(row, column)))
                .join(','),
        ),
    ];

    return new Blob([`\uFEFF${lines.join('\r\n')}`], {
        type: 'text/csv;charset=utf-8',
    });
};

const exportExcel = async (payload: BookingExportPayload): Promise<Blob> => {
    const { default: writeXlsxFile } = await import('write-excel-file/browser');
    const workbook = writeXlsxFile(
        [
            payload.columns.map((column) => ({
                value: column.label,
                fontWeight: 'bold' as const,
                backgroundColor: '#2563EB',
                textColor: '#FFFFFF',
                align: 'center' as const,
            })),
            ...payload.rows.map((row) =>
                payload.columns.map((column) => {
                    const value = cellValue(row, column);

                    if (
                        isExternalLinkColumn(column.key) &&
                        typeof value === 'string' &&
                        isHttpUrl(value)
                    ) {
                        const escapedUrl = value.replaceAll('"', '""');

                        return {
                            value: `=HYPERLINK("${escapedUrl}","${escapedUrl}")`,
                            type: 'Formula' as const,
                            wrap: true,
                            verticalAlign: 'top' as const,
                        };
                    }

                    return {
                        value,
                        wrap: true,
                        verticalAlign: 'top' as const,
                    };
                }),
            ),
        ],
        {
            sheet: payload.title?.slice(0, 31) ?? 'Indeks Peminjaman',
            columns: payload.columns.map((column) => ({
                width: Math.min(
                    45,
                    Math.max(
                        14,
                        column.label.length + 2,
                        ...payload.rows.map(
                            (row) => String(cellValue(row, column)).length + 2,
                        ),
                    ),
                ),
            })),
            stickyRowsCount: 1,
        },
    );

    return workbook.toBlob();
};

const exportPdf = async (payload: BookingExportPayload): Promise<Blob> => {
    const [{ jsPDF }, { default: autoTable }] = await Promise.all([
        import('jspdf'),
        import('jspdf-autotable'),
    ]);
    const document = new jsPDF({
        orientation: payload.columns.length > 5 ? 'landscape' : 'portrait',
        unit: 'mm',
        format: 'a4',
    });

    document.setFontSize(16);
    document.text(payload.title ?? 'Laporan Peminjaman Ruangan', 14, 16);
    document.setFontSize(9);
    document.setTextColor(90);
    document.text(
        `Diekspor: ${payload.meta.exported_at} | Total data: ${payload.meta.total}`,
        14,
        22,
    );

    autoTable(document, {
        startY: 27,
        head: [payload.columns.map((column) => column.label)],
        body: payload.rows.map((row) =>
            payload.columns.map((column) => String(cellValue(row, column))),
        ),
        styles: { fontSize: 7, cellPadding: 1.8, overflow: 'linebreak' },
        headStyles: { fillColor: [37, 99, 235], textColor: 255 },
        alternateRowStyles: { fillColor: [248, 250, 252] },
        margin: { left: 10, right: 10 },
        didDrawPage: ({ pageNumber }) => {
            const pageWidth = document.internal.pageSize.getWidth();
            const pageHeight = document.internal.pageSize.getHeight();
            document.setFontSize(8);
            document.setTextColor(120);
            document.text(
                `Halaman ${pageNumber}`,
                pageWidth - 10,
                pageHeight - 6,
                { align: 'right' },
            );
        },
        didDrawCell: ({ cell, column, row }) => {
            if (row.section !== 'body') {
                return;
            }

            const exportColumn = payload.columns[column.index];
            const value = cell.raw;

            if (
                exportColumn &&
                isExternalLinkColumn(exportColumn.key) &&
                typeof value === 'string' &&
                isHttpUrl(value)
            ) {
                document.link(cell.x, cell.y, cell.width, cell.height, {
                    url: value,
                });
            }
        },
    });

    return document.output('blob');
};

export const createBookingExportBlob = async (
    format: BookingExportFormat,
    payload: BookingExportPayload,
): Promise<Blob> => {
    if (format === 'csv') {
        return exportCsv(payload);
    }

    if (format === 'xlsx') {
        return exportExcel(payload);
    }

    return exportPdf(payload);
};

export interface BookingExportOptions {
    columns: BookingExportColumn[];
    statuses: Array<{ value: BookingStatus; label: string }>;
}
