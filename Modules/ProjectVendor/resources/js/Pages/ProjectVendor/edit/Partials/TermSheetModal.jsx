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
import { useEffect, useState, useCallback } from 'react';
import { formatCurrency } from '@/lib/utils';

function TermSheetModal({ isModalOpen, closeModal, termSheet, setData, worksheetBa, currency, project_pos }) {
    const [columns] = useState([
        '#',
        'Komponen Biaya',
        'Unit',
        <span key="unit">
            {`Unit Price ${currency === 'IDR' || currency?.startsWith('IDR') ? '(Rp)' : '(USD)'}`} <span className="text-red-500">*</span>
        </span>,
    ]);

    const [localSelectedRows, setLocalSelectedRows] = useState([]);
    const [isAllSelected, setIsAllSelected] = useState(false);

    const convertedDataPONum =
        project_pos?.map((item) => ({
            value: item.PONum,
            label: item.PONum,
        })) || [];

    // Perbaikan: Logika filter yang benar
    const filteredTermSheet = termSheet?.filter(
        (row) => !worksheetBa?.some((baRow) => baRow.worksheet_project_id === row.id),
    ) || [];

    useEffect(() => {
        setLocalSelectedRows([]);
        setIsAllSelected(false);
    }, [isModalOpen]);

    const handleCheckboxChange = (rowIndex) => {
        setLocalSelectedRows(prev => {
            if (prev.includes(rowIndex)) {
                return prev.filter((idx) => idx !== rowIndex);
            } else {
                return [...prev, rowIndex];
            }
        });
    };

    const handleSelectAll = () => {
        if (isAllSelected) {
            setLocalSelectedRows([]);
        } else {
            setLocalSelectedRows(filteredTermSheet.map((_, index) => index));
        }
        setIsAllSelected(!isAllSelected);
    };

    useEffect(() => {
        setIsAllSelected(localSelectedRows.length === filteredTermSheet.length && filteredTermSheet.length > 0);
    }, [localSelectedRows.length, filteredTermSheet.length]);

    const selectedCount = localSelectedRows.length;

    const transferSelectedRows = useCallback(() => {
        if (!filteredTermSheet || !localSelectedRows.length) {
            closeModal();
            return;
        }

        const selectedData = localSelectedRows.map((index) => filteredTermSheet[index]);
        const sortedSelectedData = [...selectedData].sort((a, b) => {
            if (a.id !== b.id) return a.id - b.id;
            return a.Group?.localeCompare(b.Group) || 0;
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
            onClose={closeModal}
            size="5xl"
            aria-label="BoQ Table"
            scrollBehavior="inside"
            backdrop="blur"
        >
            <ModalContent>
                {(close) => (
                    <>
                        <ModalHeader className="flex flex-col gap-1">List BoQ</ModalHeader>
                        <ModalBody>
                            <Table
                                removeWrapper
                                isStriped
                                isCompact
                                classNames={{
                                    th: 'bg-[#043952] text-white text-left text-sm font-semibold',
                                    td: 'text-sm border-b border-divider',
                                }}
                                aria-label="Term Sheet Selection Table"
                                selectionMode="none"
                            >
                                <TableHeader>
                                    <TableColumn className="w-10">
                                        <Checkbox
                                            isSelected={isAllSelected}
                                            onChange={handleSelectAll}
                                            size="sm"
                                        />
                                    </TableColumn>
                                    {columns.map((column, index) => (
                                        <TableColumn key={index}>{column}</TableColumn>
                                    ))}
                                </TableHeader>
                                <TableBody emptyContent="No data available">
                                    {filteredTermSheet.map((row, index) => {
                                        const isSelected = localSelectedRows.includes(index);
                                        const isSectionHeader =
                                            row?.Group &&
                                            !row?.CostComponent &&
                                            (parseFloat(row?.Target || 0) === 0 || !row?.Target) &&
                                            !row?.Unit &&
                                            !row?.UnitPriceRP;
                                        return (
                                            <TableRow
                                                key={index}
                                                onClick={() => handleCheckboxChange(index)}
                                                className={`cursor-pointer hover:bg-content2 ${
                                                    isSelected ? 'bg-primary-50' : ''
                                                }`}
                                            >
                                                <TableCell>
                                                    <Checkbox
                                                        isSelected={isSelected}
                                                        onValueChange={() => {}} // Handle via row onClick
                                                        size="sm"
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
                            <Button variant="light" onClick={close}>
                                Close
                            </Button>
                            <Button color="primary" onClick={transferSelectedRows}>
                                Add BoQ ({selectedCount})
                            </Button>
                        </ModalFooter>
                    </>
                )}
            </ModalContent>
        </Modal>
    );
}

export default TermSheetModal;
