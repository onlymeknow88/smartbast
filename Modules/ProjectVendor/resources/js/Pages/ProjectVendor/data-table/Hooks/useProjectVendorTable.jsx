import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useDisclosure } from '@heroui/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import axios from 'axios';
import callAPI from '@/config/callAPI';

/**
 * Hook untuk mengelola state, API call, dan logika bisnis DataTable ProjectVendor.
 *
 * FIX: Sebelumnya fetchVendors dibuat ulang setiap render (useCallback deps berubah),
 * menyebabkan useEffect terpicu berkali-kali dan fetch berlipat ganda.
 * Solusi: gunakan useRef untuk membaca state terkini di dalam fetchVendors yang stabil,
 * dan gunakan fetchTrigger (counter) sebagai satu-satunya sinyal untuk useEffect.
 */
export function useProjectVendorTable({ externalRefreshKey, onExternalRefresh }) {
    // --- State Pagination & Data ---
    const [currentPage, setCurrentPage] = useState(1);
    const [perPage, setPerPage] = useState(10);
    const [searchTerm, setSearchTerm] = useState('');
    const [globalFilter, setGlobalFilter] = useState('');
    const [sorting, setSorting] = useState([]);
    const [data, setData] = useState([]);
    const [totalPages, setTotalPages] = useState(0);
    const [lastPage, setLastPage] = useState(1);
    const [prevPage, setPrevPage] = useState(null);
    const [nextPage, setNextPage] = useState(null);

    // --- State UI ---
    const [deleteId, setDeleteId] = useState(null);
    const [isLoading, setIsLoading] = useState(false);
    const [isReloading, setIsReloading] = useState(false);

    // Trigger tunggal untuk memaksa fetch. Increment = fetch baru.
    const [fetchTrigger, setFetchTrigger] = useState(0);

    // Ref untuk membaca nilai state terkini di dalam fetchVendors tanpa membuat fungsi baru.
    const currentPageRef = useRef(currentPage);
    const perPageRef = useRef(perPage);
    const globalFilterRef = useRef(globalFilter);
    const sortingRef = useRef(sorting);

    currentPageRef.current = currentPage;
    perPageRef.current = perPage;
    globalFilterRef.current = globalFilter;
    sortingRef.current = sorting;

    const { isOpen, onOpen, onOpenChange } = useDisclosure();

    // --- API: Fetch Data ---
    // Referensi stabil (deps kosong), membaca state via ref.
    const fetchVendors = useCallback(async () => {
        try {
            setIsLoading(true);
            const sortItem = sortingRef.current.length > 0 ? sortingRef.current[0] : null;
            const response = await axios.get('/api/vendor/transaction-vendor', {
                params: {
                    page: currentPageRef.current,
                    load: perPageRef.current,
                    search: globalFilterRef.current || '',
                    filter: sortItem?.id || '',
                    direction: sortItem?.desc ? 'desc' : 'asc',
                },
                headers: { Authorization: `Bearer ${localStorage.getItem('token')}` },
            });

            const {
                data: responseData,
                current_page,
                prev_page_url,
                next_page_url,
                last_page,
            } = response.data.result;

            // Dedup: jika PO Number sama muncul 1 saja (sesuai request user)
            const deduped = Array.isArray(responseData)
                ? Array.from(new Map(responseData.map((r) => [r.PONum || r.id, r])).values())
                : responseData;
            setData(deduped);
            setTotalPages(last_page);
            setCurrentPage((prev) => (prev !== current_page ? current_page : prev));
            setPrevPage((prev) => (prev !== prev_page_url ? prev_page_url : prev));
            setNextPage((prev) => (prev !== next_page_url ? next_page_url : prev));
            setLastPage((prev) => (prev !== last_page ? last_page : prev));
        } catch (error) {
            console.error('Failed to fetch vendors:', error);
        } finally {
            setIsLoading(false);
            setIsReloading(false);
        }
    }, []); // eslint-disable-line react-hooks/exhaustive-deps

    // --- API: Delete Data ---
    const deleteData = useCallback((id) => {
        const url = '/api/vendor/transaction-vendor/' + id + '/destroy';
        return callAPI({ url, method: 'DELETE', token: true });
    }, []);

    // --- Effect: Fetch saat fetchTrigger berubah ---
    // fetchVendors stabil, sehingga effect ini HANYA jalan saat fetchTrigger increment.
    useEffect(() => {
        fetchVendors();
    }, [fetchTrigger, fetchVendors]);

    // --- Effect: externalRefreshKey dari Index (draft/submit/edit) → auto reload tabel ---
    useEffect(() => {
        if (externalRefreshKey !== undefined && externalRefreshKey > 0) {
            setFetchTrigger((prev) => prev + 1);
        }
    }, [externalRefreshKey]);

    // --- Effect: page, perPage, sorting berubah → trigger fetch ---
    useEffect(() => {
        setFetchTrigger((prev) => prev + 1);
    }, [currentPage, perPage, sorting]);

    // --- Effect: Debounce search input ---
    useEffect(() => {
        const timer = setTimeout(() => {
            setGlobalFilter(searchTerm);
            setCurrentPage(1); // reset ke halaman 1 saat search berubah
        }, 500);
        return () => clearTimeout(timer);
    }, [searchTerm]);

    // --- Effect: globalFilter berubah (setelah debounce) → trigger fetch ---
    useEffect(() => {
        setFetchTrigger((prev) => prev + 1);
    }, [globalFilter]);

    // --- Handlers ---
    const handleReload = useCallback(() => {
        if (isOpen) {
            onOpenChange(false);
            setDeleteId(null);
        }
        // Increment fetchTrigger — TIDAK panggil fetchVendors langsung untuk hindari double fetch
        setIsReloading(true);
        setFetchTrigger((prev) => prev + 1);
    }, [isOpen, onOpenChange]);

    const handleDelete = useCallback(async () => {
        try {
            setIsLoading(true);
            const res = await deleteData(deleteId);
            if (res.data.meta.code === 200) {
                onOpenChange(false);
                setDeleteId(null);
                setTimeout(() => {
                    showSuccessToast('Data berhasil dihapus');
                    setFetchTrigger((prev) => prev + 1);
                    // Trigger Index reload agar PO list (inertia props) fresh setelah delete
                    if (typeof onExternalRefresh === 'function') onExternalRefresh();
                }, 300);
            }
        } catch (error) {
            showErrorToast('Data gagal dihapus');
            onOpenChange(false);
            setDeleteId(null);
        } finally {
            setIsLoading(false);
        }
    }, [deleteId, deleteData, onOpenChange, onExternalRefresh]);

    const handleNext = useCallback(() => {
        if (currentPage < lastPage) setCurrentPage((prev) => prev + 1);
    }, [currentPage, lastPage]);

    const handlePrevious = useCallback(() => {
        if (currentPage > 1) setCurrentPage((prev) => prev - 1);
    }, [currentPage]);

    const handleSearch = useCallback((e) => {
        setSearchTerm(e.target.value);
    }, []);

    const handlePerPageChange = useCallback((newPerPage) => {
        setPerPage(parseInt(newPerPage));
        setCurrentPage(1);
    }, []);

    const openUrl = useCallback((url) => {
        const urlPattern = new RegExp(
            '^(https?:\\/\\/)?' +
                '((([a-z\\d]([a-z\\d-]*[a-z\\d])*)\\.)+[a-z]{2,}|' +
                '((\\d{1,3}\\.){3}\\d{1,3}))' +
                '(\\:\\d+)?(\\/[-a-z\\d%_.~+]*)*' +
                '(\\?[;&a-z\\d%_.~+=-]*)?' +
                '(\\#[-a-z\\d_]*)?$',
            'i',
        );
        if (urlPattern.test(url)) {
            window.open(url, '_blank');
        } else {
            console.error('Invalid URL:', url);
        }
    }, []);

    return {
        // state
        data,
        currentPage,
        perPage,
        searchTerm,
        sorting,
        totalPages,
        lastPage,
        prevPage,
        nextPage,
        deleteId,
        isLoading,
        isReloading,
        isOpen,
        // setters
        setSorting,
        setDeleteId,
        onOpen,
        onOpenChange,
        // handlers
        handleReload,
        handleDelete,
        handleNext,
        handlePrevious,
        handleSearch,
        handlePerPageChange,
        openUrl,
        // expose untuk refresh eksternal (misal dari create/edit/resend)
        refreshData: () => setFetchTrigger((prev) => prev + 1),
    };
}
