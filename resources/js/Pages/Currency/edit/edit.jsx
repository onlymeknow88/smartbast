import {
    Button,
    DatePicker,
    Divider,
    Input,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Spinner,
    useDisclosure,
} from '@heroui/react';
import { formatToYYYYMMDD, formatWithoutRupiah } from '@/lib/utils';
import { getLocalTimeZone, parseDate, today } from '@internationalized/date';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useCallback, useEffect, useState } from 'react';

import { IconPencil } from '@tabler/icons-react';
import callAPI from '../../../config/callAPI';
import { useForm } from '@inertiajs/react';

const Edit = ({ row, handleReload, refreshData }) => {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [isLoading, setIsLoading] = useState(false);
    const [errors, setErrors] = useState({});

    // Initialize form data with row values
    const initialData = {
        id: row?.id,
        Currency: row?.Currency || '',
        CursExchange: row?.CursExchange || '',
        Value: row?.Value || '',
        Datex: row?.Datex || '',
    };

    const { data, setData, reset } = useForm(initialData);


    // API call function
    const updateData = useCallback(async () => {
        const url = `/api/demo/currency/${row?.id}`;
        return callAPI({
            url,
            method: 'POST', // or 'PUT' depending on your API
            token: true,
            data: data,
        });
    }, [data, row?.id]);

    // Handle form submission
    const handleSubmit = async () => {
        if (isLoading || !row?.id) return;

        setIsLoading(true);
        setErrors({});

        try {
            const response = await updateData();

            if (response.error) {
                setErrors(response.data || {});
                showErrorToast('Failed to update. Please check form inputs.');
            } else if (response.data?.meta?.code === 200) {
                showSuccessToast(response.data.meta.message || 'Data updated successfully');

                // Close modal and refresh data after success
                setTimeout(() => {
                    handleCloseModal();
                    if (handleReload) {
                        handleReload();
                    }
                    if (refreshData) {
                        refreshData();
                    }
                }, 1000);
            } else {
                showErrorToast('Unexpected error occurred');
            }
        } catch (error) {
            console.error('Update error:', error);
            showErrorToast('Failed to update data');
        } finally {
            setIsLoading(false);
        }
    };

    // Handle modal close
    const handleCloseModal = useCallback(() => {
        if (isLoading) return;

        setErrors({});
        // Reset to original row data
        setData({
            id: row?.id,
            Currency: row?.Currency || '',
            Value: row?.Value || '',
            Datex: row?.Datex || '',
        });
        onOpenChange();
    }, [isLoading, row, setData, onOpenChange]);

    // Handle currency input change
    const handleCurrencyChange = (value) => {
        setData('Currency', value);
        if (errors.Currency) {
            setErrors((prev) => ({ ...prev, Currency: null }));
        }
    };
    const handleCursExchangeChange = (value) => {
        setData('CursExchange', value);
        if (errors.CursExchange) {
            setErrors((prev) => ({ ...prev, CursExchange: null }));
        }
    };

    // Handle value input change with validation
    const handleValueChange = (value) => {

        const numericValue = parseFloat(value.replace(/[^\d]/g, '')) || 0;
        // Remove non-numeric characters except decimals
        // const numericValue = value.replace(/[^\d.]/g, '');
        // const parsedValue = parseFloat(numericValue) || 0;

        // Define maximum allowed value
        const maxValue = 999999999999;

        if (numericValue > maxValue) {
          showErrorToast('Warning: The value cannot exceed 999,999,999,999.');
          return;
        }

        setData('Value', numericValue);
        if (errors.Value) {
          setErrors(prev => ({ ...prev, Value: null }));
        }
      };

    // Handle date change
    const handleDateChange = (date) => {
        if (date) {
            // Convert CalendarDate to JavaScript Date and format
            const jsDate = new Date(date.year, date.month - 1, date.day);
            const formattedDate = formatToYYYYMMDD(jsDate);
            setData('Datex', formattedDate);
        } else {
            setData('Datex', '');
        }

        if (errors.Datex) {
            setErrors((prev) => ({ ...prev, Datex: null }));
        }
    };

    // Convert date string to DateValue for NextUI DatePicker
    const getDateValue = () => {
        if (!data.Datex) return null;
        try {
            const date = new Date(data.Datex);
            return parseDate(formatToYYYYMMDD(date));
        } catch {
            return null;
        }
    };

    // Don't render if no row data
    if (!row) return null;

    return (
        <>
            <Button
                isIconOnly
                size="sm"
                color="primary"
                variant="flat"
                onPress={onOpen}
                aria-label={`Edit ${row.Currency}`}
            >
                <IconPencil size={16} />
            </Button>

            <Modal
                isOpen={isOpen}
                onOpenChange={handleCloseModal}
                placement="center"
                backdrop="opaque"
                classNames={{
                    backdrop: 'bg-gradient-to-t from-zinc-900 to-zinc-900/10 backdrop-opacity-20',
                }}
            >
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader className="flex flex-col gap-1">
                                <h2 className="text-xl font-semibold">Edit Currency</h2>
                            </ModalHeader>

                            <Divider />

                            <ModalBody className="py-6">
                                <div className="space-y-6">
                                    {/* Currency Field */}
                                    <div className="space-y-2">
                                        <Input
                                            label="Currency"
                                            placeholder="Enter currency code (e.g., USD, EUR)"
                                            value={data.Currency}
                                            onValueChange={handleCurrencyChange}
                                            isInvalid={!!errors.Currency}
                                            errorMessage={errors.Currency}
                                            variant="bordered"
                                            size="md"
                                            classNames={{
                                                label: 'font-medium',
                                                input: 'text-sm',
                                            }}
                                        />
                                    </div>

                                    {/* Currency Field */}
                                    <div className="space-y-2">
                                        <Input
                                            label="Currency Code"
                                            labelPlacement="outside"
                                            placeholder="Enter currency code (e.g., USD, EUR)"
                                            value={data.CursExchange}
                                            onValueChange={handleCursExchangeChange}
                                            isInvalid={!!errors.CursExchange}
                                            errorMessage={errors.CursExchange}
                                            variant="bordered"
                                            size="md"
                                        />
                                    </div>

                                    {/* Value Field */}
                                    <div className="space-y-2">
                                        <Input
                                            label="Value"
                                            placeholder="Enter currency value"
                                            value={formatWithoutRupiah(data.Value)}
                                            onValueChange={handleValueChange}
                                            isInvalid={!!errors.Value}
                                            errorMessage={errors.Value}
                                            variant="bordered"
                                            size="md"
                                            type="text"
                                            startContent={
                                                <div className="pointer-events-none flex items-center">
                                                    <span className="text-default-400 text-small">Rp</span>
                                                </div>
                                            }
                                            classNames={{
                                                label: 'font-medium',
                                                input: 'text-sm',
                                            }}
                                        />
                                    </div>

                                    {/* Date Field */}
                                    <div className="space-y-2">
                                        <DatePicker
                                            label="Date"
                                            value={getDateValue()}
                                            onChange={handleDateChange}
                                            isInvalid={!!errors.Datex}
                                            errorMessage={errors.Datex}
                                            variant="bordered"
                                            size="md"
                                            showMonthAndYearPickers
                                            maxValue={today(getLocalTimeZone())}
                                            classNames={{
                                                label: 'font-medium',
                                                input: 'text-sm',
                                            }}
                                        />
                                    </div>

                                    {/* Display original values for reference */}
                                    <div className="bg-gray-50 p-3 rounded-lg">
                                        <p className="text-xs text-gray-600 mb-2">Original values:</p>
                                        <div className="text-xs space-y-1">
                                            <div>
                                                Currency: <span className="font-medium">{row.Currency}</span>
                                            </div>
                                            <div>
                                                Value:{' '}
                                                <span className="font-medium">{formatWithoutRupiah(row.Value)}</span>
                                            </div>
                                            <div>
                                                Date: <span className="font-medium">{row.Datex}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </ModalBody>

                            <ModalFooter>
                                <Button variant="light" onPress={handleCloseModal} isDisabled={isLoading}>
                                    Cancel
                                </Button>
                                <Button
                                    color="primary"
                                    onPress={handleSubmit}
                                    isLoading={isLoading}
                                    spinner={<Spinner size="sm" color="white" />}
                                >
                                    {isLoading ? 'Updating...' : 'Update'}
                                </Button>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>
        </>
    );
};

export { Edit };
