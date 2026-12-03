import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head, useForm, router } from '@inertiajs/react';
import React, { useState, useMemo } from 'react';
import {
    Shield,
    ShieldCheck,
    ShieldAlert,
    Plus,
    Search,
    Copy,
    Edit3,
    Trash2,
    Users,
    KeyRound,
    CheckCircle2,
    XCircle,
    AlertTriangle,
    History,
    Layers,
    Lock,
    Unlock,
    ChevronDown,
    ChevronRight,
    Check,
    X,
    UserCheck,
    Sparkles,
    Building2,
    Clock,
    Info,
} from 'lucide-react';

interface PermissionItem {
    id: string;
    name: string;
    slug: string;
    description: string;
    module: string;
    is_allowed_by_subscription: boolean;
}

interface RoleItem {
    id: string;
    tenant_id: string | null;
    name: string;
    slug: string;
    description: string | null;
    is_system: boolean;
    is_active: boolean;
    permissions_count: number;
    users_count: number;
    permissions: PermissionItem[];
    users: Array<{ id: number; name: string; email: string; status: string }>;
    created_at: string;
    updated_at: string;
}

interface StaffItem {
    id: number;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    assigned_role_ids: string[];
    assigned_role_names: string[];
}

interface AuditLogItem {
    id: string;
    action: string;
    role_name: string;
    target_user_name: string | null;
    actor: { id: number; name: string; email: string } | null;
    old_values: any;
    new_values: any;
    ip_address: string | null;
    created_at: string;
}

interface RolesIndexProps extends PageProps {
    roles: RoleItem[];
    groupedPermissions: Record<string, PermissionItem[]>;
    staff: StaffItem[];
    auditLogs: AuditLogItem[];
    tenant: any;
    canManageSystem: boolean;
}

