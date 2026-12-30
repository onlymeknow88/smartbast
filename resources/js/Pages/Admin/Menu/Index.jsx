import {
    Button,
    Input,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Select,
    SelectItem,
    Switch,
    useDisclosure,
} from '@heroui/react';
import { IconMenu2, IconPlus, IconRefresh, IconSearch } from '@tabler/icons-react';
import { ChevronRight, Edit2, FileText, FolderOpen, Trash2 } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import {
    flexRender,
    getCoreRowModel,
    getFilteredRowModel,
    getPaginationRowModel,
    useReactTable,
} from '@tanstack/react-table';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/Components/ui/table';

import AppLayout from '@/Layouts/AppLayout';
import HeaderTitle from '@/Components/HeaderTitle';
import axios from 'axios';
import { toast } from 'sonner';

// ─── Badge ────────────────────────────────────────────────────────────────────
function Badge({ children, color = 'blue' }) {
    const colors = {
        blue:   { bg: '#eff6ff', text: '#1d4ed8' },
        green:  { bg: '#f0fdf4', text: '#15803d' },
        amber:  { bg: '#fffbeb', text: '#b45309' },
        gray:   { bg: '#f1f5f9', text: '#475569' },
        purple: { bg: '#f5f3ff', text: '#7c3aed' },
    };
    const { bg, text } = colors[color] || colors.blue;
    return (
        <span style={{
            display: 'inline-block', padding: '2px 8px', borderRadius: '99px',
            backgroundColor: bg, color: text, fontSize: '11px', fontWeight: 700, whiteSpace: 'nowrap',
        }}>
            {children}
        </span>
    );
}

// ─── Action Buttons ───────────────────────────────────────────────────────────
function ActionBtns({ onEdit, onDelete }) {
    return (
        <div style={{ display: 'inline-flex', gap: '2px' }}>
            <button onClick={onEdit} title="Edit" style={{
                background: 'none', border: 'none', cursor: 'pointer',
                color: '#3b82f6', padding: '5px', borderRadius: '6px',
                display: 'flex', alignItems: 'center',
            }}
                onMouseEnter={e => e.currentTarget.style.backgroundColor = '#eff6ff'}
                onMouseLeave={e => e.currentTarget.style.backgroundColor = 'transparent'}
            >
                <Edit2 size={14} />
            </button>
            <button onClick={onDelete} title="Hapus" style={{
                background: 'none', border: 'none', cursor: 'pointer',
                color: '#ef4444', padding: '5px', borderRadius: '6px',
                display: 'flex', alignItems: 'center',
            }}
                onMouseEnter={e => e.currentTarget.style.backgroundColor = '#fef2f2'}
                onMouseLeave={e => e.currentTarget.style.backgroundColor = 'transparent'}
            >
                <Trash2 size={14} />
            </button>
        </div>
    );
}

// ─── Constants ────────────────────────────────────────────────────────────────
const TYPES = ['demo', 'vendor', 'system-admin'];
const emptyForm = {
    name: '', title: '', url: '', icon: 'IconDashboard',
    parent_id: '', order: 0, type: 'demo', group_label: '', is_active: true,
};

