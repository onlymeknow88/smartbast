import {
    Autocomplete,
    AutocompleteItem,
    Button,
    Checkbox,
    Divider,
    Input,
    Link,
    Modal,
    ModalBody,
    ModalContent,
    ModalFooter,
    ModalHeader,
    Radio,
    RadioGroup,
    Textarea,
    useDisclosure,
} from '@heroui/react';
import { IconPlus, IconSearch } from '@tabler/icons-react';
import { cn, formatCurrency } from '@/lib/utils';
import { showErrorToast, showSuccessToast } from '@/lib/toastUtlis';
import { useEffect, useMemo, useRef, useState } from 'react';

import CheckProgressTableWithGuarantee from './components/WithGuarantee/CheckProgressTable';
import CheckProgressTableWithoutGuarantee from './components/WithoutGuarantee/CheckProgressTable';
import DynamicTable from './Partials/DynamicTable';
import { FileUpload } from './Partials/FileUpload';
import LoadingModal from '@/Components/LoadingModal';
import TermSheetModal from './Partials/TermSheetModal';
import { X } from 'lucide-react';
import axios from 'axios';
import callAPI from '@/config/callAPI';
import { useForm } from '@inertiajs/react';
import { useLanguage } from '@/hooks/useLanguage';

export function Create({ projects, ba_types, companies, refreshFunction }) {
    const { t, lang, setLang } = useLanguage();
    const [isLoading, setIsLoading] = useState(false);
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const [isDraftLoading, setIsDraftLoading] = useState(false);
    const [isSubmitLoading, setIsSubmitLoading] = useState(false);
    const [isDpGuaranteeExpired, setIsDpGuaranteeExpired] = useState(false);
    const [isPerformanceGuaranteeExpired, setIsPerformanceGuaranteeExpired] = useState(false);
    const [isDisabledBoq, setIsDisabledBoq] = useState(false);

    // Bug fix 1: read localStorage inside component so it's fresh on each mount
    const getInitialData = () => JSON.parse(localStorage.getItem('Vendor')) || {
        idProject: '',
        BAType: '',
        ProjectName: '',
        VendorName: '',
        Currency: '',
        ProjectValue: '',
        ProgressValue: '',
        WorkProgressPercent: '',
        PICName: '',
        PICPosition: '',
        PICAddress: '',
        WithGuarantee: '',
        WithDeviasi: '',
        WithRetency: '',
        PercentRetency: '',
        WithPotongDiakhir: '',
        PotongDiakhir: '',
        WithPotongProposional: '',
        PotongProposional: '',
        RealisasiSama: '',
        RealisasiTidakSama: '',
        CustomMaxProgress: '',
        is_progress_pekerjaan: null,
        KetDeviasi: '',
        worksheet_projects: [],
        upload_file: [],
        project_pos: [],
        berita_acara: [],
        berita_acara_summary: [],
        isAdjusmentActive: false,
        adjusment: '',
        adjusmentMode: 'plus',
        ValidityPeriodGuaranteeEnd: '',
        ContractValue: '',
        selectedPoNum: '',
    };

    const { data, setData, reset } = useForm(getInitialData);

    const [termSheet, setTermSheet] = useState([]);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedRows, setSelectedRows] = useState([]);
    const [isActiveSubmit, setActiveSubmit] = useState(false);
    const [isProgressPekerjaan, setIsProgressPekerjaan] = useState(false);

    const [worksheetBa, setWorksheetBa] = useState([]);
    const [dataBast, setDataBast] = useState(null);

    const [isTableVisible, setIsTableVisible] = useState(false);

    // Bug fix 2: use ref to avoid stale closure in debounce
    const dataRef = useRef(data);
    useEffect(() => { dataRef.current = data; }, [data]);

    const saveTimeoutRef = useRef(null);
    const saveToLocalStorageDebounced = () => {
        if (saveTimeoutRef.current) clearTimeout(saveTimeoutRef.current);
        saveTimeoutRef.current = setTimeout(() => {
            localStorage.setItem('Vendor', JSON.stringify(dataRef.current));
        }, 500);
    };

    useEffect(() => {
        if (Object.keys(data).length > 0) {
            saveToLocalStorageDebounced();
        }
        return () => {
            if (saveTimeoutRef.current) clearTimeout(saveTimeoutRef.current);
            localStorage.setItem('Vendor', JSON.stringify(dataRef.current));
        };
    }, [data]);

    const [project_type, setProjectType] = useState('');
    const [totalBAPPPercentage, setTotalBAPPPercentage] = useState(0);
    const [percentRetency, setPercentRetency] = useState(0);

    const fetchProject = async (value) => {
        let projectId = value ? String(value) : null;
        let selectedPoNum = null;
        if (projectId && projectId.includes('_')) {
            const parts = projectId.split('_');
            projectId = parts[0];
            selectedPoNum = parts[1];
        }

        // Reset form data immediately
        setData((prev) => ({
            ...prev,
            idProject: null,
            selectedPoNum: null,
            worksheet_projects: [],
            ProjectValue: '',
            VendorName: '',
            ProjectName: '',
            Currency: '',
            project_pos: [],
            berita_acara: [],
            WithPotongDiakhir: '',
            PotongDiakhir: '',
            WithPotongProposional: '',
            PotongProposional: '',
            RealisasiSama: '',
            RealisasiTidakSama: '',
            DpValue: '',
            CustomMaxProgress: '',
            DpValidityPeriodStart: '',
            DpValidityPeriodEnd: '',
        }));

        setActiveSubmit(false);
        setTermSheet([]);
        setSelectedRows([]);
        setAppSCurvedFile(null);
        setDokumenScan(null);
        setDokumentasiProgress(null);
        setRincianProgress(null);
        setOtherDokumen([]);
        setWorksheetBa([]);
        setDokumenGuarantee(null);
        setProjectType('');
        setTotalBAPPPercentage(0);
        setPercentRetency('0');

        // If no valid project ID, skip API call and just reset
        if (!projectId) {
            setIsLoading(false);
            setIsDisabledBoq(false);
            return;
        }

        setIsLoading(true);

        try {
            const res = await showDataProject(projectId);

            if (res.data.meta.code === 200) {
                const result = res.data.result;

                setProjectType(result.ProjectType);

                const total = Array.isArray(result.berita_acara)
                    ? result.berita_acara.reduce((sum, ba) => sum + (parseFloat(ba.WorkProgressPercent) || 0), 0)
                    : 0;

                setTotalBAPPPercentage(parseFloat(total.toFixed(2)));
                setPercentRetency(parseFloat(result.PercentRetency ?? 0).toFixed(2));
                setWorksheetBa(result.worksheet_ba || []); // Set worksheetBa state
                setDataBast(result.bast_first || null); // Set bast state as object, not array

                let projectPOs = result.project_pos || [];
                if (selectedPoNum) {
                    projectPOs = projectPOs.filter(po => String(po.PONum) === String(selectedPoNum));
                }
                setData((prev) => ({
                    ...prev,
                    idProject: result.id,
                    selectedPoNum: selectedPoNum,
                    WithGuarantee: result.WithGuarantee,
                    ProjectName: result.ProjectName,
                    VendorName: result.vendor?.VendorName || result.VendorName || '',
                    ProjectValue: result.ProjectValue,
                    Currency: result.Currency,
                    project_pos: projectPOs,
                    berita_acara: result.berita_acara || [],
                    WithRetency: result.WithRetency,
                    PercentRetency: result.PercentRetency,
                    WithPotongDiakhir: result.WithPotongDiakhir,
                    PotongDiakhir: result.PotongDiakhir,
                    WithPotongProposional: result.WithPotongProposional,
                    PotongProposional: result.PotongProposional,
                    RealisasiSama: result.RealisasiSama,
                    RealisasiTidakSama: result.RealisasiTidakSama,
                    CustomMaxProgress: result.CustomMaxProgress,
                     DpValue: result.DpValue,
                     DpValidityPeriodStart: result.DpValidityPeriodStart,
                     DpValidityPeriodEnd: result.DpValidityPeriodEnd,
                     ValidityPeriodGuaranteeEnd: result.ValidityPeriodGuaranteeEnd,
                     ContractValue: result.ContractValue || '',
                }));
                setIsDisabledBoq(true);
            } else {
                // Handle API failure: still keep form cleared
                console.warn('Project fetch failed:', res.data.meta.message);
            }
        } catch (error) {
            console.error('Error fetching project:', error);
            // Optionally show toast or message
        } finally {
            setIsLoading(false);
        }
    };

    const debouncedCheckProject = useRef(null);
    useEffect(() => {
        if (data.idProject) {
            if (debouncedCheckProject.current) clearTimeout(debouncedCheckProject.current);
            debouncedCheckProject.current = setTimeout(() => {
                const SumTotalValueBOQ = data.worksheet_projects?.reduce((acc, item) => {
                    const val = parseFloat(item.Invoice) || 0;
                    return acc + val;
                }, 0);
                setTotalBOQ(SumTotalValueBOQ);
            }, 500);
        }
        return () => {
            if (debouncedCheckProject.current) clearTimeout(debouncedCheckProject.current);
        };
    }, [data.idProject, data.worksheet_projects]);

    const [sumPercentage, setSumPercentage] = useState(0);
    useEffect(() => {
        const sum = parseFloat(data.WorkProgressPercent || 0) + (totalBAPPPercentage || 0);
        const roundedSum = Math.min(parseFloat(sum.toFixed(2)), 100);
        setSumPercentage(prev => prev !== roundedSum ? roundedSum : prev);
    }, [data.WorkProgressPercent, totalBAPPPercentage]);

    // Check if DP guarantee (uang muka) is expired and has remaining deduction
    useEffect(() => {
        if (data.DpValue && data.DpValidityPeriodEnd && data.NilaiTagihan) {
            const today = new Date();
            const dpEndDate = new Date(data.DpValidityPeriodEnd);
            const nilaiTagihan = parseFloat(data.NilaiTagihan || 0);
            const potonganUangMukaPercent = parseFloat(data.PotonganUangMuka || 0);
            const potonganUangMukaValue = ((potonganUangMukaPercent / 100) * nilaiTagihan) || 0;
            const sisaPotonganUangMuka = parseFloat(data.DpValue || 0) - potonganUangMukaValue;

            if (dpEndDate < today && sisaPotonganUangMuka > 0) {
                setIsDpGuaranteeExpired(true);
            } else {
                setIsDpGuaranteeExpired(false);
            }
        } else {
            setIsDpGuaranteeExpired(false);
        }
    }, [data.DpValue, data.DpValidityPeriodEnd, data.NilaiTagihan, data.PotonganUangMuka]);

    // Check if performance guarantee (jaminan pelaksanaan) is expired
    useEffect(() => {
        const withGuarantee = data.WithGuarantee === true || data.WithGuarantee === 1 || data.WithGuarantee === '1' || data.WithGuarantee === 'true';
        if (withGuarantee && data.ValidityPeriodGuaranteeEnd) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            const guaranteeEnd = new Date(data.ValidityPeriodGuaranteeEnd);
            guaranteeEnd.setHours(0, 0, 0, 0);
            setIsPerformanceGuaranteeExpired(guaranteeEnd < today);
        } else {
            setIsPerformanceGuaranteeExpired(false);
        }
    }, [data.WithGuarantee, data.ValidityPeriodGuaranteeEnd]);

    const [progressBAST, setProgressBAST] = useState(0);
    const [targetPercentage, setTargetPercentage] = useState(100);

    const [totalBOQ, setTotalBOQ] = useState(0);
    const [deviasiPercent, setDeviasiPercent] = useState(0);
    const [totalProgressCorective, setTotalProgressCorective] = useState(0);
    const [isWithDeviasi, setIsWithDeviasi] = useState(false);

    // Bug fix 3: single setData call for WithDeviasi
    const handleCheckboxChangeWithDeviasi = (checked) => {
        setIsWithDeviasi(checked);
        if (checked) {
            const deviasi = Math.max(0, 100 - sumPercentage);
            setDeviasiPercent(deviasi);
            setTotalProgressCorective(totalBAPPPercentage + parseFloat(data.WorkProgressPercent || 0) + deviasi);
            setData((prev) => ({ ...prev, WithDeviasi: 1 }));
        } else {
            setDeviasiPercent(0);
            setTotalProgressCorective(0);
            setData((prev) => ({ ...prev, WithDeviasi: 0 }));
        }
    };

    const fetchTermSheet = async (id) => {
        setIsLoading(true);
        const res = await getTermSheet(id);
        if (res.data.meta.code === 200) {
            setTimeout(() => {
                setTermSheet(res.data.result);
                setIsModalOpen(true);
                setIsLoading(false);
            }, 1000);
        }
    };

    const handleCloseDialog = () => {
        // Reset form completely
        resetForm();
        setIsModalOpen(false);
        setIsWithDeviasi(false);
        onOpenChange(false);
    };

    // File Upload States
    const [appSCurvedFile, setAppSCurvedFile] = useState(null);
    const [dokumenScan, setDokumenScan] = useState(null);
    const [dokumentasiProgress, setDokumentasiProgress] = useState(null);
    const [rincianProgress, setRincianProgress] = useState(null);
    const [otherDokumen, setOtherDokumen] = useState([]);
    const [dokumenGuarantee, setDokumenGuarantee] = useState(null);
    // Mandatory: scancopy draft BAPP/BAST yang sudah ditandatangani basah PIC vendor.
    // Alur: Generate Draft (BE) -> Print -> TTD basah -> Upload di sini -> Submit for Approval.
    const [signedBappBast, setSignedBappBast] = useState(null);
    const [errors, setErrors] = useState({});

    // Cek apakah file mandatory / required belum diunggah:
    // - Jika Project: appSCurvedFile, dokumentasiProgress, rincianProgress, signedBappBast
    // - Jika Non Project: dokumenScan, signedBappBast
    // Selama belum lengkap, button Submit for Approval didisabled dan hanya Save as Draft yang aktif.
    const hasMissingRequiredFiles = useMemo(() => {
        if (!project_type) return true;
        if (project_type === 'Project') {
            return !appSCurvedFile || !dokumentasiProgress || !rincianProgress || !signedBappBast;
        }
        if (project_type === 'Non Project') {
            return !dokumenScan || !signedBappBast;
        }
        return !signedBappBast;
    }, [project_type, appSCurvedFile, dokumentasiProgress, rincianProgress, dokumenScan, signedBappBast]);

    const handleFileChange = (name, fileOrFiles) => {
        const allowedTypes = {
            dokumenGuarantee: [
                'application/pdf',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            otherDokumen: [
                'application/pdf',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/zip',
                'application/x-zip-compressed',
            ],
            default: ['application/pdf'],
        };

        const validTypes = allowedTypes[name] || allowedTypes.default;

        // 🔴 Handle removal: fileOrFiles is null or empty array
        if (!fileOrFiles || (Array.isArray(fileOrFiles) && fileOrFiles.length === 0)) {
            switch (name) {
                case 'appSCurvedFile':
                    setAppSCurvedFile(null);
                    setData('appSCurvedFile', null);
                    break;
                case 'dokumenScan':
                    setDokumenScan(null);
                    setData('dokumenScan', null);
                    break;
                case 'dokumentasiProgress':
                    setDokumentasiProgress(null);
                    setData('dokumentasiProgress', null);
                    break;
                case 'rincianProgress':
                    setRincianProgress(null);
                    setData('rincianProgress', null);
                    break;
                case 'otherDokumen':
                    setOtherDokumen([]);
                    setData('otherDokumen', []);
                    break;
                case 'dokumenGuarantee':
                    setDokumenGuarantee(null);
                    setData('dokumenGuarantee', null);
                    break;
                case 'signedBappBast':
                    setSignedBappBast(null);
                    setData('signedBappBast', null);
                    break;
                default:
                    break;
            }
            return; // Exit early
        }

        // Normalize input: single file or multiple
        const files = Array.isArray(fileOrFiles) ? fileOrFiles : [fileOrFiles];

        const validFiles = files.filter((f) => validTypes.includes(f.type));
        const invalidFiles = files.filter((f) => !validTypes.includes(f.type));

        // Show warning for invalid types
        if (invalidFiles.length > 0) {
            showErrorToast(
                `Invalid file type: ${invalidFiles.map((f) => f.name).join(', ')}. Allowed: ${
                    name === 'dokumenGuarantee'
                        ? 'PDF, DOCX, XLSX'
                        : name === 'otherDokumen'
                          ? 'PDF, DOCX, XLSX, ZIP'
                          : 'PDF'
                }`,
            );
        }

        // Update state based on field name
        switch (name) {
            case 'appSCurvedFile':
                setAppSCurvedFile(validFiles[0] || null);
                setData('appSCurvedFile', validFiles[0] || null);
                break;

            case 'dokumenScan':
                setDokumenScan(validFiles[0] || null);
                setData('dokumenScan', validFiles[0] || null);
                break;

            case 'dokumentasiProgress':
                setDokumentasiProgress(validFiles[0] || null);
                setData('dokumentasiProgress', validFiles[0] || null);
                break;

            case 'rincianProgress':
                setRincianProgress(validFiles[0] || null);
                setData('rincianProgress', validFiles[0] || null);
                break;

            case 'otherDokumen':
                const newFiles = validFiles;
                setOtherDokumen((prev) => [...prev, ...newFiles]);
                setData('otherDokumen', [...otherDokumen, ...newFiles]);
                break;

            case 'dokumenGuarantee':
                setDokumenGuarantee(validFiles[0] || null);
                setData('dokumenGuarantee', validFiles[0] || null);
                break;

            case 'signedBappBast':
                setSignedBappBast(validFiles[0] || null);
                setData('signedBappBast', validFiles[0] || null);
                break;

            default:
                console.warn('Unknown file input:', name);
        }
    };

    const handleSubmit = async (type) => {
        if (type === 'Draft') setIsDraftLoading(true);
        if (type === 'Submit') setIsSubmitLoading(true);

        const token = localStorage.getItem('token');
        try {
            let res;
            if (type === 'Draft') {
                res = await draftApp(type);
            } else if (type === 'Submit') {
                if (hasMissingRequiredFiles) {
                    showErrorToast('File mandatory / required belum lengkap. Harap upload semua file yang wajib sebelum Submit for Approval.');
                    setIsSubmitLoading(false);
                    return;
                }
                res = await submitAppData(type);
            } else {
                showErrorToast('Invalid type');
                setIsDraftLoading(false);
                setIsSubmitLoading(false);
                return;
            }

            if (res.error || res.data.meta.code !== 200) {
                setErrors(res.data);
                showErrorToast('Submission failed. Check inputs.');
                setIsDraftLoading(false);
                setIsSubmitLoading(false);
                return;
            }

            // Bulletproof resolution for berita_acara.id supporting all casing styles (snake_case, camelCase, lowercase)
            let id = null;
            if (res.data?.result) {
                const keys = Object.keys(res.data.result);
                const baKey = keys.find(k => k.toLowerCase().replace('_', '') === 'beritaacara');
                if (baKey) {
                    id = res.data.result[baKey]?.id;
                }
            }
            if (!id) {
                showErrorToast('Gagal mendapatkan ID dokumen dari server.');
                setIsDraftLoading(false);
                setIsSubmitLoading(false);
                return;
            }

            // === UPLOAD FILE SUPPORT ===
            if (otherDokumen && otherDokumen.length > 0) {
                const fd = new FormData();
                otherDokumen.forEach((f) => fd.append('fileSupport[]', f));
                fd.append('NameType', 'otherDokumen');
                fd.append('id', id);
                const resSupport = await axios.post(
                    '/api/vendor/transaction-vendor/upload-file-support',
                    fd,
                    headers(token),
                );
                if (!resSupport.data || resSupport.data.meta?.code !== 200) {
                    showErrorToast('Upload dokumen support gagal!');
                    setIsDraftLoading(false);
                    setIsSubmitLoading(false);
                    return;
                }
            }

            // === UPLOAD FILE GUARANTEE ===
            if (dokumenGuarantee) {
                const fd = new FormData();
                fd.append('fileSupport', dokumenGuarantee);
                fd.append('NameType', 'dokumenGuarantee');
                fd.append('id', id);
                const resGuarantee = await axios.post(
                    '/api/vendor/transaction-vendor/upload-file-guarantee',
                    fd,
                    headers(token),
                );
                if (!resGuarantee.data || resGuarantee.data.meta?.code !== 200) {
                    showErrorToast('Upload dokumen guarantee gagal!');
                    setIsDraftLoading(false);
                    setIsSubmitLoading(false);
                    return;
                }
            }

            // === UPLOAD FILE MAIN ===
            // signedBappBast dipetakan ke NameType mandatory signed_bapp_bast di backend.
            const fileUploads = [
                { file: appSCurvedFile, name: 'appSCurvedFile' },
                { file: dokumenScan, name: 'dokumenScan' },
                { file: dokumentasiProgress, name: 'dokumentasiProgress' },
                { file: rincianProgress, name: 'rincianProgress' },
                { file: signedBappBast, name: 'signedBappBast' },
            ].filter(({ file }) => file);

            if (fileUploads.length > 0) {
                const maxTotalSize = 10 * 1024 * 1024;
                const totalSize = fileUploads.reduce((sum, { file }) => sum + file.size, 0);
                if (totalSize > maxTotalSize) {
                    showErrorToast(
                        `Total file size exceeds 10MB. Current total: ${(totalSize / (1024 * 1024)).toFixed(2)}MB`,
                    );
                    setIsDraftLoading(false);
                    setIsSubmitLoading(false);
                    return;
                }

                const fd = new FormData();
                fileUploads.forEach(({ file, name }) => {
                    fd.append('files[]', file);
                    fd.append('NameType[]', name);
                });
                fd.append('type', type);
                fd.append('id', id);
                const resMain = await axios.post('/api/vendor/transaction-vendor/upload-file', fd, headers(token));
                if (!resMain.data || resMain.data.meta?.code !== 200) {
                    showErrorToast('Upload dokumen utama gagal!');
                    setIsDraftLoading(false);
                    setIsSubmitLoading(false);
                    return;
                }
            }

            // Bug fix 5: sendReviewer BEFORE resetForm/modal close so id is still valid
            if (type === 'Submit') await sendReviewer(id);

            showSuccessToast('Submission successful!');
            resetForm();
            if (refreshFunction) refreshFunction();

            // Close modal after all operations complete
            onOpenChange(false);
        } catch (error) {
            console.error(error);
            showErrorToast('Submission error. Try again.');
        } finally {
            setIsDraftLoading(false);
            setIsSubmitLoading(false);
            setIsLoading(false);
        }
    };

    const headers = (token) => ({
        headers: {
            'Content-Type': 'multipart/form-data',
            Accept: 'application/json',
            Authorization: `Bearer ${token}`,
        },
    });

    const resetForm = () => {
        // Remove localStorage first
        localStorage.removeItem('Vendor');

        // Reset form data to initial empty state
        setData({
            idProject: '',
            BAType: '',
            ProjectName: '',
            VendorName: '',
            Currency: '',
            ProjectValue: '',
            ProgressValue: '',
            WorkProgressPercent: '',
            PICName: '',
            PICPosition: '',
            PICAddress: '',
            WithGuarantee: '',
            WithDeviasi: '',
            WithRetency: '',
            PercentRetency: '',
            WithPotongDiakhir: '',
            PotongDiakhir: '',
            WithPotongProposional: '',
            PotongProposional: '',
            RealisasiSama: '',
            RealisasiTidakSama: '',
            CustomMaxProgress: '',
            is_progress_pekerjaan: null,
            KetDeviasi: '',
            worksheet_projects: [],
            upload_file: [],
            project_pos: [],
            berita_acara: [],
            berita_acara_summary: [],
            isAdjusmentActive: false,
            adjusment: '',
            adjusmentMode: 'plus',
        });

        // Reset all file states
        setAppSCurvedFile(null);
        setDokumenScan(null);
        setDokumentasiProgress(null);
        setRincianProgress(null);
        setOtherDokumen([]);
        setDokumenGuarantee(null);

        // Reset other states
        setProjectType('');
        setTermSheet([]);
        setSelectedRows([]);
        setWorksheetBa([]);
        setDataBast(null);
        setTotalBAPPPercentage(0);
        setPercentRetency(0);
        setIsDisabledBoq(false);
        setIsTableVisible(false);
    };

    const sendApproval = async (id) => {
        try {
            await axios.post('/api/send-approval', { id }, { headers: { Accept: 'application/json' } });
        } catch (err) {
            console.error('Approval send failed:', err);
        }
    };
    const sendReviewer = async (id) => {
        try {
            await axios.post('/api/send-reviewer', { id }, { headers: { Accept: 'application/json' } });
        } catch (err) {
            console.error('Approval send failed:', err);
        }
    };

    const handleChange = (e) => {
        const { name, value } = e.target;
        if (value.length <= 400) {
            setData(name, value);
        }
    };

    // Calculate total size of main files
    const getTotalMainFilesSize = () => {
        let total = 0;
        if (appSCurvedFile) total += appSCurvedFile.size || 0;
        if (dokumenScan) total += dokumenScan.size || 0;
        if (dokumentasiProgress) total += dokumentasiProgress.size || 0;
        if (rincianProgress) total += rincianProgress.size || 0;
        if (signedBappBast) total += signedBappBast.size || 0;
        return (total / (1024 * 1024)).toFixed(2); // Convert to MB
    };

    const calculateRemainingValues = () => {
        return data.project_pos?.map((projectPo) => {
            const { PONum, TotalValue, project_id } = projectPo;
            const matchingRows = data.worksheet_projects?.filter((row) => row.PONum === PONum);
            const totalInvoice = matchingRows.reduce((sum, row) => sum + (parseFloat(row.Invoice) || 0), 0);
            const remainingValue = parseFloat(TotalValue || 0) - totalInvoice;

            const bappRows = data.berita_acara?.filter((ba) => ba.project_id === project_id && ba.BAType === 'BAPP');
            const totalProgressValue = bappRows.reduce((sum, ba) => sum + (parseFloat(ba.ProgressValue) || 0), 0);
            const totalProgressExceeds = totalProgressValue + totalInvoice;

            const transactionValue = parseFloat(data.ProjectValue || 0);
            const exceeds = totalProgressExceeds > transactionValue;

            if (exceeds && !isActiveSubmit) {
                showErrorToast('Total invoice exceeds transaction value!');
                setActiveSubmit(true);
            }

            return { ...projectPo, RemainingValue: remainingValue.toFixed(2) };
        });
    };

    useEffect(() => {
        if (data.project_pos && data.worksheet_projects) {
            const updated = calculateRemainingValues();
            if (JSON.stringify(updated) !== JSON.stringify(data.project_pos)) {
                setData('project_pos', updated);
            }
        }
    }, [data.worksheet_projects, data.project_pos, data.ProjectValue]);

    // API functions
    const getTermSheet = (value) =>
        callAPI({
            url: `/api/vendor/transaction-vendor/${value}/term-sheet`,
            method: 'GET',
            token: true,
        });

    const showDataProject = (ProjectId) =>
        callAPI({
            url: `/api/vendor/transaction-vendor/${ProjectId}/show-project`,
            method: 'GET',
            token: true,
        });

    const draftApp = (type) =>
        callAPI({
            url: `/api/vendor/transaction-vendor?type=${type}`,
            method: 'POST',
            token: true,
            data,
        });

    const submitAppData = (type) =>
        callAPI({
            url: `/api/vendor/transaction-vendor?type=${type}`,
            method: 'POST',
            token: true,
            data,
        });

    const [isShowProgressPekerjaan, setIsShowProgressPekerjaan] = useState(false);

    const handleBaTypeChange = (key, index) => {
        setData('BAType', key);
        setIsDisabledBoq(true);
    };


    return (
        <>
            <Button
                className="bg-[#366175] text-white shadow-lg"
                size="md"
                variant="solid"
                onPress={onOpen}
                startContent={<IconPlus size={16} />}
                aria-label="Add new transaction"
            >
                Add
            </Button>

            {/* Loading Modal for fetchProject */}
            <LoadingModal
                loading={isDraftLoading || isSubmitLoading}
                setLoading={setIsDraftLoading || setIsSubmitLoading}
            />

            <Modal
                placement="center"
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                className="overflow-hidden"
                size="full"
                scrollBehavior="inside"
                backdrop="blur"
                isDismissable={false}
                isKeyboardDismissDisabled={false}
                hideCloseButton
                aria-label="add transaction"
                classNames={{
                    wrapper: 'overflow-hidden',
                }}
            >
                <ModalContent>
                    {(onClose) => (
                        <>
                            <ModalHeader className="flex flex-row justify-between items-center gap-1 bg-[#517789] text-white">
                                <span className="font-semibold text-white">{t('addTransaction')}</span>
                                <div className="flex items-center gap-2">
                                    {/* Language Switcher */}
                                    <div className="flex items-center gap-1 bg-white/10 rounded-lg p-1">
                                        <button
                                            onClick={() => setLang('id')}
                                            className={`px-2 py-1 rounded text-xs font-medium transition-colors ${lang === 'id' ? 'bg-white text-[#517789]' : 'text-white hover:bg-white/20'}`}
                                        >
                                            ID
                                        </button>
                                        <button
                                            onClick={() => setLang('en')}
                                            className={`px-2 py-1 rounded text-xs font-medium transition-colors ${lang === 'en' ? 'bg-white text-[#517789]' : 'text-white hover:bg-white/20'}`}
                                        >
                                            EN
                                        </button>
                                    </div>
                                    <Button
                                        isIconOnly
                                        variant="light"
                                        onPress={onClose}
                                        className="text-white hover:bg-white/20 min-w-unit-8 w-8 h-8"
                                        aria-label="Close modal"
                                        radius="full"
                                        size="sm"
                                    >
                                        <X size={16} />
                                    </Button>
                                </div>
                            </ModalHeader>
                            <ModalBody>
                                <div className="mb-4">
                                    <p className="text-sm text-gray-500">
                                        Attention: All fields marked with <span className="text-red-500">*</span> are
                                        required.
                                    </p>
                                </div>

                                <div className="space-y-6">
                                    <div className="grid lg:grid-cols-2 gap-4">
                                        <div className="space-y-2">
                                            <div className="flex items-end gap-2">
                                                {/* Autocomplete */}
                                                <Autocomplete
                                                    label="PO Number"
                                                    labelPlacement="outside"
                                                    onSelectionChange={(key) => fetchProject(key)}
                                                    placeholder="Select PO"
                                                    // isDisabled={isLoading}
                                                    // allowsEmptyCollection
                                                    selectedKey={(() => {
                                                        if (!data?.idProject) return undefined;
                                                        if (!data.selectedPoNum) return String(data.idProject);
                                                        const keyWithPo = `${data.idProject}_${data.selectedPoNum}`;
                                                        return projects.some((p) => String(p.project_id) === keyWithPo)
                                                            ? keyWithPo
                                                            : String(data.idProject);
                                                    })()} // controlled selected key
                                                    aria-label="Select PO Number"
                                                    size="md"
                                                    className="flex-grow"
                                                    // items={projects}
                                                >
                                                    {projects.map((item) => (
                                                        <AutocompleteItem key={item.project_id} value={item.project_id}>
                                                            {item.pos.label}
                                                        </AutocompleteItem>
                                                    ))}
                                                </Autocomplete>

                                                {/* Button - sejajar dengan bawah input */}
                                                {data?.BAType == 'BAPP' && (
                                                <Button
                                                    size="md"
                                                     color="primary"
                                                     isDisabled={!isDisabledBoq || isLoading}
                                                     onPress={() => fetchTermSheet(data.idProject)}
                                                    startContent={<IconSearch size={16} />}
                                                >
                                                    BoQ
                                                </Button>
                                                )}
                                            </div>
                                        </div>

                                        <div className="space-y-2">
                                            <Autocomplete
                                                label="BA Type"
                                                placeholder="Select BA Type"
                                                labelPlacement="outside"
                                                aria-label="Select BA Type"
                                                size="md"
                                                // items={ba_types}
                                                onSelectionChange={(key) => handleBaTypeChange(key)}
                                            >
                                                {ba_types.map((item) => (
                                                    <AutocompleteItem key={item.value}>{item.label}</AutocompleteItem>
                                                ))}
                                            </Autocomplete>
                                        </div>

                                        <div className="space-y-2">
                                            <Input
                                                size="md"
                                                isDisabled
                                                value={data.ProjectName}
                                                label="Transaction Name"
                                                labelPlacement="outside"
                                                placeholder="Enter Transaction Name"
                                                // onChange={(e) => setData('ProjectName', e.target.value)}
                                            />
                                        </div>
                                        <div className="space-y-2">
                                            <Input
                                                size="md"
                                                isDisabled
                                                value={data.VendorName}
                                                label="Vendor Name"
                                                labelPlacement="outside"
                                                placeholder="Enter Vendor Name"
                                                // onChange={(e) => setData('VendorName', e.target.value)}
                                            />
                                        </div>
                                        <div className="space-y-2">
                                            <Input
                                                size="md"
                                                isDisabled
                                                value={formatCurrency(data.ProjectValue, data.Currency)}
                                                label="Transaction Value"
                                                labelPlacement="outside"
                                                placeholder="Enter Transaction Value"
                                                onChange={(e) => {
                                                    const numericValue =
                                                        parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                                    setData('ProjectValue', numericValue);
                                                }}
                                            />
                                        </div>
                                        <div className="space-y-2">
                                            <Input
                                                size="md"
                                                isDisabled
                                                value={formatCurrency(data.ProgressValue, data.Currency)}
                                                label="Progress Value"
                                                labelPlacement="outside"
                                                placeholder="Enter Progress Value"
                                                onChange={(e) => {
                                                    const numericValue =
                                                        parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                                    setData('ProgressValue', numericValue);
                                                }}
                                            />
                                        </div>
                                        <div className="space-y-2">
                                            <Input
                                                size="md"
                                                isDisabled
                                                value={data.WorkProgressPercent}
                                                label="Progress Work"
                                                labelPlacement="outside"
                                                placeholder="Enter Progress Work"
                                                onChange={(e) => setData('WorkProgressPercent', e.target.value)}
                                            />
                                        </div>
                                        {data.BAType === 'BAST' && (
                                            <div className="flex gap-2 mt-2">
                                                <RadioGroup
                                                    label="Progress Completion Type"
                                                    classNames={{
                                                        label: 'text-sm',
                                                    }}
                                                    orientation="horizontal"
                                                    value={String(data.is_progress_pekerjaan)}
                                                    onValueChange={(key) => {
                                                        setData('is_progress_pekerjaan', parseInt(key));
                                                    }}
                                                >
                                                    <Radio value="1">{t('workCompleted')}</Radio>
                                                    <Radio value="0">{t('maintenanceCompleted')}</Radio>
                                                </RadioGroup>
                                            </div>
                                        )}
                                    </div>

                                    <div className="flex items-center space-x-2">
                                        <div className="grid lg:grid-cols-2 gap-4 w-full">
                                            <div className="grid flex-1 gap-2">
                                                <Button
                                                    size="md"
                                                    as={Link}
                                                    variant="light"
                                                    className="items-start justify-start p-0"
                                                    onClick={() => setIsTableVisible(!isTableVisible)}
                                                >
                                                    * Click for detailed information on the value of each PO
                                                </Button>
                                                <div className="flex items-center gap-4">
                                                    {isTableVisible && (
                                                        <table className="border-collapse">
                                                            <thead>
                                                                <tr>
                                                                    <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                                                        No
                                                                    </th>
                                                                    <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                                                        PO Number
                                                                    </th>
                                                                    <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                                                        Value
                                                                    </th>
                                                                    <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                                                        Remaining Value
                                                                    </th>
                                                                    {/* <th className="border border-gray-300 text-[13px] bg-[#043952] text-white p-2">
                                                                                            Progress Value Exceeds
                                                                                        </th> */}
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                {data?.project_pos?.map((row, index) => (
                                                                    <tr key={index}>
                                                                        <td className="border border-gray-300 text-[13px]  p-2">
                                                                            {index + 1}
                                                                        </td>
                                                                        <td className="border border-gray-300 text-[13px]  p-2">
                                                                            {row.PONum}
                                                                        </td>
                                                                        <td className="border border-gray-300 text-[13px] p-2">
                                                                            {formatCurrency(
                                                                                row.TotalValue,
                                                                                data.Currency,
                                                                            )}
                                                                        </td>
                                                                        <td className="border border-gray-300 text-[13px] p-2 bg-gray-100">
                                                                            {formatCurrency(
                                                                                row.RemainingValue,
                                                                                data.Currency,
                                                                            )}
                                                                        </td>
                                                                        {/* <td className={`"border border-gray-300 text-[13px] p-2 bg-gray-100", ${row.isOverProgress ? 'bg-red-500 text-white': 'bg-green-500 text-white'}`}>
                                                                                                {row.isOverProgress ? 'Exceeds' : 'Not Exceeds'}
                                                                                            </td> */}
                                                                    </tr>
                                                                ))}
                                                            </tbody>
                                                        </table>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {/* PIC Information */}
                                    <div className="space-y-2">
                                        <h3 className="text-lg font-semibold">PIC Information</h3>
                                        <div className="grid lg:grid-cols-2 gap-4">
                                            <Input
                                                isRequired
                                                size="md"
                                                labelPlacement="outside"
                                                label="PIC Name"
                                                placeholder="Enter PIC name"
                                                value={data.PICName}
                                                onChange={(e) => setData('PICName', e.target.value)}
                                                required
                                            />
                                            <Input
                                            isRequired
                                                size="md"
                                                labelPlacement="outside"
                                                label="PIC Position"
                                                placeholder="Enter PIC position"
                                                value={data.PICPosition}
                                                onChange={(e) => setData('PICPosition', e.target.value)}
                                                required
                                            />
                                        </div>
                                        <div className="grid lg:grid-cols-2 gap-4">
                                            <Textarea
                                            isRequired
                                                size="md"
                                                labelPlacement="outside"
                                                label="PIC Address"
                                                placeholder="Enter PIC address"
                                                value={data.PICAddress}
                                                onChange={(e) => setData('PICAddress', e.target.value)}
                                                minRows={3}
                                                maxRows={3}
                                                required
                                            />
                                        </div>
                                    </div>
                                </div>

                                <Divider className="my-4" />

                                <div className="w-full">
                                    <h1 className="font-bold mb-2">
                                        BoQ <span className="text-red-500">*</span>
                                    </h1>
                                    <DynamicTable
                                        closeModal={() => setIsModalOpen(false)}
                                        isActiveSubmit={isActiveSubmit}
                                        setActiveSubmit={setActiveSubmit}
                                        setData={setData}
                                        data={data}
                                        dataBast={dataBast}
                                        worksheetBa={worksheetBa}
                                        handleCloseDialog={handleCloseDialog}
                                    />

                                </div>

                                {data.BAType == 'BAST' && (
                                    <>
                                        {data.WithGuarantee === true || data.WithGuarantee === 1 || data.WithGuarantee === '1' || data.WithGuarantee === 'true' ? (
                                            <CheckProgressTableWithGuarantee
                                                data={data}
                                                totalBAPPPercentage={totalBAPPPercentage}
                                                percentRetency={percentRetency}
                                                sumPercentage={sumPercentage}
                                                isWithDeviasi={isWithDeviasi}
                                                setIsWithDeviasi={setIsWithDeviasi}
                                                setData={setData}
                                                handleChange={handleChange}
                                                setProgressBAST={setProgressBAST}
                                                setTargetPercentage={setTargetPercentage}
                                            />
                                        ) : (
                                            <CheckProgressTableWithoutGuarantee
                                                data={data}
                                                totalBAPPPercentage={totalBAPPPercentage}
                                                sumPercentage={sumPercentage}
                                                isWithDeviasi={isWithDeviasi}
                                                setIsWithDeviasi={setIsWithDeviasi}
                                                setData={setData}
                                                handleChange={handleChange}
                                                setProgressBAST={setProgressBAST}
                                                setTargetPercentage={setTargetPercentage}
                                            />
                                        )}
                                    </>
                                )}

                                <div className="space-y-4">
                                    <h3 className="text-lg font-semibold">File Attachments</h3>

                                    {/* Show total size for main files */}
                                    {(appSCurvedFile || dokumenScan || dokumentasiProgress || rincianProgress) && (
                                        <div className="flex items-center justify-between bg-gray-50 border border-gray-200 rounded-lg p-3">
                                            <span
                                                className={`text-sm font-medium ${parseFloat(getTotalMainFilesSize()) > 10 ? 'text-red-500' : 'text-gray-700'}`}
                                            >
                                                Total size of main files: {getTotalMainFilesSize()} MB / 10 MB
                                            </span>
                                            {parseFloat(getTotalMainFilesSize()) > 10 && (
                                                <span className="text-red-500 font-semibold text-sm">
                                                    ⚠ Exceeds limit!
                                                </span>
                                            )}
                                        </div>
                                    )}

                                    <div className="grid lg:grid-cols-2 gap-4">
                                        {project_type === 'Project' && (
                                            <>
                                                <FileUpload
                                                    name="appSCurvedFile"
                                                    label="Approved S Curved"
                                                    accept="application/pdf"
                                                    required
                                                    onFileChange={handleFileChange}
                                                    currentFile={appSCurvedFile}
                                                    single={true}
                                                    showMaxSize={true}
                                                    maxFileSize={3}
                                                    allFiles={{
                                                        appSCurvedFile,
                                                        dokumentasiProgress,
                                                        rincianProgress,
                                                        dokumenScan,
                                                    }}
                                                />

                                                <div>
                                                    <FileUpload
                                                        name="dokumentasiProgress"
                                                        label="Documentation Progress"
                                                        accept="application/pdf"
                                                        required
                                                        onFileChange={handleFileChange}
                                                        currentFile={dokumentasiProgress}
                                                        single={true}
                                                        showMaxSize={true}
                                                        maxFileSize={3}
                                                        allFiles={{
                                                            appSCurvedFile,
                                                            dokumentasiProgress,
                                                            rincianProgress,
                                                            dokumenScan,
                                                        }}
                                                    />
                                                </div>
                                                <div>
                                                    <FileUpload
                                                        name="rincianProgress"
                                                        label={t('progressDetail')}
                                                        accept="application/pdf"
                                                        required
                                                        onFileChange={handleFileChange}
                                                        currentFile={rincianProgress}
                                                        single={true}
                                                        showMaxSize={true}
                                                        maxFileSize={3}
                                                        allFiles={{
                                                            appSCurvedFile,
                                                            dokumentasiProgress,
                                                            rincianProgress,
                                                            dokumenScan,
                                                        }}
                                                    />
                                                </div>
                                            </>
                                        )}

                                        {project_type === 'Non Project' && (
                                            <FileUpload
                                                name="dokumenScan"
                                                label={t('scanApprovalDoc')}
                                                accept="application/pdf"
                                                required
                                                onFileChange={handleFileChange}
                                                currentFile={dokumenScan}
                                                single={true}
                                                showMaxSize={true}
                                                maxFileSize={10}
                                                allFiles={{
                                                    appSCurvedFile,
                                                    dokumentasiProgress,
                                                    rincianProgress,
                                                    dokumenScan,
                                                }}
                                            />
                                        )}

                                        <FileUpload
                                            name="otherDokumen"
                                            label={t('otherDocuments')}
                                            accept="application/pdf,.docx,.xlsx,application/zip"
                                            multiple
                                            onFileChange={handleFileChange}
                                            currentFile={otherDokumen}
                                        />

                                        {(data.WithGuarantee === true || data.WithGuarantee === 1 || data.WithGuarantee === '1' || data.WithGuarantee === 'true') && (
                                            <FileUpload
                                                name="dokumenGuarantee"
                                                label="Guarantee Document"
                                                accept="application/pdf,.docx,.xlsx"
                                                onFileChange={handleFileChange}
                                                currentFile={dokumenGuarantee}
                                            />
                                        )}


                                        <FileUpload
                                            name="signedBappBast"
                                            label="Scancopy Draft BAPP/BAST TTD Basah PIC (Mandatory)"
                                            accept="application/pdf"
                                            required
                                            onFileChange={handleFileChange}
                                            currentFile={signedBappBast}
                                            single={true}
                                            showMaxSize={true}
                                            maxFileSize={10}
                                            allFiles={{
                                                appSCurvedFile,
                                                dokumentasiProgress,
                                                rincianProgress,
                                                dokumenScan,
                                                signedBappBast,
                                            }}
                                        />
                                    </div>
                                </div>
                                <TermSheetModal
                                    isModalOpen={isModalOpen}
                                    closeModal={() => setIsModalOpen(false)}
                                    termSheet={termSheet}
                                    currency={data.Currency}
                                    project_pos={data.project_pos}
                                    setSelectedRows={setSelectedRows}
                                    setData={setData}
                                    worksheet_projects={data.worksheet_projects}
                                />
                            </ModalBody>
                            <ModalFooter className="flex-col items-stretch gap-2">
                                {/* Warning: Jaminan Pelaksanaan expired */}
                                {isPerformanceGuaranteeExpired && (
                                    <div className="w-full rounded-lg bg-red-50 border border-red-300 px-4 py-3 text-sm text-red-700 flex items-start gap-2">
                                        <span className="font-bold shrink-0">⚠</span>
                                        <span>
                                            Masa berlaku jaminan pelaksanaan telah berakhir
                                            {data.ValidityPeriodGuaranteeEnd ? ` (${new Date(data.ValidityPeriodGuaranteeEnd).toLocaleDateString('id-ID')})` : ''}.
                                            Pengajuan BAPP tidak dapat dilakukan. Harap perpanjang jaminan pelaksanaan terlebih dahulu.
                                        </span>
                                    </div>
                                )}
                                {/* Warning: DP guarantee expired */}
                                {isDpGuaranteeExpired && (
                                    <div className="w-full rounded-lg bg-orange-50 border border-orange-300 px-4 py-3 text-sm text-orange-700 flex items-start gap-2">
                                        <span className="font-bold shrink-0">⚠</span>
                                        <span>
                                            Masa berlaku jaminan uang muka telah berakhir dan masih terdapat sisa potongan. Pengajuan tidak dapat dilakukan.
                                        </span>
                                    </div>
                                )}
                                <div className="flex justify-end gap-2">
                                <Button
                                    variant="light"
                                    onPress={handleCloseDialog}
                                    isDisabled={isDraftLoading || isSubmitLoading}
                                >
                                    Cancel
                                </Button>
                                <Button
                                    color="default"
                                    onPress={() => handleSubmit('Draft')}
                                    isLoading={isDraftLoading}
                                    isDisabled={isSubmitLoading} // Optional: prevent both at once
                                >
                                    Save As Draft
                                </Button>
                                {data.BAType === 'BAST' ? (
                                    <Button
                                        color="primary"
                                        onPress={() => handleSubmit('Submit')}
                                        isLoading={isSubmitLoading}
                                        isDisabled={
                                            isDraftLoading ||
                                            isActiveSubmit ||
                                            isPerformanceGuaranteeExpired ||
                                            (!isWithDeviasi && progressBAST !== targetPercentage) ||
                                            hasMissingRequiredFiles
                                        }
                                        title={hasMissingRequiredFiles ? 'Lengkapi upload file mandatory / required terlebih dahulu untuk Submit for Approval' : ''}
                                    >
                                        Submit For Approval {data.BAType}
                                    </Button>
                                ) : (
                                    <Button
                                        color="primary"
                                        onPress={() => handleSubmit('Submit')}
                                        isLoading={isSubmitLoading}
                                        isDisabled={
                                            isDraftLoading ||
                                            isActiveSubmit ||
                                            isDpGuaranteeExpired ||
                                            isPerformanceGuaranteeExpired ||
                                            hasMissingRequiredFiles
                                        }
                                        title={hasMissingRequiredFiles ? 'Lengkapi upload file mandatory / required terlebih dahulu untuk Submit for Approval' : ''}
                                    >
                                        Submit For Approval {data.BAType}
                                    </Button>
                                )}
                                </div>
                            </ModalFooter>
                        </>
                    )}
                </ModalContent>
            </Modal>
        </>
    );
}
