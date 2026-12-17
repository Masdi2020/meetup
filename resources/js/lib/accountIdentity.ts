export function accountInitials(name: string) {
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((word) => word.charAt(0))
        .join('')
        .toUpperCase();
}

export function accountRoleLabel(role: string) {
    const labels: Record<string, string> = {
        super_admin: 'Super Admin',
        admin: 'Admin',
        display: 'Display',
        user: 'Pengguna',
    };

    return labels[role] ?? role;
}
