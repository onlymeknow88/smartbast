import { Button, Input, Select, SelectItem, Spinner, useDisclosure } from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useCallback, useEffect, useState } from 'react';

import CustomModal from '@/Components/CustomModal';
import { IconPlus } from '@tabler/icons-react';
import axios from 'axios';
import callAPI from '@/config/callAPI';
import { useForm } from '@inertiajs/react';

export function Create({ refreshFunction }) {
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const { data, setData } = useForm({
        name: '',
        username: '',
        password: '',
        email: '',
        role_id: [],
        is_active: '1',
    });
    const [errors, setErrors] = useState({});
    const [isLoading, setIsLoading] = useState(false);
    const [roles, setRoles] = useState([]);
    const [emailError, setEmailError] = useState('');
    const [emailChecking, setEmailChecking] = useState(false);

    useEffect(() => {
        axios.get('/api/demo/role', {
            params: { load: 100 },
            headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        }).then(res => setRoles(res.data.result.data || res.data.result));
    }, []);

    // Cek employee via EmpDB API
    const checkEmployeeEmail = async (email) => {
        if (!email || !email.includes('@')) return;
        setEmailChecking(true);
        setEmailError('');
        try {
            const res = await callAPI({
                url: '/api/demo/user/check-employee?email=' + encodeURIComponent(email),
                method: 'GET',
                token: true,
            });
            if (res.error) {
                setEmailError(res.message || 'Employee not found or has resigned.');
            } else {
                setEmailError('');
                // Auto-fill name if empty
                if (!data.name && res.data?.result?.name) {
                    setData('name', res.data.result.name);
                }
            }
        } catch {
            setEmailError('Failed to check employee data.');
        } finally {
            setEmailChecking(false);
        }
    };

    // API call function
    const storeData = useCallback(async () => {
        const url = '/api/demo/user';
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

        // Block submit jika ada email error
        if (emailError) {
            showErrorToast(emailError);
            setIsLoading(false);
            return;
        }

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

    // const handleCloseModal = useCallback(() => {
    //     if (isLoading) return;

    //     setErrors({});
    //     setData(initialData);
    //     onOpenChange();
    //   }, [isLoading, setData, onOpenChange]);

    const handleCloseModal = () => {
        setErrors({});
        setEmailError('');
        setData({
            name: '',
            username: '',
            password: '',
            email: '',
            role_id: [],
            is_active: '1',
        });
        onOpenChange(false);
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
                        <Button variant="ghost" onPress={handleCloseModal} className="mr-2">
                            Close
                        </Button>
                        <Button variant="solid" color="primary" onClick={handleSubmit}>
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
                                    label="Nama"
                                    labelPlacement="outside"
                                    id="name"
                                    type="text"
                                    name="name"
                                    value={data.name}
                                    className={`${errors.name ? 'border-red-500' : ''} mt-1 block w-full`}
                                    autoComplete="name"
                                    placeholder="Jhon Doe Example"
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.name && <span className="text-red-500 text-sm">{errors.name}</span>}
                            </div>
                        </div>
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="Username"
                                    labelPlacement="outside"
                                    placeholder=" "
                                    id="username"
                                    type="text"
                                    name="username"
                                    value={data.username}
                                    className={`${errors.username ? 'border-red-500' : ''} mt-1 block w-full`}
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.username && <span className="text-red-500 text-sm">{errors.username}</span>}
                                <span className='text-sm text-gray-500'>Note: untuk akun Demo username menggunakan email </span>
                            </div>

                        </div>
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="Email"
                                    placeholder=" "
                                    labelPlacement="outside"
                                    id="email"
                                    type="text"
                                    name="email"
                                    value={data.email}
                                    className={`${errors.email || emailError ? 'border-red-500' : ''} mt-1 block w-full`}
                                    onChange={(e) => {
                                        setData(e.target.name, e.target.value);
                                        setEmailError('');
                                    }}
                                    onBlur={(e) => checkEmployeeEmail(e.target.value)}
                                    endContent={emailChecking ? <Spinner size="sm" /> : null}
                                />
                                {errors.email && <span className="text-red-500 text-sm">{errors.email}</span>}
                                {emailError && <span className="text-red-500 text-sm">{emailError}</span>}
                            </div>
                        </div>
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Select
                                    className="max-w-xs"
                                    label="Role"
                                    labelPlacement="outside"
                                    placeholder="Pilih Role"
                                    selectionMode="multiple"
                                    selectedKeys={new Set(data.role_id.map(String))}
                                    onSelectionChange={(keys) => {
                                        const selectedKeys = Array.from(keys);
                                        setData('role_id', selectedKeys);
                                    }}
                                >
                                    {roles.map(role => (
                                        <SelectItem key={String(role.id)} value={String(role.id)}>
                                            {role.name}
                                        </SelectItem>
                                    ))}
                                </Select>
                            </div>
                        </div>
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Select
                                    label="Status Aktif"
                                    labelPlacement="outside"
                                    placeholder="Pilih Status"
                                    selectedKeys={[String(data.is_active ?? '1')]}
                                    onSelectionChange={(keys) => {
                                        const selectedKey = Array.from(keys)[0];
                                        setData('is_active', selectedKey);
                                    }}
                                >
                                    <SelectItem key="1" value="1">Aktif</SelectItem>
                                    <SelectItem key="0" value="0">Tidak Aktif</SelectItem>
                                </Select>
                            </div>
                        </div>
                    </div>
                </div>
            </CustomModal>
        </>
    );
}