// ─── Main Page ────────────────────────────────────────────────────────────────
export default function Index(props) {
    const [menus, setMenus] = useState([]);
    const [loading, setLoading] = useState(false);
    const [search, setSearch] = useState('');
    const [form, setForm] = useState(emptyForm);
    const [editId, setEditId] = useState(null);
    const [deleteTarget, setDeleteTarget] = useState(null);
    const [submitting, setSubmitting] = useState(false);

    const { isOpen: isFormOpen, onOpen: onFormOpen, onOpenChange: onFormOpenChange } = useDisclosure();
    const { isOpen: isDeleteOpen, onOpen: onDeleteOpen, onOpenChange: onDeleteOpenChange } = useDisclosure();

    const fetchMenus = useCallback(async () => {
        setLoading(true);
        try {
            const res = await axios.get('/api/demo/menu', {
                params: { search },
                headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
            });
            setMenus(res.data.result);
        } catch {
            toast.error('Failed to load menus');
        } finally {
            setLoading(false);
        }
    }, [search]);

    useEffect(() => { fetchMenus(); }, [fetchMenus]);

    // Flatten menus into parent + child rows
    const rows = useMemo(() => {
        const parents = menus.filter(m => !m.parent_id);
        const flat = [];
        parents.forEach(parent => {
            const children = menus.filter(m => m.parent_id === parent.id);
            flat.push({ ...parent, _type: 'parent', _childCount: children.length });
            children.forEach(child => {
                flat.push({ ...child, _type: 'child', _parentTitle: parent.title });
            });
        });
        return flat;
    }, [menus]);

    const parentMenus = menus.filter(m => !m.parent_id);

    const handleOpenCreate = () => { setEditId(null); setForm(emptyForm); onFormOpen(); };

    const handleOpenEdit = (menu) => {
        setEditId(menu.id);
        setForm({
            name: menu.name, title: menu.title, url: menu.url ?? '',
            icon: menu.icon ?? '', parent_id: menu.parent_id ?? '',
            order: menu.order, type: menu.type,
            group_label: menu.group_label ?? '', is_active: menu.is_active,
        });
        onFormOpen();
    };

    const handleOpenDelete = (menu) => { setDeleteTarget(menu); onDeleteOpen(); };

    const handleSubmit = async (onClose) => {
        if (!form.name.trim() || !form.title.trim()) return toast.error('Name and Title are required');
        setSubmitting(true);
        try {
            const payload = { ...form, parent_id: form.parent_id || null };
            if (editId) {
                await axios.post(`/api/demo/menu/${editId}`, payload, {
                    headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
                });
                toast.success('Menu updated');
            } else {
                await axios.post('/api/demo/menu', payload, {
                    headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
                });
                toast.success('Menu created');
            }
            fetchMenus();
            onClose();
        } catch (e) {
            toast.error(e.response?.data?.meta?.message || 'Failed to save menu');
        } finally {
            setSubmitting(false);
        }
    };

    const handleDelete = async (onClose) => {
        setSubmitting(true);
        try {
            await axios.delete(`/api/demo/menu/${deleteTarget.id}/destroy`, {
                headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
            });
            toast.success('Menu deleted');
            fetchMenus();
            onClose();
        } catch {
            toast.error('Failed to delete menu');
        } finally {
            setSubmitting(false);
        }
    };

    const columns = useMemo(() => [
        {
            id: 'title',
            header: 'Menu / Sub-Menu',
            cell: ({ row }) => {
                const item = row.original;
                if (item._type === 'parent') {
                    return (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                            <FolderOpen size={15} style={{ color: '#f59e0b', flexShrink: 0 }} />
                            <div>
                                <div style={{ fontWeight: 700, color: '#0f172a', fontSize: '13px' }}>{item.title}</div>
                                <code style={{ fontSize: '10px', color: '#94a3b8' }}>{item.name}</code>
                            </div>
                        </div>
                    );
                }
                return (
                    <div style={{ display: 'flex', alignItems: 'center', gap: '6px', paddingLeft: '24px' }}>
                        <ChevronRight size={11} style={{ color: '#94a3b8', flexShrink: 0 }} />
                        <FileText size={13} style={{ color: '#3b82f6', flexShrink: 0 }} />
                        <div>
                            <div style={{ fontSize: '13px', color: '#2563eb' }}>{item.title}</div>
                            <code style={{ fontSize: '10px', color: '#cbd5e1' }}>{item.name}</code>
                        </div>
                    </div>
                );
            },
        },
        {
            id: 'group_label',
            header: 'Group',
            cell: ({ row }) => (
                <span style={{ fontSize: '12px', color: '#64748b' }}>{row.original.group_label || '—'}</span>
            ),
        },
        {
            id: 'type',
            header: 'Type',
            cell: ({ row }) => (
                <Badge color={row.original.type === 'demo' ? 'blue' : 'purple'}>
                    {row.original.type}
                </Badge>
            ),
        },
        {
            id: 'url',
            header: 'URL',
            cell: ({ row }) => (
                <code style={{ fontSize: '11px', color: '#94a3b8' }}>{row.original.url || '—'}</code>
            ),
        },
        {
            id: 'order',
            header: 'Order',
            cell: ({ row }) => (
                <span style={{ fontSize: '12px', color: '#64748b' }}>{row.original.order ?? 0}</span>
            ),
        },
        {
            id: 'is_active',
            header: 'Active',
            cell: ({ row }) => (
                <Badge color={row.original.is_active ? 'green' : 'gray'}>
                    {row.original.is_active ? 'Active' : 'Inactive'}
                </Badge>
            ),
        },
        {
            id: 'actions',
            header: '',
            cell: ({ row }) => (
                <div style={{ textAlign: 'right' }}>
                    <ActionBtns
                        onEdit={() => handleOpenEdit(row.original)}
                        onDelete={() => handleOpenDelete(row.original)}
                    />
                </div>
            ),
        },
    // eslint-disable-next-line react-hooks/exhaustive-deps
    ], [menus]);

    const table = useReactTable({
        data: rows,
        columns,
        getCoreRowModel: getCoreRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
        getPaginationRowModel: getPaginationRowModel(),
        initialState: { pagination: { pageSize: 100 } },
    });

    return (
        <div className="flex flex-col w-full">
            <div className="flex flex-col items-start justify-between mb-6 gap-y-4 lg:flex-row lg:items-center">
                <HeaderTitle color={true} title={props.page_settings.title} subtitle={props.page_settings.subtitle} icon={IconMenu2} />
            </div>

            {/* Toolbar */}
            <div className="flex flex-col gap-4 lg:flex-row lg:items-center mb-4">
                <Input placeholder="Search menus..." value={search} onValueChange={setSearch}
                    startContent={<IconSearch size={16} />} className="w-full lg:w-80"
                    isClearable onClear={() => setSearch('')} />
                <Button color="primary" startContent={<IconPlus size={16} />} onPress={handleOpenCreate}>
                    Add Menu
                </Button>
                <Button isIconOnly variant="flat" onPress={fetchMenus}>
                    <IconRefresh size={16} />
                </Button>
            </div>

            {/* Table */}
            <div className="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                <Table>
                    <TableHeader>
                        {table.getHeaderGroups().map(hg => (
                            <TableRow key={hg.id} className="bg-slate-50 hover:bg-slate-50">
                                {hg.headers.map(h => (
                                    <TableHead key={h.id} className="font-bold text-slate-500 uppercase tracking-wide text-xs py-3 px-4">
                                        {flexRender(h.column.columnDef.header, h.getContext())}
                                    </TableHead>
                                ))}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {loading ? (
                            <TableRow>
                                <TableCell colSpan={columns.length} className="text-center py-12 text-slate-400">
                                    Loading menus...
                                </TableCell>
                            </TableRow>
                        ) : table.getRowModel().rows.length > 0 ? (
                            table.getRowModel().rows.map(row => {
                                const isParent = row.original._type === 'parent';
                                return (
                                    <TableRow key={row.id}
                                        className={isParent ? 'bg-slate-50/50 hover:bg-slate-100/50' : 'bg-white hover:bg-blue-50/30'}
                                        style={{ borderBottom: isParent ? '1px solid #f1f5f9' : '1px solid #f8fafc' }}
                                    >
                                        {row.getVisibleCells().map(cell => (
                                            <TableCell key={cell.id} className={isParent ? 'py-3 px-4' : 'py-2 px-4'}>
                                                {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                            </TableCell>
                                        ))}
                                    </TableRow>
                                );
                            })
                        ) : (
                            <TableRow>
                                <TableCell colSpan={columns.length} className="text-center py-12 text-slate-400 text-sm">
                                    No menus found. Click "Add Menu" to get started.
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>

            {/* Form Modal */}
            <Modal isOpen={isFormOpen} onOpenChange={onFormOpenChange} isDismissable={false} size="lg">
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader>{editId ? 'Edit Menu' : 'Add Menu'}</ModalHeader>
                            <ModalBody className="grid grid-cols-2 gap-3">
                                <Input label="Name (internal)" value={form.name}
                                    onValueChange={v => setForm(f => ({ ...f, name: v }))} isRequired />
                                <Input label="Title (display)" value={form.title}
                                    onValueChange={v => setForm(f => ({ ...f, title: v }))} isRequired />
                                <Input label="URL" value={form.url}
                                    onValueChange={v => setForm(f => ({ ...f, url: v }))} />
                                <Input label="Icon" value={form.icon}
                                    onValueChange={v => setForm(f => ({ ...f, icon: v }))} />
                                <Input label="Group Label" value={form.group_label}
                                    onValueChange={v => setForm(f => ({ ...f, group_label: v }))} />
                                <Input label="Order" type="number" value={String(form.order)}
                                    onValueChange={v => setForm(f => ({ ...f, order: parseInt(v) || 0 }))} />
                                <Select label="Type" selectedKeys={[form.type]}
                                    onSelectionChange={keys => setForm(f => ({ ...f, type: [...keys][0] }))}>
                                    {TYPES.map(t => <SelectItem key={t}>{t}</SelectItem>)}
                                </Select>
                                <Select label="Parent Menu"
                                    placeholder="None (top-level)"
                                    selectedKeys={form.parent_id ? [String(form.parent_id)] : []}
                                    onSelectionChange={keys => setForm(f => ({ ...f, parent_id: [...keys][0] || '' }))}>
                                    <SelectItem key="">None (top-level)</SelectItem>
                                    {parentMenus.filter(m => m.id !== editId).map(m => (
                                        <SelectItem key={String(m.id)}>{m.title}</SelectItem>
                                    ))}
                                </Select>
                                <div className="col-span-2 flex items-center gap-2">
                                    <Switch isSelected={form.is_active}
                                        onValueChange={v => setForm(f => ({ ...f, is_active: v }))} />
                                    <span className="text-sm">Active</span>
                                </div>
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

            {/* Delete Modal */}
            <Modal isOpen={isDeleteOpen} onOpenChange={onDeleteOpenChange}>
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader>Delete Menu</ModalHeader>
                            <ModalBody>
                                <p>Hapus menu <strong>{deleteTarget?.title}</strong>? Child menus dan permissions terkait juga akan terhapus.</p>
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

Index.layout = (page) => <AppLayout children={page} title="Menus" />;
