import { Button, Chip, Input, Modal, ModalBody, ModalContent, ModalFooter, ModalHeader, Spinner, Table, TableBody, TableCell, TableColumn, TableHeader, TableRow, useDisclosure } from '@heroui/react';
import { IconPencil, IconPlus, IconSearch, IconTrash } from '@tabler/icons-react';
import { useCallback, useEffect, useState } from 'react';

import AppLayout from '@/Layouts/AppLayout';
import HeaderTitle from '@/Components/HeaderTitle';
import { IconShield } from '@tabler/icons-react';
import axios from 'axios';
import { toast } from 'sonner';
import { usePage } from '@inertiajs/react';

export default function Index(props) {
    const [roles, setRoles] = useState([]);
    const [loading, setLoading] = useState(false);
    const [search, setSearch] = useState('');
    const [form, setForm] = useState({ name: '' });
    const [editId, setEditId] = useState(null);
    const [deleteId, setDeleteId] = useState(null);
    const [submitting, setSubmitting] = useState(false);

    const { isOpen: isFormOpen, onOpen: onFormOpen, onOpenChange: onFormOpenChange } = useDisclosure();
    const { isOpen: isDeleteOpen, onOpen: onDeleteOpen, onOpenChange: onDeleteOpenChange } = useDisclosure();

    const fetchRoles = useCallback(async () => {
        setLoading(true);
        try {
            const res = await axios.get('/api/demo/role', {
                params: { search, load: 100 },
                headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
            });
            setRoles(res.data.result.data || res.data.result);
        } catch {
            toast.error('Failed to load roles');
        } finally {
            setLoading(false);
        }
    }, [search]);

    useEffect(() => { fetchRoles(); }, [fetchRoles]);

    const handleOpenCreate = () => {
        setEditId(null);
        setForm({ name: '' });
        onFormOpen();
    };

    const handleOpenEdit = (role) => {
        setEditId(role.id);
        setForm({ name: role.name });
        onFormOpen();
    };

    const handleOpenDelete = (id) => {
        setDeleteId(id);
        onDeleteOpen();
    };

    const handleSubmit = async (onClose) => {
        if (!form.name.trim()) return toast.error('Name is required');
        setSubmitting(true);
        try {
            if (editId) {
                await axios.post(`/api/demo/role/${editId}`, form, {
                    headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
                });
                toast.success('Role updated');
            } else {
                await axios.post('/api/demo/role', form, {
                    headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
                });
                toast.success('Role created');
            }
            fetchRoles();
            onClose();
        } catch (e) {
            toast.error(e.response?.data?.meta?.message || 'Failed to save role');
        } finally {
            setSubmitting(false);
        }
    };

    const handleDelete = async (onClose) => {
        setSubmitting(true);
        try {
            await axios.delete(`/api/demo/role/${deleteId}/destroy`, {
                headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
            });
            toast.success('Role deleted');
            fetchRoles();
            onClose();
        } catch {
            toast.error('Failed to delete role');
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <div className="flex flex-col w-full">
            <div className="flex flex-col items-start justify-between mb-6 gap-y-4 lg:flex-row lg:items-center">
                <HeaderTitle
                    color={true}
                    title={props.page_settings.title}
                    subtitle={props.page_settings.subtitle}
                    icon={IconShield}
                />
            </div>

            {/* Top bar */}
            <div className="flex flex-col gap-4 lg:flex-row lg:items-center mb-4">
                <Input
                    placeholder="Search roles..."
                    value={search}
                    onValueChange={setSearch}
                    startContent={<IconSearch size={16} />}
                    className="w-full lg:w-80"
                    isClearable
                    onClear={() => setSearch('')}
                />
                <Button color="primary" startContent={<IconPlus size={16} />} onPress={handleOpenCreate}>
                    Add Role
                </Button>
            </div>

<div className="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">

            <Table removeWrapper isStriped aria-label="Roles table">
                <TableHeader>
                    <TableColumn>#</TableColumn>
                    <TableColumn>Name</TableColumn>
                    <TableColumn>Slug</TableColumn>
                    <TableColumn>Users</TableColumn>
                    <TableColumn>Actions</TableColumn>
                </TableHeader>
                <TableBody
                    isLoading={loading}
                    loadingContent={<Spinner />}
                    emptyContent="No roles found"
                    items={roles}
                >
                    {(role) => (
                        <TableRow key={role.id}>
                            <TableCell>{roles.indexOf(role) + 1}</TableCell>
                            <TableCell className="font-medium">{role.name}</TableCell>
                            <TableCell>
                                <Chip size="sm" variant="flat" color="default">{role.slug}</Chip>
                            </TableCell>
                            <TableCell>
                                <Chip size="sm" variant="flat" color="primary">{role.users_count ?? 0} users</Chip>
                            </TableCell>
                            <TableCell>
                                <div className="flex items-center gap-2">
                                    <Button isIconOnly size="sm" variant="flat" color="warning" onPress={() => handleOpenEdit(role)}>
                                        <IconPencil size={14} />
                                    </Button>
                                    <Button isIconOnly size="sm" variant="flat" color="danger" onPress={() => handleOpenDelete(role.id)}>
                                        <IconTrash size={14} />
                                    </Button>
                                </div>
                            </TableCell>
                        </TableRow>
                    )}
                </TableBody>
            </Table>
</div>
            {/* Table */}

            {/* Create / Edit Modal */}
            <Modal isOpen={isFormOpen} onOpenChange={onFormOpenChange} isDismissable={false}>
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader>{editId ? 'Edit Role' : 'Add Role'}</ModalHeader>
                            <ModalBody>
                                <Input
                                    label="Role Name"
                                    placeholder="e.g. Admin, Finance, PM"
                                    value={form.name}
                                    onValueChange={(v) => setForm({ name: v })}
                                    isRequired
                                />
                            </ModalBody>
                            <ModalFooter>
                                <Button variant="light" onPress={onClose}>Cancel</Button>
                                <Button color="primary" isLoading={submitting} onPress={() => handleSubmit(onClose)}>
                                    {editId ? 'Update' : 'Create'}
                                </Button>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>

            {/* Delete Confirm Modal */}
            <Modal isOpen={isDeleteOpen} onOpenChange={onDeleteOpenChange}>
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader>Delete Role</ModalHeader>
                            <ModalBody>
                                <p>Are you sure you want to delete this role? This will also remove all associated permissions.</p>
                            </ModalBody>
                            <ModalFooter>
                                <Button variant="light" onPress={onClose}>Cancel</Button>
                                <Button color="danger" isLoading={submitting} onPress={() => handleDelete(onClose)}>Delete</Button>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>
        </div>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Roles" />;
