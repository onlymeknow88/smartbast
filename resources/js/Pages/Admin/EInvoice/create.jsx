import { Button, Input, Select, SelectItem, useDisclosure } from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useCallback, useState } from 'react';

import CustomModal from '@/Components/CustomModal';
import { IconPlus } from '@tabler/icons-react';
import callAPI from '@/config/callAPI';
import { useForm } from '@inertiajs/react';

export function Create({ refreshFunction }) {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const { data, setData } = useForm({
        VendorNo: '',
        Abbreviation: '',
        UserName: '',
        VendorName: '',
        Password: '',
        Email: '',
        EmailPIC: '',
    });
    const [errors, setErrors] = useState({});
    const [isLoading, setIsLoading] = useState(false);

    // API call function
    const storeData = useCallback(async () => {
        const url = '/api/demo/einvoice';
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

            // Refresh data table
            if (refreshFunction) {
              refreshFunction();
            }

            // Then close modal and reset form
            handleCloseModal();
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

    const handleCloseModal = () => {
        if (isLoading) return;

        setErrors({});
        setData({
            VendorNo: '',
            Abbreviation: '',
            UserName: '',
            VendorName: '',
            Password: '',
            Email: '',
            EmailPIC: '',
        });
        onOpenChange();
    };

    return (
        <>
            <Button
                color="primary"
                className="bg-[#366175] text-white shadow-lg"
                variant="solid"
                size="md"
                startContent={<IconPlus size={16} />}
                onPress={onOpen}
            >
                Add
            </Button>
            <CustomModal
            isDismissable={false}
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                title="Add User"
                textBlack={true}
                hideCloseButton
                footerContent={
                    <div className="flex flex-row">
                        <Button variant="ghost" className="mr-2" onClick={handleCloseModal} isDisabled={isLoading}>
                            Close
                        </Button>
                        <Button variant="solid" color="primary" onClick={handleSubmit} isLoading={isLoading}>
                            Submit
                        </Button>
                    </div>
                }
            >
                <div>
                    <div className="grid gap-4">
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="Vendor No"
                                    labelPlacement="outside"
                                    id="VendorNo"
                                    type="text"
                                    name="VendorNo"
                                    value={data.VendorNo}
                                    className={`${errors.VendorNo ? 'border-red-500' : ''} mt-1 block w-full`}
                                    autoComplete="name"
                                    placeholder=" "
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.VendorNo && <span className="text-red-500 text-sm">{errors.VendorNo}</span>}
                            </div>
                        </div>
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="Vendor Name"
                                    labelPlacement="outside"
                                    id="VendorName"
                                    type="text"
                                    name="VendorName"
                                    value={data.VendorName}
                                    className={`${errors.VendorName ? 'border-red-500' : ''} mt-1 block w-full`}
                                    autoComplete="name"
                                    placeholder=" "
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.VendorName && <span className="text-red-500 text-sm">{errors.VendorName}</span>}
                            </div>
                        </div>
                          <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="Abbreviation"
                                    labelPlacement="outside"
                                    placeholder=" "
                                    id="Abbreviation"
                                    type="text"
                                    name="Abbreviation"
                                    value={data.Abbreviation}
                                    className={`${errors.Abbreviation ? 'border-red-500' : ''} mt-1 block w-full`}
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.Abbreviation && <span className="text-red-500 text-sm">{errors.Abbreviation}</span>}
                            </div>

                        </div>
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="UserName"
                                    labelPlacement="outside"
                                    placeholder=" "
                                    id="UserName"
                                    type="text"
                                    name="UserName"
                                    value={data.UserName}
                                    className={`${errors.UserName ? 'border-red-500' : ''} mt-1 block w-full`}
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.UserName && <span className="text-red-500 text-sm">{errors.UserName}</span>}
                            </div>

                        </div>

                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="Email"
                                    placeholder=" "
                                    labelPlacement="outside"
                                    id="Email"
                                    type="text"
                                    name="Email"
                                    value={data.Email}
                                    className={`${errors.Email ? 'border-red-500' : ''} mt-1 block w-full`}
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.Email && <span className="text-red-500 text-sm">{errors.Email}</span>}
                            </div>
                        </div>
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="EmailPIC"
                                    placeholder=" "
                                    labelPlacement="outside"
                                    id="EmailPIC"
                                    type="text"
                                    name="EmailPIC"
                                    value={data.EmailPIC}
                                    className={`${errors.EmailPIC ? 'border-red-500' : ''} mt-1 block w-full`}
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.EmailPIC && <span className="text-red-500 text-sm">{errors.EmailPIC}</span>}
                            </div>
                        </div>
                    </div>
                </div>
            </CustomModal>
        </>
    );
}
