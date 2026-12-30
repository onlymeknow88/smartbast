import { Chip, Button, Tooltip } from '@heroui/react';
import { IconPencil, IconTrash } from '@tabler/icons-react';
import { formatCurrency } from '@/lib/utils';
import Detail from '../../detail/detail';
import Edit from '../../edit/edit';
import Resend from '../../resend/resend';
import DraftAction from './DraftAction';
import SharePointFileViewer from '../SharePointFileViewer';

/**
 * Definisi kolom untuk tabel ProjectVendor.
 * hasEditPerm, hasDeletePerm — passed from parent (usePermission hook)
 */
export function getProjectVendorColumns({
    currentPage, perPage, fetchVendors, handleReload,
    onOpen, setDeleteId,
    hasEditPerm = true, hasDeletePerm = true,
}) {
    return [
        {
            accessorKey: '#',
            header: '#',
            cell: ({ row }) => row.index + 1 + (currentPage - 1) * perPage,
        },
        {
            accessorKey: 'DocNum',
            header: 'Document Number',
            enableSorting: true,
            cell: ({ row }) => (
                <Detail id={row.original.id} row={row.original}>
                    {row.getValue('DocNum')}
                </Detail>
            ),
        },
        {
            accessorKey: 'PONum',
            header: 'PO No',
            enableSorting: true,
        },
        {
            accessorKey: 'ProjectName',
            header: 'Transaction Name',
            enableSorting: true,
        },
        {
            accessorKey: 'ProjectValue',
            header: 'Transaction Value',
            cell: ({ row }) => formatCurrency(row.original.ProjectValue, row.original.Currency),
        },
        {
            accessorKey: 'ProgressValue',
            header: 'Progress Value',
            cell: ({ row }) => formatCurrency(row.original.ProgressValue, row.original.Currency),
        },
        {
            accessorKey: 'DocStatus',
            header: 'Document Status',
            cell: ({ row }) => (
                <>
                    {row.original.DocStatus === 'Draft' && (
                        <Chip size="sm" variant="flat" color="default">Draft</Chip>
                    )}
                    {row.original.DocStatus === 'Submit' && (
                        <Chip size="sm" variant="flat" color="primary">Submited For Approval</Chip>
                    )}
                    {row.original.DocStatus === 'NotCompleted' && (
                        <Chip size="sm" variant="flat" color="danger">Not Completed</Chip>
                    )}
                    {row.original.DocStatus === 'Completed' && (
                        <Chip size="sm" variant="flat" color="primary">Completed</Chip>
                    )}
                </>
            ),
        },
        {
            accessorKey: 'ApprovalStatus',
            header: 'Approval Status',
            cell: ({ row }) => {
                switch (row.original.ba_apps?.ApprovalStatus) {
                    case 'Approved':
                        return <Chip size="sm" variant="flat" color="success">Approved</Chip>;
                    case 'Reject':
                        return <Chip size="sm" variant="flat" color="danger">Rejected</Chip>;
                    case 'OnProgress':
                        return <Chip size="sm" variant="flat" color="warning">OnProgress</Chip>;
                    case 'Draft':
                        return <Chip size="sm" variant="flat" color="default">Draft</Chip>;
                    default:
                        return <Chip size="sm" variant="flat" color="primary">Waiting</Chip>;
                }
            },
        },
        {
            accessorKey: 'action',
            header: 'Action',
            cell: ({ row }) => {
                const approvalStatus = row.original.ba_apps?.ApprovalStatus;
                const docStatus = row.original.DocStatus;

                const canEdit = !approvalStatus || approvalStatus === 'Rejected' || docStatus === 'Draft';
                const isSubmitted = docStatus === 'Submit' && approvalStatus !== 'Rejected';
                const isApproved = approvalStatus === 'Approved';

                return (
                    <div className="flex items-center gap-x-1">
                        <DraftAction id={row.original.id} row={row.original} />
                        {hasEditPerm && (
                            <>
                                {approvalStatus === 'Reject' || approvalStatus === 'Rejected' ? (
                                    <Resend
                                        id={row.original.id}
                                        row={row.original}
                                        refreshData={fetchVendors}
                                        handleReload={handleReload}
                                    />
                                ) : isApproved && docStatus !== 'Completed' ? (
                                    <></>
                                ) : canEdit && !isSubmitted ? (
                                    <Edit
                                        id={row.original.id}
                                        row={row.original}
                                        refreshData={fetchVendors}
                                        handleReload={handleReload}
                                    />
                                ) : (
                                    <Tooltip
                                        content={
                                            isApproved
                                                ? 'BAPP/BAST telah disetujui'
                                                : 'BAPP/BAST sedang dalam proses approval. Edit hanya tersedia setelah ditolak.'
                                        }
                                    >
                                        <Button
                                            size="sm"
                                            isIconOnly
                                            isDisabled
                                            variant="flat"
                                            color="default"
                                            aria-label="Edit tidak tersedia"
                                        >
                                            <IconPencil size={14} />
                                        </Button>
                                    </Tooltip>
                                )}
                            </>
                        )}
                        {isApproved && <SharePointFileViewer idAttch={row.original.id} />}
                        {hasDeletePerm && (
                            <Button
                                color="danger"
                                size="sm"
                                isIconOnly
                                onPress={() => {
                                    setDeleteId(row.original.id);
                                    onOpen();
                                }}
                            >
                                <IconTrash size={16} />
                            </Button>
                        )}
                    </div>
                );
            },
        },
    ];
}
