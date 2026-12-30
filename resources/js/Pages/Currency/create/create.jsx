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
  useDisclosure
} from '@heroui/react';
import React, { useCallback, useState } from 'react';
import { getLocalTimeZone, parseDate, today } from '@internationalized/date';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';

import { IconPlus } from '@tabler/icons-react';
import callAPI from '../../../config/callAPI';
import { formatToYYYYMMDD } from '@/lib/utils';
import { useForm } from '@inertiajs/react';

const Create = ({ refreshFunction }) => {
  const { isOpen, onOpen, onOpenChange } = useDisclosure();
  const [isLoading, setIsLoading] = useState(false);
  const [errors, setErrors] = useState({});

  const initialData = {
    Currency: '',
    CursExchange: '',
    Value: '',
    Datex: '',
  };

  const { data, setData, reset } = useForm(initialData);

  // API call function
  const storeData = useCallback(async () => {
    const url = '/api/demo/currency';
    return callAPI({
      url,
      method: 'POST',
      token: true,
      data: data,
    });
  }, [data]);

  // Handle form submission
  const handleSubmit = async () => {
    if (isLoading) return;

    setIsLoading(true);
    setErrors({});

    try {
      const response = await storeData();

      if (response.error) {
        setErrors(response.data || {});
        showErrorToast('Failed to submit. Please check form inputs.');
      } else if (response.data?.meta?.code === 200) {
        showSuccessToast(response.data.meta.message || 'Data created successfully');

        // Reset form and close modal after success
        setTimeout(() => {
          handleCloseModal();
          if (refreshFunction) {
            refreshFunction();
          }
        }, 1000);
      } else {
        showErrorToast('Unexpected error occurred');
      }
    } catch (error) {
      console.error('Submit error:', error);
      showErrorToast('Failed to submit data');
    } finally {
      setIsLoading(false);
    }
  };

  // Handle modal close
  const handleCloseModal = useCallback(() => {
    if (isLoading) return;

    setErrors({});
    setData(initialData);
    onOpenChange();
  }, [isLoading, setData, onOpenChange]);

  // Handle currency input change
  const handleCurrencyChange = (value) => {
    setData('Currency', value);
    if (errors.Currency) {
      setErrors(prev => ({ ...prev, Currency: null }));
    }
  };
  const handleCursExchangeChange = (value) => {
    setData('CursExchange', value);
    if (errors.CursExchange) {
      setErrors(prev => ({ ...prev, CursExchange: null }));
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
      setErrors(prev => ({ ...prev, Datex: null }));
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

  // Format value for display with thousand separators
  const formatDisplayValue = (value) => {
    if (!value) return '';
    return new Intl.NumberFormat('id-ID').format(value);
  };

  return (
    <>
      <Button
        color="primary"
        className="bg-[#366175] text-white shadow-lg"
        variant="solid"
        size="sm"
        startContent={<IconPlus size={16} />}
        onPress={onOpen}
      >
        Add
      </Button>

      <Modal
        isOpen={isOpen}
        onOpenChange={handleCloseModal}
        placement="center"
        backdrop="blur"
        // classNames={{
        //   backdrop: "bg-gradient-to-t from-zinc-900 to-zinc-900/10 backdrop-opacity-20"
        // }}
      >
        <ModalContent>
          {(onClose) => (
            <>
              <ModalHeader className="flex flex-col gap-1">
                <h2 className="text-xl font-semibold">Add Currency</h2>
              </ModalHeader>

              <Divider />

              <ModalBody className="py-6">
                <div className="space-y-6 flex flex-col">
                  {/* Currency Field */}
                  <div className="space-y-2">
                    <Input
                      label="Currency"
                      labelPlacement='outside'
                      placeholder="Enter currency code (e.g., USD, EUR)"
                      value={data.Currency}
                      onValueChange={handleCurrencyChange}
                      isInvalid={!!errors.Currency}
                      errorMessage={errors.Currency}
                      variant="bordered"
                      size="md"
                    />
                  </div>
                  {/* Currency Field */}
                  <div className="space-y-2">
                    <Input
                      label="Currency Code"
                      labelPlacement='outside'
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
                      labelPlacement='outside'
                      placeholder="Enter currency value"
                      value={formatDisplayValue(data.Value)}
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
                        label: "font-medium",
                        input: "text-sm",
                      }}
                    />
                  </div>
                </div>
              </ModalBody>

              <ModalFooter>
                <Button
                  variant="light"
                  onPress={handleCloseModal}
                  isDisabled={isLoading}
                >
                  Cancel
                </Button>
                <Button
                  color="primary"
                  onPress={handleSubmit}
                  isLoading={isLoading}
                  spinner={<Spinner size="sm" color="white" />}
                >
                  {isLoading ? 'Submitting...' : 'Submit'}
                </Button>
              </ModalFooter>
            </>
          )}
        </ModalContent>
      </Modal>
    </>
  );
};

export { Create };
