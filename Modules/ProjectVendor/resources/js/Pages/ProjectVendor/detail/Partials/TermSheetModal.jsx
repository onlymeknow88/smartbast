import {
    Button,
    Checkbox,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Table,
    TableBody,
    TableCell,
    TableColumn,
    TableHeader,
    TableRow,
} from '@heroui/react';
import { useEffect, useState } from 'react';
import { formatCurrency } from '@/lib/utils';

function TermSheetModal({
    isModalOpen,
    closeModal,
    termSheet = [],
    setSelectedRows,
    setData,
    worksheetBa = [],
    currency = 'IDR'
}) {
    const [columns] = useState([
        '#',
        'ID',
        'Group',
        'Project Desc',
        'Unit',
        `Unit Price ${currency === 'IDR' ? '(Rp)' : '(USD)'}`,
    ]);
    const [localSelectedRows, setLocalSelectedRows] = useState([]);
    const [selectAll, setSelectAll] = useState(false);

    // Filter out items already in worksheetBa
    const filteredTermSheet = termSheet.filter(
        (row) => !worksheetBa.some((baRow) => baRow.worksheet_project_id === row.id),
    );

    useEffect(() => {
        if (isModalOpen) {
            setLocalSelectedRows([]);
            setSelectAll(false);
        }
    }, [isModalOpen]);

    useEffect(() => {
        // Update selectAll state based on selected rows
        if (localSelectedRows.length === 0) {
            setSelectAll(false);
        } else if (localSelectedRows.length === filteredTermSheet.length && filteredTermSheet.length > 0) {
            setSelectAll(true);
        } else {
            setSelectAll(false);
        }
    }, [localSelectedRows, filteredTermSheet.length]);

    const handleCheckboxChange = (rowId) => {
        setLocalSelectedRows((prev) => {
            if (prev.includes(rowId)) {
                return prev.filter((id) => id !== rowId);
            } else {
                return [...prev, rowId];
            }
        });
    };

    const handleSelectAll = () => {
        if (selectAll) {
            setLocalSelectedRows([]);
        } else {
            const allIds = filteredTermSheet.map((row) => row.id);
            setLocalSelectedRows(allIds);
        }
    };

    const isRowSelected = (rowId) => localSelectedRows.includes(rowId);

    const transferSelectedRows = () => {
        if (localSelectedRows.length === 0) return;

        const selectedData = filteredTermSheet.filter((row) => localSelectedRows.includes(row.id));

        const updatedWorksheetBa = [
            ...worksheetBa,
            ...selectedData.map((row) => ({
                worksheet_project_id: row.id,
                Realisation: row.Realisation || 0,
                Invoice: row.Invoice || 0,
                worksheet_projects: {
                    JobGroup: row.JobGroup,
                    JobDescription: row.JobDescription,
                    Realisation: row.Realisation,
                    Unit: row.Unit,
                    UnitPriceRP: row.UnitPriceRP,
                    Invoice: row.Invoice,
                },
                created_at: row.created_at,
                updated_at: row.updated_at,
            })),
        ];

        setData('worksheet_bas', updatedWorksheetBa);
        closeModal();
    };

    return (
        <Modal
            isOpen={isModalOpen}
            onOpenChange={closeModal}
            size="5xl"
            scrollBehavior="inside"
            backdrop="blur"
        >
            <ModalContent>
                {(onClose) => (
                    <>
                        <ModalHeader className="flex flex-col gap-1">List TermSheet</ModalHeader>
                        <ModalBody className="px-0">
                            <div className="px-6">
                                <Table
                                    removeWrapper
                                    isStriped
                                    isCompact
                                    aria-label="TermSheet Table"
                                    classNames={{
                                        th: 'bg-[#043952] text-white text-left text-sm font-semibold',
                                        td: 'text-md border-b border-divider',
                                    }}
                                >
                                    <TableHeader>
                                        <TableColumn className="w-12">
                                            <Checkbox
                                                isSelected={selectAll}
                                                isIndeterminate={
                                                    localSelectedRows.length > 0 &&
                                                    localSelectedRows.length < filteredTermSheet.length
                                                }
                                                onValueChange={handleSelectAll}
                                                color="primary"
                                            />
                                        </TableColumn>
                                        {columns.map((column, index) => (
                                            <TableColumn key={index}>{column}</TableColumn>
                                        ))}
                                    </TableHeader>
                                    <TableBody emptyContent={"No items available to add"}>
                                        {filteredTermSheet.map((row, index) => {
                                            const isSelected = isRowSelected(row.id);
                                            return (
                                                <TableRow
                                                    key={row.id}
                                                    className={`cursor-pointer hover:bg-gray-100 ${
                                                        isSelected ? 'bg-[#DFF4FF]' : ''
                                                    }`}
                                                    onClick={() => handleCheckboxChange(row.id)}
                                                >
                                                    <TableCell>
                                                        <Checkbox
                                                            isSelected={isSelected}
                                                            onValueChange={() => handleCheckboxChange(row.id)}
                                                            color="primary"
                                                        />
                                                    </TableCell>
                                                    <TableCell>{index + 1}</TableCell>
                                                    <TableCell>{row.id}</TableCell>
                                                    <TableCell>{row.JobGroup}</TableCell>
                                                    <TableCell>{row.JobDescription}</TableCell>
                                                    <TableCell>{row.Unit}</TableCell>
                                                    <TableCell>{formatCurrency(row.UnitPriceRP, currency)}</TableCell>
                                                </TableRow>
                                            );
                                        })}
                                    </TableBody>
                                </Table>
                            </div>
                        </ModalBody>
                        <ModalFooter>
                            <Button variant="light" onPress={onClose}>
                                Close
                            </Button>
                            <Button
                                color="primary"
                                onPress={transferSelectedRows}
                                isDisabled={localSelectedRows.length === 0}
                            >
                                Add TermSheet ({localSelectedRows.length})
                            </Button>
                        </ModalFooter>
                    </>
                )}
            </ModalContent>
        </Modal>
    );
}

export default TermSheetModal;
