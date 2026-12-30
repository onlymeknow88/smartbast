import { useMemo } from 'react';

/**
 * Hook to check permissions from localStorage (set by ProtectedRoute after validate-token).
 *
 * Usage:
 *   const { can } = usePermission();
 *   can('demo.dashboard', 'can_view')  // returns true/false
 *   isSystemAdmin                          // true if user has system-admin role
 *
 * permissions === null  → not yet loaded (ProtectedRoute still running validate-token)
 * permissions === {}    → loaded but empty (no permissions granted)
 */
export function usePermission() {
    const raw = localStorage.getItem('permissions');
    const isSystemAdmin = localStorage.getItem('is_system_admin') === 'true';

    const permissions = useMemo(() => {
        if (!raw) return null; // not yet loaded
        try {
            return JSON.parse(raw);
        } catch {
            return null;
        }
    }, [raw]);

    const can = (menuName, action = 'can_view') => {
        if (isSystemAdmin) return true;
        if (permissions === null) return false; // deny until loaded
        return permissions?.[menuName]?.[action] === true;
    };

    const canView     = (menuName) => can(menuName, 'can_view');
    const canCreate   = (menuName) => can(menuName, 'can_create');
    const canEdit     = (menuName) => can(menuName, 'can_edit');
    const canDelete   = (menuName) => can(menuName, 'can_delete');
    const canApproval = (menuName) => can(menuName, 'can_approval');

    return { can, canView, canCreate, canEdit, canDelete, canApproval, isSystemAdmin, permissions };
}