export default function RolesIndex({
    roles,
    groupedPermissions,
    staff,
    auditLogs,
    tenant,
    canManageSystem,
}: RolesIndexProps) {
    const [searchTerm, setSearchTerm] = useState('');
    const [statusFilter, setStatusFilter] = useState<'all' | 'custom' | 'system'>('all');
    const [activeTab, setActiveTab] = useState<'roles' | 'audit'>('roles');

    // Modals state
    const [roleModalOpen, setRoleModalOpen] = useState(false);
    const [editingRole, setEditingRole] = useState<RoleItem | null>(null);
    const [permModalOpen, setPermModalOpen] = useState(false);
    const [selectedRoleForPerms, setSelectedRoleForPerms] = useState<RoleItem | null>(null);
    const [selectedPermSlugs, setSelectedPermSlugs] = useState<string[]>([]);
    const [permSearchTerm, setPermSearchTerm] = useState('');

    const [staffModalOpen, setStaffModalOpen] = useState(false);
    const [selectedRoleForStaff, setSelectedRoleForStaff] = useState<RoleItem | null>(null);
    const [assignedStaffIds, setAssignedStaffIds] = useState<number[]>([]);
    const [staffSearchTerm, setStaffSearchTerm] = useState('');

    const [deleteModalOpen, setDeleteModalOpen] = useState(false);
    const [roleToDelete, setRoleToDelete] = useState<RoleItem | null>(null);
    const [reassignRoleId, setReassignRoleId] = useState<string>('');

    const [duplicateModalOpen, setDuplicateModalOpen] = useState(false);
    const [roleToDuplicate, setRoleToDuplicate] = useState<RoleItem | null>(null);
    const [duplicateName, setDuplicateName] = useState('');

    // Forms
    const { data: roleForm, setData: setRoleForm, post: postRole, put: putRole, processing: roleProcessing, reset: resetRoleForm } = useForm({
        name: '',
        description: '',
        is_active: true,
    });

    // Filter roles
    const filteredRoles = useMemo(() => {
        return roles.filter((role) => {
            const matchesSearch =
                role.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
                role.slug.toLowerCase().includes(searchTerm.toLowerCase()) ||
                (role.description && role.description.toLowerCase().includes(searchTerm.toLowerCase()));

            if (statusFilter === 'custom') return matchesSearch && !role.is_system;
            if (statusFilter === 'system') return matchesSearch && role.is_system;
            return matchesSearch;
        });
    }, [roles, searchTerm, statusFilter]);

    // Permissions flattened count
    const totalPermissionsCount = useMemo(() => {
        return Object.values(groupedPermissions).reduce((acc, perms) => acc + perms.length, 0);
    }, [groupedPermissions]);

    // Open Role Creation Modal
    const handleOpenCreateModal = () => {
        setEditingRole(null);
        resetRoleForm();
        setRoleModalOpen(true);
    };

    // Open Role Edit Modal
    const handleOpenEditModal = (role: RoleItem) => {
        setEditingRole(role);
        setRoleForm({
            name: role.name,
            description: role.description || '',
            is_active: role.is_active,
        });
        setRoleModalOpen(true);
    };

    const handleSaveRole = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingRole) {
            putRole(route('tenant.roles.update', editingRole.id), {
                onSuccess: () => setRoleModalOpen(false),
            });
        } else {
            postRole(route('tenant.roles.store'), {
                onSuccess: () => setRoleModalOpen(false),
            });
        }
    };

    // Open Permissions Modal
    const handleOpenPermModal = (role: RoleItem) => {
        setSelectedRoleForPerms(role);
        setSelectedPermSlugs(role.permissions.map((p) => p.slug));
        setPermSearchTerm('');
        setPermModalOpen(true);
    };

    const handleTogglePermission = (slug: string) => {
        setSelectedPermSlugs((prev) =>
            prev.includes(slug) ? prev.filter((s) => s !== slug) : [...prev, slug]
        );
    };

    const handleSelectAllPermissions = () => {
        const allSlugs: string[] = [];
        Object.values(groupedPermissions).forEach((modulePerms) => {
            modulePerms.forEach((p) => {
                if (p.is_allowed_by_subscription) {
                    allSlugs.push(p.slug);
                }
            });
        });
        setSelectedPermSlugs(allSlugs);
    };

    const handleDeselectAllPermissions = () => {
        setSelectedPermSlugs([]);
    };

    const handleToggleModulePermissions = (modulePerms: PermissionItem[]) => {
        const moduleSlugs = modulePerms.filter((p) => p.is_allowed_by_subscription).map((p) => p.slug);
        const hasAll = moduleSlugs.every((s) => selectedPermSlugs.includes(s));

        if (hasAll) {
            setSelectedPermSlugs((prev) => prev.filter((s) => !moduleSlugs.includes(s)));
        } else {
            setSelectedPermSlugs((prev) => Array.from(new Set([...prev, ...moduleSlugs])));
        }
    };

    const handleSavePermissions = () => {
        if (!selectedRoleForPerms) return;
        router.post(
            route('tenant.roles.permissions', selectedRoleForPerms.id),
            { permissions: selectedPermSlugs },
            {
                onSuccess: () => setPermModalOpen(false),
            }
        );
    };

    // Open Staff Modal
    const handleOpenStaffModal = (role: RoleItem) => {
        setSelectedRoleForStaff(role);
        const assigned = staff.filter((s) => s.assigned_role_ids.includes(role.id)).map((s) => s.id);
        setAssignedStaffIds(assigned);
        setStaffSearchTerm('');
        setStaffModalOpen(true);
    };

    const handleToggleStaff = (staffId: number) => {
        setAssignedStaffIds((prev) =>
            prev.includes(staffId) ? prev.filter((id) => id !== staffId) : [...prev, staffId]
        );
    };

    const handleSaveStaffAssignments = () => {
        if (!selectedRoleForStaff) return;
        router.post(
            route('tenant.roles.assign-staff', selectedRoleForStaff.id),
            { staff_ids: assignedStaffIds },
            {
                onSuccess: () => setStaffModalOpen(false),
            }
        );
    };

    // Duplicate
    const handleOpenDuplicate = (role: RoleItem) => {
        setRoleToDuplicate(role);
        setDuplicateName(`${role.name} (Copy)`);
        setDuplicateModalOpen(true);
    };

    const handleSaveDuplicate = (e: React.FormEvent) => {
        e.preventDefault();
        if (!roleToDuplicate) return;
        router.post(
            route('tenant.roles.duplicate', roleToDuplicate.id),
            { name: duplicateName },
            {
                onSuccess: () => setDuplicateModalOpen(false),
            }
        );
    };

    // Toggle Active
    const handleToggleActive = (role: RoleItem) => {
        if (role.is_system) return;
        router.post(route('tenant.roles.toggle', role.id));
    };

    // Delete
    const handleOpenDelete = (role: RoleItem) => {
        setRoleToDelete(role);
        setReassignRoleId('');
        setDeleteModalOpen(true);
    };

    const handleConfirmDelete = () => {
        if (!roleToDelete) return;
        router.delete(route('tenant.roles.destroy', roleToDelete.id), {
            data: { reassign_role_id: reassignRoleId || null },
            onSuccess: () => setDeleteModalOpen(false),
        });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Roles & Permissions Management — THE INNS" />

            <div className="py-8 px-4 sm:px-6 lg:px-8 max-w-[1520px] mx-auto min-h-screen">
                {/* BREADCRUMB & HEADER */}
                <div className="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div className="flex items-center gap-2 text-xs font-semibold text-slate-500 mb-1.5">
                            <span>Settings</span>
                            <ChevronRight className="w-3.5 h-3.5" />
                            <span>Staff & Access</span>
                            <ChevronRight className="w-3.5 h-3.5" />
                            <span className="text-[#1E3A5F] font-bold">Roles & Permissions</span>
                        </div>
                        <h1 className="text-2xl sm:text-3xl font-serif font-black text-[#1E3A5F] tracking-tight flex items-center gap-2.5">
                            <ShieldCheck className="w-7 h-7 text-[#D4AF37]" />
                            Dynamic Roles & Permission Builder
                        </h1>
                        <p className="text-xs sm:text-sm text-slate-600 mt-1">
                            Configure hotel staff roles, manage module permissions in real-time, and ensure role-based security isolation.
                        </p>
                    </div>

                    <div className="flex items-center gap-3">
                        <div className="inline-flex p-1 bg-white border border-slate-200 rounded-xl shadow-xs">
                            <button
                                onClick={() => setActiveTab('roles')}
                                className={`px-4 py-2 text-xs font-bold rounded-lg transition flex items-center gap-2 ${
                                    activeTab === 'roles'
                                        ? 'bg-[#1E3A5F] text-white shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <Layers className="w-4 h-4" />
                                Roles & Permissions
                            </button>
                            <button
                                onClick={() => setActiveTab('audit')}
                                className={`px-4 py-2 text-xs font-bold rounded-lg transition flex items-center gap-2 ${
                                    activeTab === 'audit'
                                        ? 'bg-[#1E3A5F] text-white shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <History className="w-4 h-4" />
                                Audit Log ({auditLogs.length})
                            </button>
                        </div>

                        <button
                            onClick={handleOpenCreateModal}
                            className="px-5 py-2.5 rounded-xl bg-[#D4AF37] hover:bg-[#B8960C] text-[#1E3A5F] font-black text-xs sm:text-sm transition flex items-center gap-2 shadow-sm cursor-pointer"
                        >
                            <Plus className="w-4 h-4" />
                            Create Custom Role
                        </button>
                    </div>
                </div>

                {/* STATS OVERVIEW CARDS */}
                <div className="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-[#1E3A5F]/10 text-[#1E3A5F] flex items-center justify-center font-bold">
                            <Shield className="w-6 h-6 text-[#1E3A5F]" />
                        </div>
                        <div>
                            <span className="text-xs font-semibold text-slate-500 block">Total Active Roles</span>
                            <span className="text-2xl font-black text-slate-900">{roles.length}</span>
                        </div>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-[#D4AF37]/15 text-[#D4AF37] flex items-center justify-center font-bold">
                            <Sparkles className="w-6 h-6 text-[#D4AF37]" />
                        </div>
                        <div>
                            <span className="text-xs font-semibold text-slate-500 block">Custom Dynamic Roles</span>
                            <span className="text-2xl font-black text-slate-900">
                                {roles.filter((r) => !r.is_system).length}
                            </span>
                        </div>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                            <Users className="w-6 h-6 text-emerald-600" />
                        </div>
                        <div>
                            <span className="text-xs font-semibold text-slate-500 block">Staff Members Assigned</span>
                            <span className="text-2xl font-black text-slate-900">{staff.length}</span>
                        </div>
                    </div>

                    <div className="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center gap-4">
                        <div className="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
                            <KeyRound className="w-6 h-6 text-indigo-600" />
                        </div>
                        <div>
                            <span className="text-xs font-semibold text-slate-500 block">System Permissions</span>
                            <span className="text-2xl font-black text-slate-900">{totalPermissionsCount}</span>
                        </div>
                    </div>
                </div>

                {activeTab === 'roles' ? (
                    <>
                        {/* SEARCH & FILTERS BAR */}
                        <div className="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs mb-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <div className="relative w-full sm:w-80">
                                <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                                <input
                                    type="text"
                                    value={searchTerm}
                                    onChange={(e) => setSearchTerm(e.target.value)}
                                    placeholder="Search by role name or slug..."
                                    className="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#D4AF37]/50 focus:bg-white transition"
                                />
                            </div>

                            <div className="flex items-center gap-2 w-full sm:w-auto">
                                <span className="text-xs font-bold text-slate-500">Filter:</span>
                                <div className="flex items-center gap-1 bg-slate-100 p-1 rounded-xl text-xs font-bold">
                                    <button
                                        onClick={() => setStatusFilter('all')}
                                        className={`px-3 py-1.5 rounded-lg transition ${
                                            statusFilter === 'all' ? 'bg-white text-[#1E3A5F] shadow-xs' : 'text-slate-600 hover:text-slate-900'
                                        }`}
                                    >
                                        All Roles ({roles.length})
                                    </button>
                                    <button
                                        onClick={() => setStatusFilter('custom')}
                                        className={`px-3 py-1.5 rounded-lg transition ${
                                            statusFilter === 'custom' ? 'bg-white text-[#1E3A5F] shadow-xs' : 'text-slate-600 hover:text-slate-900'
                                        }`}
                                    >
                                        Custom ({roles.filter((r) => !r.is_system).length})
                                    </button>
                                    <button
                                        onClick={() => setStatusFilter('system')}
                                        className={`px-3 py-1.5 rounded-lg transition ${
                                            statusFilter === 'system' ? 'bg-white text-[#1E3A5F] shadow-xs' : 'text-slate-600 hover:text-slate-900'
                                        }`}
                                    >
                                        System Standard ({roles.filter((r) => r.is_system).length})
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* ROLES TABLE / GRID */}
                        <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                            <div className="overflow-x-auto">
                                <table className="w-full text-left border-collapse">
                                    <thead>
                                        <tr className="bg-slate-50/80 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                            <th className="py-3.5 px-5">Role Name & Identifier</th>
                                            <th className="py-3.5 px-5">Description</th>
                                            <th className="py-3.5 px-4 text-center">Type</th>
                                            <th className="py-3.5 px-4 text-center">Permissions</th>
                                            <th className="py-3.5 px-4 text-center">Assigned Staff</th>
                                            <th className="py-3.5 px-4 text-center">Status</th>
                                            <th className="py-3.5 px-6 text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-slate-100 text-xs text-slate-700">
                                        {filteredRoles.map((role) => (
                                            <tr key={role.id} className="hover:bg-slate-50/60 transition">
                                                {/* Name & Slug */}
                                                <td className="py-4 px-5">
                                                    <div className="flex items-center gap-2.5">
                                                        <div
                                                            className={`w-9 h-9 rounded-xl flex items-center justify-center shrink-0 font-bold ${
                                                                role.is_system
                                                                    ? 'bg-[#1E3A5F]/10 text-[#1E3A5F]'
                                                                    : 'bg-[#D4AF37]/20 text-[#1E3A5F]'
                                                            }`}
                                                        >
                                                            {role.is_system ? <Lock className="w-4 h-4" /> : <ShieldCheck className="w-4 h-4 text-[#D4AF37]" />}
                                                        </div>
                                                        <div>
                                                            <div className="font-bold text-slate-900 text-sm">{role.name}</div>
                                                            <div className="font-mono text-[10px] text-slate-400">slug: {role.slug}</div>
                                                        </div>
                                                    </div>
                                                </td>

                                                {/* Description */}
                                                <td className="py-4 px-5 max-w-xs">
                                                    <p className="text-slate-600 line-clamp-2 leading-relaxed">
                                                        {role.description || 'No description provided.'}
                                                    </p>
                                                </td>

                                                {/* Type Badge */}
                                                <td className="py-4 px-4 text-center">
                                                    {role.is_system ? (
                                                        <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold text-[10px]">
                                                            <Lock className="w-3 h-3 text-slate-500" />
                                                            System Core
                                                        </span>
                                                    ) : (
                                                        <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 text-[#B8960C] font-bold text-[10px] border border-[#D4AF37]/30">
                                                            <Sparkles className="w-3 h-3 text-[#D4AF37]" />
                                                            Custom Tenant
                                                        </span>
                                                    )}
                                                </td>

                                                {/* Permissions Count */}
                                                <td className="py-4 px-4 text-center">
                                                    <button
                                                        onClick={() => handleOpenPermModal(role)}
                                                        className="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs transition cursor-pointer"
                                                        title="Click to view and configure permissions"
                                                    >
                                                        <KeyRound className="w-3.5 h-3.5" />
                                                        {role.permissions_count} perms
                                                    </button>
                                                </td>

                                                {/* Staff Count */}
                                                <td className="py-4 px-4 text-center">
                                                    <button
                                                        onClick={() => handleOpenStaffModal(role)}
                                                        className="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-xs transition cursor-pointer"
                                                        title="Click to view and assign staff"
                                                    >
                                                        <Users className="w-3.5 h-3.5" />
                                                        {role.users_count} staff
                                                    </button>
                                                </td>

                                                {/* Status Toggle */}
                                                <td className="py-4 px-4 text-center">
                                                    {role.is_system ? (
                                                        <span className="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600">
                                                            <CheckCircle2 className="w-3.5 h-3.5" />
                                                            Active
                                                        </span>
                                                    ) : (
                                                        <button
                                                            onClick={() => handleToggleActive(role)}
                                                            className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold text-[10px] transition cursor-pointer ${
                                                                role.is_active
                                                                    ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'
                                                                    : 'bg-red-50 text-red-700 hover:bg-red-100'
                                                            }`}
                                                        >
                                                            {role.is_active ? (
                                                                <>
                                                                    <CheckCircle2 className="w-3 h-3 text-emerald-600" />
                                                                    Active
                                                                </>
                                                            ) : (
                                                                <>
                                                                    <XCircle className="w-3 h-3 text-red-600" />
                                                                    Disabled
                                                                </>
                                                            )}
                                                        </button>
                                                    )}
                                                </td>

                                                {/* Actions */}
                                                <td className="py-4 px-6 text-right">
                                                    <div className="flex items-center justify-end gap-1.5">
                                                        {/* Manage Permissions */}
                                                        <button
                                                            onClick={() => handleOpenPermModal(role)}
                                                            className="p-1.5 rounded-lg text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 transition cursor-pointer"
                                                            title="Configure Permissions"
                                                        >
                                                            <KeyRound className="w-4 h-4" />
                                                        </button>

                                                        {/* Assign Staff */}
                                                        <button
                                                            onClick={() => handleOpenStaffModal(role)}
                                                            className="p-1.5 rounded-lg text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 transition cursor-pointer"
                                                            title="Assign Staff Members"
                                                        >
                                                            <UserCheck className="w-4 h-4" />
                                                        </button>

                                                        {/* Duplicate */}
                                                        <button
                                                            onClick={() => handleOpenDuplicate(role)}
                                                            className="p-1.5 rounded-lg text-slate-500 hover:text-[#D4AF37] hover:bg-amber-50 transition cursor-pointer"
                                                            title="Duplicate Role"
                                                        >
                                                            <Copy className="w-4 h-4" />
                                                        </button>

                                                        {/* Edit details (Custom only or SuperAdmin) */}
                                                        {(!role.is_system || canManageSystem) && (
                                                            <button
                                                                onClick={() => handleOpenEditModal(role)}
                                                                className="p-1.5 rounded-lg text-slate-500 hover:text-[#1E3A5F] hover:bg-slate-100 transition cursor-pointer"
                                                                title="Edit Role Name & Description"
                                                            >
                                                                <Edit3 className="w-4 h-4" />
                                                            </button>
                                                        )}

                                                        {/* Delete (Custom only) */}
                                                        {!role.is_system && (
                                                            <button
                                                                onClick={() => handleOpenDelete(role)}
                                                                className="p-1.5 rounded-lg text-slate-500 hover:text-red-600 hover:bg-red-50 transition cursor-pointer"
                                                                title="Delete Role"
                                                            >
                                                                <Trash2 className="w-4 h-4" />
                                                            </button>
                                                        )}
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </>
                ) : (
                    /* AUDIT LOG TAB */
                    <div className="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
                        <div className="p-5 border-b border-slate-200 bg-slate-50/70 flex items-center justify-between">
                            <div>
                                <h3 className="font-serif font-black text-base text-[#1E3A5F] flex items-center gap-2">
                                    <History className="w-5 h-5 text-[#D4AF37]" />
                                    Immutable RBAC Audit Trail
                                </h3>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    Chronological log of all role creations, edits, permission revocations, and staff access modifications.
                                </p>
                            </div>
                            <span className="text-xs font-bold text-slate-400">Total Entries: {auditLogs.length}</span>
                        </div>

                        <div className="divide-y divide-slate-100 text-xs">
                            {auditLogs.length === 0 ? (
                                <div className="p-12 text-center text-slate-400 font-medium">
                                    No audit entries recorded yet.
                                </div>
                            ) : (
                                auditLogs.map((log) => (
                                    <div key={log.id} className="p-4 hover:bg-slate-50 transition flex items-start gap-3">
                                        <div className="w-8 h-8 rounded-full bg-slate-100 text-slate-600 flex items-center justify-center shrink-0 mt-0.5">
                                            <Clock className="w-4 h-4" />
                                        </div>
                                        <div className="flex-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="font-bold text-slate-900">
                                                    {log.actor ? log.actor.name : 'System Admin'}
                                                </span>
                                                <span className="px-2 py-0.5 rounded-full bg-slate-100 text-[10px] font-mono font-bold text-slate-600">
                                                    {log.action}
                                                </span>
                                                <span className="text-slate-500">on role</span>
                                                <span className="font-bold text-[#1E3A5F]">{log.role_name}</span>
                                                {log.target_user_name && (
                                                    <>
                                                        <span className="text-slate-500">for staff</span>
                                                        <span className="font-bold text-emerald-700">{log.target_user_name}</span>
                                                    </>
                                                )}
                                                <span className="text-slate-400 text-[10px] ml-auto">
                                                    {new Date(log.created_at).toLocaleString()}
                                                </span>
                                            </div>

                                            {log.ip_address && (
                                                <div className="text-[10px] text-slate-400 mt-1">IP: {log.ip_address}</div>
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                )}
            </div>

            {/* MODAL 1: CREATE / EDIT ROLE */}
            {roleModalOpen && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-slate-200">
                        <div className="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                            <h3 className="font-serif font-black text-lg text-[#1E3A5F] flex items-center gap-2">
                                <Shield className="w-5 h-5 text-[#D4AF37]" />
                                {editingRole ? `Edit Role: ${editingRole.name}` : 'Create New Custom Staff Role'}
                            </h3>
                            <button onClick={() => setRoleModalOpen(false)} className="text-slate-400 hover:text-slate-700">
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        <form onSubmit={handleSaveRole} className="space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Role Display Name *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={roleForm.name}
                                    onChange={(e) => setRoleForm('name', e.target.value)}
                                    placeholder="e.g. Front Office Night Auditor, Food & Beverage Lead"
                                    className="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#D4AF37]/60 focus:bg-white transition"
                                />
                            </div>

                            <div>
                                <label className="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    Role Description & Responsibilities
                                </label>
                                <textarea
                                    rows={3}
                                    value={roleForm.description}
                                    onChange={(e) => setRoleForm('description', e.target.value)}
                                    placeholder="Describe duties and departments associated with this role..."
                                    className="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#D4AF37]/60 focus:bg-white transition"
                                />
                            </div>

                            <div className="flex items-center gap-2 pt-2">
                                <input
                                    type="checkbox"
                                    id="role_is_active"
                                    checked={roleForm.is_active}
                                    onChange={(e) => setRoleForm('is_active', e.target.checked)}
                                    className="w-4 h-4 text-[#1E3A5F] rounded border-slate-300 focus:ring-[#D4AF37]"
                                />
                                <label htmlFor="role_is_active" className="text-xs font-bold text-slate-700 cursor-pointer">
                                    Role is active and can be assigned to staff
                                </label>
                            </div>

                            <div className="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                                <button
                                    type="button"
                                    onClick={() => setRoleModalOpen(false)}
                                    className="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    disabled={roleProcessing}
                                    className="px-6 py-2.5 rounded-xl bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold text-xs transition shadow-sm cursor-pointer disabled:opacity-50"
                                >
                                    {editingRole ? 'Update Role' : 'Create Role'}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* MODAL 2: DYNAMIC PERMISSION BUILDER MATRIX */}
            {permModalOpen && selectedRoleForPerms && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl max-w-4xl w-full max-h-[90vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
                        {/* Header */}
                        <div className="p-6 border-b border-slate-200 bg-slate-50/80 flex items-center justify-between shrink-0">
                            <div>
                                <h3 className="font-serif font-black text-lg text-[#1E3A5F] flex items-center gap-2">
                                    <KeyRound className="w-5 h-5 text-[#D4AF37]" />
                                    Configure Permissions: {selectedRoleForPerms.name}
                                </h3>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    Select permissions to grant or revoke. Changes apply immediately upon saving.
                                </p>
                            </div>
                            <button onClick={() => setPermModalOpen(false)} className="text-slate-400 hover:text-slate-700">
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        {/* Subheader Toolbar */}
                        <div className="p-4 border-b border-slate-200 bg-white flex flex-col sm:flex-row items-center justify-between gap-3 shrink-0">
                            <div className="relative w-full sm:w-72">
                                <Search className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
                                <input
                                    type="text"
                                    value={permSearchTerm}
                                    onChange={(e) => setPermSearchTerm(e.target.value)}
                                    placeholder="Search permission slug or title..."
                                    className="w-full pl-9 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#D4AF37]/50"
                                />
                            </div>

                            <div className="flex items-center gap-2 text-xs">
                                <span className="font-bold text-[#1E3A5F] bg-amber-50 px-3 py-1 rounded-full border border-[#D4AF37]/30">
                                    {selectedPermSlugs.length} / {totalPermissionsCount} Selected
                                </span>
                                <button
                                    type="button"
                                    onClick={handleSelectAllPermissions}
                                    className="px-3 py-1 bg-slate-100 hover:bg-slate-200 font-bold rounded-lg text-slate-700 transition"
                                >
                                    Select All
                                </button>
                                <button
                                    type="button"
                                    onClick={handleDeselectAllPermissions}
                                    className="px-3 py-1 bg-slate-100 hover:bg-slate-200 font-bold rounded-lg text-slate-700 transition"
                                >
                                    Deselect All
                                </button>
                            </div>
                        </div>

                        {/* Scrollable Matrix Body */}
                        <div className="flex-1 overflow-y-auto p-6 space-y-6">
                            {Object.entries(groupedPermissions).map(([moduleName, modulePerms]) => {
                                const filteredModulePerms = modulePerms.filter(
                                    (p) =>
                                        p.name.toLowerCase().includes(permSearchTerm.toLowerCase()) ||
                                        p.slug.toLowerCase().includes(permSearchTerm.toLowerCase()) ||
                                        p.description.toLowerCase().includes(permSearchTerm.toLowerCase())
                                );

                                if (filteredModulePerms.length === 0) return null;

                                const selectedInModule = filteredModulePerms.filter((p) =>
                                    selectedPermSlugs.includes(p.slug)
                                ).length;

                                return (
                                    <div
                                        key={moduleName}
                                        className="border border-slate-200 rounded-2xl p-4 bg-slate-50/40"
                                    >
                                        <div className="flex items-center justify-between pb-3 border-b border-slate-200 mb-3">
                                            <div className="flex items-center gap-2">
                                                <h4 className="font-serif font-black text-sm text-[#1E3A5F] capitalize">
                                                    {moduleName} Module
                                                </h4>
                                                <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-200 text-slate-700">
                                                    {selectedInModule} / {filteredModulePerms.length}
                                                </span>
                                            </div>

                                            <button
                                                type="button"
                                                onClick={() => handleToggleModulePermissions(filteredModulePerms)}
                                                className="text-[11px] font-bold text-[#1E3A5F] hover:underline"
                                            >
                                                {selectedInModule === filteredModulePerms.length
                                                    ? 'Deselect Module'
                                                    : 'Select All in Module'}
                                            </button>
                                        </div>

                                        <div className="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                                            {filteredModulePerms.map((perm) => {
                                                const isChecked = selectedPermSlugs.includes(perm.slug);
                                                const isDisabled = !perm.is_allowed_by_subscription;

                                                return (
                                                    <label
                                                        key={perm.slug}
                                                        className={`flex items-start gap-3 p-3 rounded-xl border transition cursor-pointer ${
                                                            isDisabled
                                                                ? 'bg-slate-100/70 border-slate-200 opacity-60 cursor-not-allowed'
                                                                : isChecked
                                                                ? 'bg-amber-50/50 border-[#D4AF37] ring-1 ring-[#D4AF37]/30'
                                                                : 'bg-white border-slate-200 hover:border-slate-300'
                                                        }`}
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            disabled={isDisabled}
                                                            checked={isChecked}
                                                            onChange={() => handleTogglePermission(perm.slug)}
                                                            className="mt-0.5 w-4 h-4 text-[#1E3A5F] rounded border-slate-300 focus:ring-[#D4AF37]"
                                                        />
                                                        <div className="flex-1">
                                                            <div className="flex items-center justify-between">
                                                                <span className="text-xs font-bold text-slate-900">
                                                                    {perm.name}
                                                                </span>
                                                                {isDisabled && (
                                                                    <span className="text-[9px] font-black uppercase text-amber-700 bg-amber-100 px-1.5 py-0.5 rounded">
                                                                        Plan Locked
                                                                    </span>
                                                                )}
                                                            </div>
                                                            <p className="text-[11px] text-slate-500 mt-0.5 leading-tight">
                                                                {perm.description}
                                                            </p>
                                                            <span className="font-mono text-[9px] text-slate-400 block mt-1">
                                                                {perm.slug}
                                                            </span>
                                                        </div>
                                                    </label>
                                                );
                                            })}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>

                        {/* Footer */}
                        <div className="p-4 border-t border-slate-200 bg-slate-50 flex items-center justify-between shrink-0">
                            <span className="text-xs text-slate-500">
                                Selected: <strong className="text-slate-900">{selectedPermSlugs.length}</strong> permissions
                            </span>
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => setPermModalOpen(false)}
                                    className="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-200 rounded-xl transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    onClick={handleSavePermissions}
                                    className="px-6 py-2.5 rounded-xl bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold text-xs transition shadow-sm cursor-pointer"
                                >
                                    Save & Apply Permissions
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* MODAL 3: ASSIGN STAFF MEMBERS */}
            {staffModalOpen && selectedRoleForStaff && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl max-w-lg w-full max-h-[85vh] flex flex-col shadow-2xl border border-slate-200 overflow-hidden">
                        <div className="p-5 border-b border-slate-100 bg-slate-50/80 flex items-center justify-between shrink-0">
                            <div>
                                <h3 className="font-serif font-black text-lg text-[#1E3A5F] flex items-center gap-2">
                                    <Users className="w-5 h-5 text-[#D4AF37]" />
                                    Assign Staff: {selectedRoleForStaff.name}
                                </h3>
                                <p className="text-xs text-slate-500 mt-0.5">
                                    Check the staff members who should hold this role.
                                </p>
                            </div>
                            <button onClick={() => setStaffModalOpen(false)} className="text-slate-400 hover:text-slate-700">
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        <div className="p-3 border-b border-slate-100 shrink-0">
                            <input
                                type="text"
                                value={staffSearchTerm}
                                onChange={(e) => setStaffSearchTerm(e.target.value)}
                                placeholder="Search staff by name or email..."
                                className="w-full px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none"
                            />
                        </div>

                        <div className="flex-1 overflow-y-auto p-4 divide-y divide-slate-100">
                            {staff
                                .filter(
                                    (s) =>
                                        s.name.toLowerCase().includes(staffSearchTerm.toLowerCase()) ||
                                        s.email.toLowerCase().includes(staffSearchTerm.toLowerCase())
                                )
                                .map((s) => {
                                    const isAssigned = assignedStaffIds.includes(s.id);
                                    return (
                                        <label
                                            key={s.id}
                                            className="py-2.5 px-3 flex items-center justify-between hover:bg-slate-50 rounded-xl transition cursor-pointer"
                                        >
                                            <div className="flex items-center gap-3">
                                                <input
                                                    type="checkbox"
                                                    checked={isAssigned}
                                                    onChange={() => handleToggleStaff(s.id)}
                                                    className="w-4 h-4 text-[#1E3A5F] rounded border-slate-300 focus:ring-[#D4AF37]"
                                                />
                                                <div>
                                                    <div className="text-xs font-bold text-slate-900">{s.name}</div>
                                                    <div className="text-[10px] text-slate-400">{s.email}</div>
                                                </div>
                                            </div>
                                            <span className="text-[10px] font-mono font-bold text-slate-500 px-2 py-0.5 rounded bg-slate-100">
                                                {s.role}
                                            </span>
                                        </label>
                                    );
                                })}
                        </div>

                        <div className="p-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between shrink-0">
                            <span className="text-xs text-slate-500">
                                Assigned: <strong>{assignedStaffIds.length}</strong> staff
                            </span>
                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={() => setStaffModalOpen(false)}
                                    className="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-200 rounded-xl transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    onClick={handleSaveStaffAssignments}
                                    className="px-6 py-2 rounded-xl bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold text-xs transition shadow-sm cursor-pointer"
                                >
                                    Save Assignments
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* MODAL 4: DUPLICATE ROLE */}
            {duplicateModalOpen && roleToDuplicate && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
                        <div className="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                            <h3 className="font-serif font-black text-lg text-[#1E3A5F] flex items-center gap-2">
                                <Copy className="w-5 h-5 text-[#D4AF37]" />
                                Duplicate Role: {roleToDuplicate.name}
                            </h3>
                            <button onClick={() => setDuplicateModalOpen(false)} className="text-slate-400 hover:text-slate-700">
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        <form onSubmit={handleSaveDuplicate} className="space-y-4">
                            <div>
                                <label className="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                                    New Role Name *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={duplicateName}
                                    onChange={(e) => setDuplicateName(e.target.value)}
                                    className="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#D4AF37]/60"
                                />
                                <p className="text-[11px] text-slate-500 mt-1">
                                    The new role will inherit all {roleToDuplicate.permissions_count} permissions from {roleToDuplicate.name}.
                                </p>
                            </div>

                            <div className="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                                <button
                                    type="button"
                                    onClick={() => setDuplicateModalOpen(false)}
                                    className="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 transition"
                                >
                                    Cancel
                                </button>
                                <button
                                    type="submit"
                                    className="px-6 py-2.5 rounded-xl bg-[#1E3A5F] hover:bg-[#152a45] text-white font-bold text-xs transition shadow-sm cursor-pointer"
                                >
                                    Duplicate Role
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* MODAL 5: DELETE ROLE WITH REASSIGNMENT */}
            {deleteModalOpen && roleToDelete && (
                <div className="fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
                    <div className="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-red-200">
                        <div className="flex items-center gap-3 text-red-600 mb-4">
                            <div className="w-10 h-10 rounded-full bg-red-100 flex items-center justify-center shrink-0">
                                <AlertTriangle className="w-5 h-5" />
                            </div>
                            <div>
                                <h3 className="font-serif font-black text-lg text-slate-900">Delete Role</h3>
                                <p className="text-xs text-slate-500">Are you sure you want to delete '{roleToDelete.name}'?</p>
                            </div>
                        </div>

                        {roleToDelete.users_count > 0 && (
                            <div className="mb-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2">
                                <div className="font-bold flex items-center gap-1.5 text-amber-800">
                                    <AlertTriangle className="w-4 h-4 shrink-0" />
                                    <span>{roleToDelete.users_count} staff member(s) are currently assigned to this role!</span>
                                </div>
                                <p className="text-[11px] text-amber-700">
                                    To protect staff members from losing access, you can reassign them to another active role below:
                                </p>
                                <div>
                                    <label className="block text-[10px] font-bold uppercase text-amber-800 mb-1">
                                        Reassign Staff To Role:
                                    </label>
                                    <select
                                        value={reassignRoleId}
                                        onChange={(e) => setReassignRoleId(e.target.value)}
                                        className="w-full px-3 py-2 bg-white border border-amber-300 rounded-lg text-xs font-semibold text-slate-800 focus:outline-none"
                                    >
                                        <option value="">-- Remove role without reassignment --</option>
                                        {roles
                                            .filter((r) => r.id !== roleToDelete.id && r.is_active)
                                            .map((r) => (
                                                <option key={r.id} value={r.id}>
                                                    {r.name} ({r.slug})
                                                </option>
                                            ))}
                                    </select>
                                </div>
                            </div>
                        )}

                        <p className="text-xs text-slate-600 mb-6 leading-relaxed">
                            This action will permanently delete this role and remove all its permission mappings. This cannot be undone.
                        </p>

                        <div className="flex items-center justify-end gap-3">
                            <button
                                type="button"
                                onClick={() => setDeleteModalOpen(false)}
                                className="px-4 py-2 text-xs font-bold text-slate-600 hover:bg-slate-100 rounded-xl transition"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                onClick={handleConfirmDelete}
                                className="px-6 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white font-bold text-xs transition shadow-sm cursor-pointer"
                            >
                                Confirm Delete
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </AuthenticatedLayout>
    );
}
