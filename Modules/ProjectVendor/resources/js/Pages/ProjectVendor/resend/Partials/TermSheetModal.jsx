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
import { useCallback, useEffect, useState } from 'react';
import { formatCurrency } from '@/lib/utils';

function TermSheetModal({ isModalOpen, closeModal, termSheet = [], setData, worksheetBa = [], currency, project_pos }) {
    const [columns] = useState([
        '#',
        'Komponen Biaya',
        'Unit',
        `Unit Price ${currency === 'IDR' ? '(Rp)' : '(USD)'}`,
    ]);

    const [localSelectedRows, setLocalSelectedRows] = useState([]);
    const [isAllSelected, setIsAllSelected] = useState(false);

    const convertedDataPONum =
        project_pos?.map((item) => ({
            value: item.PONum,
            label: item.PONum,
        })) || [];

    // Filter out items already in worksheetBa
    const filteredTermSheet = termSheet.filter(
        (row) => !worksheetBa.some((baRow) => baRow.worksheet_project_id === row.id),
    );

    useEffect(() => {
        if (isModalOpen) {
            setLocalSelectedRows([]);
            setIsAllSelected(false);
        }
    }, [isModalOpen]);

    useEffect(() => {
        if (localSelectedRows.length === 0) {
            setIsAllSelected(false);
        } else if (localSelectedRows.length === filteredTermSheet.length && filteredTermSheet.length > 0) {
            setIsAllSelected(true);
        } else {
            setIsAllSelected(false);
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
        if (isAllSelected) {
            setLocalSelectedRows([]);
        } else {
            const allIds = filteredTermSheet.map((row) => row.id);
            setLocalSelectedRows(allIds);
        }
    };

    const isRowSelected = (rowId) => localSelectedRows.includes(rowId);

    const transferSelectedRows = useCallback(() => {
        if (localSelectedRows.length === 0) return;

        const selectedData = filteredTermSheet.filter((row) => localSelectedRows.includes(row.id));
        
        const sortedSelectedData = [...selectedData].sort((a, b) => {
            if (a.id !== b.id) return a.id - b.id;
            return (a.Group || '').localeCompare(b.Group || '') || 0;
        });

        const updatedWorksheetBa = [
            ...(worksheetBa || []),
            ...sortedSelectedData.map((row) => ({
                idWorksheetBa: row.worksheet_bas === null ? null : row.worksheet_bas?.id,
                worksheet_project_id: row.id,
                Realisation: row.Realisation || '',
                PONum: row.PONum && convertedDataPONum.some((item) => String(item.value) === String(row.PONum))
                    ? String(row.PONum)
                    : (convertedDataPONum?.[0]?.value ? String(convertedDataPONum[0].value) : ''),
                Invoice: row.Invoice || '0',
                SumRealisationByProjectId:
                    row.worksheet_bas === null ? null : row.worksheet_bas.SumRealisationByProjectId,
                worksheet_projects: {
                    CostComponent: row.CostComponent,
                    Group: row.Group,
                    Realisation: row.Realisation || '',
                    Unit: row.Unit,
                    Target: row.Target,
                    UnitPriceRP: row.UnitPriceRP,
                    Invoice: row.Invoice || '0',
                    created_at: row.created_at,
                },
                created_at: row.created_at,
                updated_at: row.updated_at,
            })),
        ];

        setData('worksheet_bas', updatedWorksheetBa);
        closeModal();
    }, [filteredTermSheet, localSelectedRows, worksheetBa, convertedDataPONum, setData, closeModal]);

    const getLabels = (rows) => {
        if (!rows) return [];

        let alphabetIndex = 0;
        let numberIndex = 1;
        let currentSectionLabel = '';
        return rows.map((row) => {
            if (row?.Group &&
                (parseFloat(row?.Target || 0) === 0 || !row?.Target) &&
                !row?.Unit &&
                !row?.UnitPriceRP) {
                const label = String.fromCharCode(65 + alphabetIndex++);
                currentSectionLabel = label;
                numberIndex = 1;
                return label;
            } else if (
                currentSectionLabel &&
                parseFloat(row?.Target || 0) !== 0 &&
                row?.Unit &&
                parseFloat(row?.UnitPriceRP || 0) !== 0
            ) {
                return `${currentSectionLabel}.${numberIndex++}`;
            }
            return '';
        });
    };

    const labels = getLabels(filteredTermSheet);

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
                        <ModalHeader className="flex flex-col gap-1">List BoQ</ModalHeader>
                        <ModalBody>
                            <Table
                                removeWrapper
                                isStriped
                                isCompact
                                aria-label="Term Sheet Selection Table"
                                classNames={{
                                    th: 'bg-[#043952] text-white text-left text-sm font-semibold',
                                    td: 'text-sm border-b border-divider',
                                }}
                            >
                                <TableHeader>
                                    <TableColumn className="w-10">
                                        <Checkbox
                                            isSelected={isAllSelected}
                                            isIndeterminate={localSelectedRows.length > 0 && localSelectedRows.length < filteredTermSheet.length}
                                            onValueChange={handleSelectAll}
                                            color="primary"
                                        />
                                    </TableColumn>
                                    {columns.map((column, index) => (
                                        <TableColumn key={index}>{column}</TableColumn>
                                    ))}
                                </TableHeader>
                                <TableBody emptyContent="No data available">
                                    {filteredTermSheet.map((row, index) => {
                                        const isSelected = isRowSelected(row.id);
                                        const isSectionHeader =
                                            row?.Group &&
                                            !row?.CostComponent &&
                                            (parseFloat(row?.Target || 0) === 0 || !row?.Target) &&
                                            !row?.Unit &&
                                            !row?.UnitPriceRP;
                                        return (
                                            <TableRow
                                                key={row.id}
                                                onClick={() => handleCheckboxChange(row.id)}
                                                className={`cursor-pointer hover:bg-content2 ${
                                                    isSelected ? 'bg-primary-50' : ''
                                                }`}
                                            >
                                                <TableCell>
                                                    <Checkbox
                                                        isSelected={isSelected}
                                                        onValueChange={() => handleCheckboxChange(row.id)}
                                                        color="primary"
                                                    />
                                                </TableCell>
                                                <TableCell>
                                                    <span className={isSectionHeader ? 'font-bold' : ''}>
                                                        {labels[index]}
                                                    </span>
                                                </TableCell>
                                                <TableCell>
                                                    <span className={isSectionHeader ? 'font-bold' : ''}>
                                                        {isSectionHeader ? row?.Group : row?.CostComponent}
                                                    </span>
                                                </TableCell>
                                                <TableCell>
                                                    <span className={isSectionHeader ? 'font-bold' : ''}>
                                                        {row?.Unit}
                                                    </span>
                                                </TableCell>
                                                <TableCell>
                                                    <span className={isSectionHeader ? 'font-bold' : ''}>
                                                        {isSectionHeader
                                                            ? ''
                                                            : formatCurrency(row?.UnitPriceRP, currency)}
                                                    </span>
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        </ModalBody>
                        <ModalFooter>
                            <Button variant="light" onPress={onClose}>
                                Close
                            </Button>
                            <Button color="primary" onPress={transferSelectedRows} isDisabled={localSelectedRows.length === 0}>
                                Add BoQ ({localSelectedRows.length})
                            </Button>
                        </ModalFooter>
                    </>
                )}
            </ModalContent>
        </Modal>
    );
}

export default TermSheetModal;
