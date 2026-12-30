import { Button, Spinner } from '@heroui/react';
import { IconKey, IconRefresh } from '@tabler/icons-react';
import RolePermissionTable, { PERMISSION_COLS } from './Partials/RolePermissionTable';
import { useCallback, useEffect, useRef, useState } from 'react';

import AppLayout from '@/Layouts/AppLayout';
import HeaderTitle from '@/Components/HeaderTitle';
import axios from 'axios';
import { toast } from 'sonner';

const SEP = '::';

export default function Index(props) {
    const [roles, setRoles] = useState([]);
    const [menus, setMenus] = useState([]);
    // perms: { "roleId::menuId::field": bool }
    const [perms, setPerms] = useState({});
    const [changedKeys, setChangedKeys] = useState(new Set());
    const [loading, setLoading] = useState(false);
    const [saving, setSaving] = useState(false);
    const originalPerms = useRef({});

    const fetchMatrix = useCallback(async () => {
        setLoading(true);
        try {
            const res = await axios.get('/api/demo/role-permission/matrix', {
                headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
            });
            const { roles: r, menus: m, permissions: p } = res.data.result;
            setRoles(r);
            setMenus(m);

            // Build flat perms map using :: separator
            const map = {};
            r.forEach(role => {
                m.forEach(menu => {
                    const existing = p[`${role.id}:${menu.id}`];
                    PERMISSION_COLS.forEach(({ field }) => {
                        map[`${role.id}${SEP}${menu.id}${SEP}${field}`] = existing ? !!existing[field] : false;
                    });
                });
            });
            setPerms(map);
            originalPerms.current = { ...map };
            setChangedKeys(new Set());
        } catch {
            toast.error('Failed to load matrix');
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => { fetchMatrix(); }, [fetchMatrix]);

    const getPermValue = (roleId, menuId, field) => {
        return perms[`${roleId}${SEP}${menuId}${SEP}${field}`] ?? false;
    };

    const handleToggle = (roleId, menuId, field) => {
        const key = `${roleId}${SEP}${menuId}${SEP}${field}`;
        const newVal = !perms[key];

        setPerms(prev => ({ ...prev, [key]: newVal }));
        setChangedKeys(prev => {
            const next = new Set(prev);
            if (originalPerms.current[key] === newVal) {
                next.delete(key);
            } else {
                next.add(key);
            }
            return next;
        });
    };

    // Toggle all permissions for a role across all menus
    const handleToggleRoleAll = (roleId) => {
        const roleKeys = Object.keys(perms).filter(k => k.startsWith(`${roleId}${SEP}`));
        const allOn = roleKeys.every(k => perms[k]);
        const newVal = !allOn;

        setPerms(prev => {
            const next = { ...prev };
            roleKeys.forEach(k => { next[k] = newVal; });
            return next;
        });
        setChangedKeys(prev => {
            const next = new Set(prev);
            roleKeys.forEach(k => {
                if (originalPerms.current[k] === newVal) {
                    next.delete(k);
                } else {
                    next.add(k);
                }
            });
            return next;
        });
    };

    const handleEditRole = (role) => {
        // Redirect to roles page with edit intent — or show inline modal
        // For now open roles page
        window.location.href = route('demo.roles.index');
    };

    const handleDeleteRole = async (roleId, roleName) => {
        if (!confirm(`Hapus role "${roleName}"? Semua permission terkait akan ikut terhapus.`)) return;
        try {
            await axios.delete(`/api/demo/role/${roleId}/destroy`, {
                headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
            });
            toast.success(`Role "${roleName}" berhasil dihapus`);
            fetchMatrix();
        } catch {
            toast.error('Gagal menghapus role');
        }
    };

    const handleSave = async () => {
        if (changedKeys.size === 0) return toast.info('Tidak ada perubahan');
        setSaving(true);

        // Group changed permissions by role using :: separator
        const byRole = {};
        changedKeys.forEach(key => {
            const [roleId, menuId, field] = key.split(SEP);
            if (!byRole[roleId]) byRole[roleId] = {};
            if (!byRole[roleId][menuId]) byRole[roleId][menuId] = {};
            byRole[roleId][menuId][field] = perms[key];
        });

        try {
            for (const [roleId, menuMap] of Object.entries(byRole)) {
                // For each menu, merge changed fields with current values
                const permissions = Object.entries(menuMap).map(([menuId, changedFields]) => ({
                    menu_id:      parseInt(menuId),
                    can_view:     changedFields.can_view     ?? getPermValue(roleId, menuId, 'can_view'),
                    can_create:   changedFields.can_create   ?? getPermValue(roleId, menuId, 'can_create'),
                    can_edit:     changedFields.can_edit     ?? getPermValue(roleId, menuId, 'can_edit'),
                    can_delete:   changedFields.can_delete   ?? getPermValue(roleId, menuId, 'can_delete'),
                    can_approval: changedFields.can_approval ?? getPermValue(roleId, menuId, 'can_approval'),
                }));

                await axios.post(`/api/demo/role-permission/${roleId}/bulk-update`, { permissions }, {
                    headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
                });
            }

            toast.success('Permission berhasil disimpan');
            originalPerms.current = { ...perms };
            setChangedKeys(new Set());
        } catch {
            toast.error('Gagal menyimpan permission');
        } finally {
            setSaving(false);
        }
    };

    const handleDiscard = () => {
        setPerms({ ...originalPerms.current });
        setChangedKeys(new Set());
    };

    return (
        <div className="flex flex-col w-full">
            <div className="flex flex-col items-start justify-between mb-6 gap-y-4 lg:flex-row lg:items-center bg-white/80 backdrop-blur-sm rounded-xl px-4 py-3">
                <HeaderTitle color={false} title={props.page_settings.title} subtitle={props.page_settings.subtitle} icon={IconKey} />
                <div className="flex items-center gap-2">
                    {changedKeys.size > 0 && (
                        <>
                            <span className="text-sm text-amber-600 font-medium">
                                {changedKeys.size} perubahan belum disimpan
                            </span>
                            <Button variant="flat" size="sm" onPress={handleDiscard}>Discard</Button>
                            <Button color="primary" size="sm" isLoading={saving} onPress={handleSave}>
                                Simpan Perubahan
                            </Button>
                        </>
                    )}
                    <Button isIconOnly variant="flat" size="sm" onPress={fetchMatrix}>
                        <IconRefresh size={16} />
                    </Button>
                </div>
            </div>

            {loading ? (
                <div className="flex justify-center py-20"><Spinner size="lg" /></div>
            ) : (
                <div className="bg-white rounded-xl shadow-sm border border-default-200 overflow-hidden">
                    <RolePermissionTable
                        roles={roles}
                        menus={menus}
                        getPermValue={getPermValue}
                        onToggle={handleToggle}
                        onToggleRoleAll={handleToggleRoleAll}
                        changedKeys={changedKeys}
                        onEditRole={handleEditRole}
                        onDeleteRole={handleDeleteRole}
                    />
                </div>
            )}
        </div>
    );
}

Index.layout = (page) => <AppLayout children={page} title="Role Permissions" />;
