import React, { useEffect, useState } from 'react';
import { Head, usePage } from '@inertiajs/react';
import {
    Button,
    Card,
    CardBody,
    CardHeader,
    Input,
    Table,
    TableHeader,
    TableColumn,
    TableBody,
    TableRow,
    TableCell,
    Pagination,
    Chip,
    Select,
    SelectItem
} from '@heroui/react';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { Toaster } from '@/Components/ui/sonner';
import AppLayout from '@/Layouts/AppLayout';

export default function LoginLogsIndex() {
    const { auth } = usePage().props;
    const [logs, setLogs] = useState([]);
    const [loading, setLoading] = useState(true);
    const [page, setPage] = useState(1);
    const [totalPage, setTotalPage] = useState(1);
    const [search, setSearch] = useState('');
    const [userType, setUserType] = useState('all');
    const [status, setStatus] = useState('all');
    const [dateStart, setDateStart] = useState('');
    const [dateEnd, setDateEnd] = useState('');

    const fetchLogs = async () => {
        setLoading(true);
        try {
            const params = new URLSearchParams({
                page: page,
                search: search,
                user_type: userType !== 'all' ? userType : '',
                status: status !== 'all' ? status : '',
                date_start: dateStart,
                date_end: dateEnd
            });

            const res = await fetch(`/api/demo/login-logs?${params.toString()}`, {
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                }
            });

            if (!res.ok) {
                if (res.status === 403) {
                    showErrorToast('Akses ditolak. Hanya administrator yang dapat melihat log ini.');
                    window.location.href = '/demo/dashboard';
                    return;
                }
                throw new Error('Gagal mengambil data login logs.');
            }

            const data = await res.json();
            setLogs(data.result.data);
            setTotalPage(data.result.last_page || 1);
        } catch (err) {
            showErrorToast(err.message);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchLogs();
    }, [page, userType, status, dateStart, dateEnd]);

    const handleSearchSubmit = (e) => {
        e.preventDefault();
        setPage(1);
        fetchLogs();
    };

    const handleDelete = async (id) => {
        if (!confirm('Apakah Anda yakin ingin menghapus data log ini?')) return;

        try {
            const res = await fetch(`/api/demo/login-logs/${id}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${localStorage.getItem('token')}`
                }
            });

            if (!res.ok) throw new Error('Gagal menghapus log.');

            showSuccessToast('Log login berhasil dihapus.');
            fetchLogs();
        } catch (err) {
            showErrorToast(err.message);
        }
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            user_type: userType !== 'all' ? userType : '',
            status: status !== 'all' ? status : ''
        });
        window.open(`/api/demo/login-logs/export?${params.toString()}&token=${localStorage.getItem('token')}`, '_blank');
    };

    const statusColorMap = {
        SUCCESS: 'success',
        FAILED: 'danger',
        OTP_SENT: 'warning',
        OTP_FAILED: 'danger',
        OTP_VERIFIED: 'primary'
    };

    return (
        <div className="flex flex-col w-full pb-32">
            <Toaster position="top-center" richColors />
            
            <Card className="p-6 bg-white shadow-sm sm:rounded-lg">
                <CardHeader className="flex justify-between items-center pb-4">
                    <div>
                        <h3 className="text-lg font-semibold text-gray-900">Riwayat Autentikasi & Login</h3>
                        <p className="text-sm text-gray-500">Gunakan filter di bawah untuk memilah data log login.</p>
                    </div>
                    <Button color="primary" onPress={handleExport}>
                        Export Excel (CSV)
                    </Button>
                </CardHeader>

                <CardBody>
                    {/* Filter Section */}
                    <form onSubmit={handleSearchSubmit} className="grid grid-cols-1 md:grid-cols-6 gap-4 mb-6">
                        <div className="md:col-span-2">
                            <Input
                                label="Cari Username/Nama"
                                placeholder="Ketik username..."
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                size="sm"
                            />
                        </div>

                        <Select
                            label="Tipe User"
                            size="sm"
                            selectedKeys={[userType]}
                            onSelectionChange={(keys) => setUserType(Array.from(keys)[0])}
                        >
                            <SelectItem key="all" textValue="Semua Tipe">Semua Tipe</SelectItem>
                            <SelectItem key="internal" textValue="Internal">Internal</SelectItem>
                            <SelectItem key="vendor" textValue="Vendor">Vendor</SelectItem>
                        </Select>

                        <Select
                            label="Status"
                            size="sm"
                            selectedKeys={[status]}
                            onSelectionChange={(keys) => setStatus(Array.from(keys)[0])}
                        >
                            <SelectItem key="all" textValue="Semua Status">Semua Status</SelectItem>
                            <SelectItem key="SUCCESS" textValue="SUCCESS">SUCCESS</SelectItem>
                            <SelectItem key="FAILED" textValue="FAILED">FAILED</SelectItem>
                            <SelectItem key="OTP_SENT" textValue="OTP_SENT">OTP_SENT</SelectItem>
                            <SelectItem key="OTP_FAILED" textValue="OTP_FAILED">OTP_FAILED</SelectItem>
                        </Select>

                        <Input
                            type="date"
                            label="Dari Tanggal"
                            placeholder="Start Date"
                            size="sm"
                            value={dateStart}
                            onChange={(e) => setDateStart(e.target.value)}
                        />

                        <div className="flex gap-2 items-end">
                            <Input
                                type="date"
                                label="Sampai Tanggal"
                                placeholder="End Date"
                                size="sm"
                                value={dateEnd}
                                onChange={(e) => setDateEnd(e.target.value)}
                            />
                            <Button type="submit" color="primary" size="md">Cari</Button>
                        </div>
                    </form>

                    {/* Logs Table */}
                    <Table aria-label="Riwayat log login">
                        <TableHeader>
                            <TableColumn>Username</TableColumn>
                            <TableColumn>Tipe</TableColumn>
                            <TableColumn>Metode</TableColumn>
                            <TableColumn>Status</TableColumn>
                            <TableColumn>IP Address</TableColumn>
                            <TableColumn>Browser / Device</TableColumn>
                            <TableColumn>Keterangan</TableColumn>
                            <TableColumn>Waktu</TableColumn>
                            <TableColumn>Aksi</TableColumn>
                        </TableHeader>
                        <TableBody emptyContent="Tidak ada riwayat log login ditemukan." loadingContent="Memuat log..." isLoading={loading}>
                            {logs.map((log) => (
                                <TableRow key={log.id}>
                                    <TableCell>
                                        <div className="font-semibold">{log.username || 'unknown'}</div>
                                        <div className="text-xs text-gray-400">{log.user?.name || ''}</div>
                                    </TableCell>
                                    <TableCell>
                                        <Chip size="sm" variant="flat" color={log.user_type === 'vendor' ? 'warning' : 'primary'}>
                                            {log.user_type}
                                        </Chip>
                                    </TableCell>
                                    <TableCell>{log.login_method}</TableCell>
                                    <TableCell>
                                        <Chip size="sm" color={statusColorMap[log.status] || 'default'} variant="solid">
                                            {log.status}
                                        </Chip>
                                    </TableCell>
                                    <TableCell>{log.ip_address}</TableCell>
                                    <TableCell>
                                        <span className="text-xs max-w-xs block truncate" title={log.user_agent}>
                                            {log.user_agent || '-'}
                                        </span>
                                    </TableCell>
                                    <TableCell>
                                        <span className="text-xs text-red-500">{log.failure_reason || '-'}</span>
                                    </TableCell>
                                    <TableCell>
                                        {new Date(log.created_at).toLocaleString('id-ID')}
                                    </TableCell>
                                    <TableCell>
                                        <Button size="sm" color="danger" variant="light" onPress={() => handleDelete(log.id)}>
                                            Hapus
                                        </Button>
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>

                    {/* Pagination */}
                    <div className="flex justify-center mt-4">
                        <Pagination
                            total={totalPage}
                            page={page}
                            onChange={(p) => setPage(p)}
                            color="primary"
                        />
                    </div>
                </CardBody>
            </Card>
        </div>
    );
}

LoginLogsIndex.layout = (page) => <AppLayout children={page} title="Audit Login Logs" />;
