import { Button, Input, Select, SelectItem, Spinner, useDisclosure } from '@heroui/react';

import CustomModal from '@/Components/CustomModal';
import { IconPencil } from '@tabler/icons-react';
import axios from 'axios';
import callAPI from '@/config/callAPI';
import { toast } from 'sonner';
import { useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const Edit = ({ row, handleReload, refreshFunction }) => {
    const { data, setData } = useForm({
        name: row?.name || '',
        username: row?.username || '',
        password: '',
        email: row?.email || '',
        role_id: row?.roles ? row.roles.map(r => String(r.id)) : [],
        is_active: row?.is_active !== undefined ? String(row.is_active ? '1' : '0') : '1',
    });
    const [roles, setRoles] = useState([]);
    const [emailError, setEmailError] = useState('');
    const [emailChecking, setEmailChecking] = useState(false);

    useEffect(() => {
        axios.get('/api/demo/role', {
            params: { load: 100 },
            headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
        }).then(res => setRoles(res.data.result.data || res.data.result));
    }, []);

    const { isOpen, onOpen, onOpenChange } = useDisclosure();

    function updateData(submitData = data) {
        const url = '/api/demo/user/' + row?.id;

        return callAPI({
            url,
            method: 'POST',
            token: true,
            data: submitData,
        });
    }

    function checkUsername(username) {
        const url = '/api/demo/user/check-username?username=' + username;

        return callAPI({
            url,
            method: 'GET',
            token: true,
        });
    }

    const [errors, setErrors] = useState({});
    const [checkUsernameError, setCheckUsernameError] = useState('');

    const handleCheckUsername = async (e) => {
        const { name, value } = e.target;

        setData(name, value);

        const res = await checkUsername(value);

        if (res.error) {
            setCheckUsernameError(res.data);
        } else {
            setCheckUsernameError('');
        }
    };

    const handleUpdate = async () => {
        // Block update jika ada email error
        if (emailError) {
            toast.error(emailError);
            return;
        }
        const res = await updateData(data);

        if (res.error) {
            setErrors(res.data);
            toast.error(res.message);
        }

        if (res.data.meta.code === 200) {
            // setOpen(false);
            // toast.success(res.data.meta.message);

            if (refreshFunction) {
                refreshFunction();
                handleReload();
            }
        }
    };

    const handleCloseDialog = () => {
        setErrors({});
        setCheckUsernameError('');
        setEmailError('');
        setData({
            name: row?.name || '',
            username: row?.username || '',
            password: '',
            email: row?.email || '',
            role_id: row?.roles ? row.roles.map(r => String(r.id)) : [],
            is_active: row?.is_active !== undefined ? String(row.is_active ? '1' : '0') : '1',
        });
        onOpenChange(false);
    };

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
            }
        } catch {
            setEmailError('Failed to check employee data.');
        } finally {
            setEmailChecking(false);
        }
    };

    return (
        <>
            <Button isIconOnly size="sm" variant="flat" color="primary" onPress={onOpen} aria-label="Edit transaction">
                <IconPencil className="size-4" />
            </Button>
            <CustomModal
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                title="Update User"
                textBlack={true}
                hideCloseButton
                footerContent={
                    <div className="flex flex-row">
                        <Button variant="ghost" onPress={handleCloseDialog} className="mr-2">
                            Close
                        </Button>
                        <Button variant="solid" color="primary" onClick={handleUpdate}>
                            Update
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
                                    id="username"
                                    type="text"
                                    name="username"
                                    value={data.username}
                                    className={`${errors.username ? 'border-red-500' : ''} mt-1 block w-full`}
                                    onChange={(e) => setData(e.target.name, e.target.value)}
                                />
                                {errors.username && <span className="text-red-500 text-sm">{errors.username}</span>}
                            </div>
                        </div>
                        <div className="flex items-center space-x-2">
                            <div className="grid flex-1 gap-2">
                                <Input
                                    label="Email"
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
export { Edit };
