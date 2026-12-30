import { Spinner } from '@heroui/react';
import { usePermission } from '@/hooks/usePermission';
import Forbidden from '@/Pages/Forbidden';

/**
 * Wraps a page with a permission check.
 * - If permissions not yet loaded → show spinner
 * - If can_view is false → show 403
 * - Otherwise → render children
 *
 * Usage:
 *   <PermissionGuard menuName="demo.transaction">
 *     <YourPage />
 *   </PermissionGuard>
 */
export default function PermissionGuard({ menuName, children, message }) {
    const { canView, permissions } = usePermission();

    // Permissions not yet loaded from validate-token
    if (permissions === null) {
        return (
            <div className="flex justify-center items-center min-h-[60vh]">
                <Spinner size="lg" />
            </div>
        );
    }

    // Permissions loaded but no can_view
    if (!canView(menuName)) {
        return (
            <Forbidden
                message={message || `You do not have permission to view "${menuName}".`}
            />
        );
    }

    return children;
}
