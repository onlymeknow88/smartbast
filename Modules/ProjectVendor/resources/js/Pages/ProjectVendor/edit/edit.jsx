import {
    Autocomplete,
    AutocompleteItem,
    Button,
    Checkbox,
    Divider,
    Input,
    Link,
    Radio,
    RadioGroup,
    Textarea,
    useDisclosure,
} from '@heroui/react';
import { IconCheck, IconPencil, IconSearch } from '@tabler/icons-react';
import { cn, formatCurrency } from '@/lib/utils';
import { showErrorToast, showInfoToast, showSuccessToast } from '@/lib/toastUtlis';
import { useEffect, useMemo, useState } from 'react';
import { useForm, usePage } from '@inertiajs/react';

import CustomModal from '@/Components/CustomModal';
import DynamicTable from './Partials/DynamicTable';
import { FileUpload } from './Partials/FileUpload';
import LoadingModal from '@/Components/LoadingModal';
import SharePointFileViewer from './Partials/SharePointFileViewer';
import TermSheetModal from './Partials/TermSheetModal';
import { X } from 'lucide-react';
import axios from 'axios';
import callAPI from '@/config/callAPI';
import { useLanguage } from '@/hooks/useLanguage';

export default function Edit({ id, row, refreshData, handleReload }) {
    const { t, lang, setLang } = useLanguage();
    const { isOpen, onOpen, onOpenChange } = useDisclosure();
    const { projects, ba_types } = usePage().props;
    const user = atob(localStorage.getItem('user'));
    const [isLoading, setIsLoading] = useState(false);
    const [isSubmitLoading, setIsSubmitLoading] = useState(false);
    const [isDraftLoading, setIsDraftLoading] = useState(false);
    const [isDpGuaranteeExpired, setIsDpGuaranteeExpired] = useState(false);
    const [isPerformanceGuaranteeExpired, setIsPerformanceGuaranteeExpired] = useState(false);
    const [isWithDeviasi, setIsWithDeviasi] = useState(row?.WithDeviasi);
    const [errors, setErrors] = useState({});
    const [totalBAPPPercentage, setTotalBAPPPercentage] = useState(0);
    const [percentRetency, setPercentRetency] = useState(parseFloat(row?.PercentRetency || 0));
    const [sumPercentage, setSumPercentage] = useState(0);
    const [totalBOQ, setTotalBOQ] = useState(0);
    const [attachments, setAttachments] = useState(Array.isArray(row.attachments) ? row.attachments : []);
    const [termSheet, setTermSheet] = useState([]);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [selectedRows, setSelectedRows] = useState([]);
    const [isTableVisible, setIsTableVisible] = useState(false);
    const [deletedTypes, setDeletedTypes] = useState(new Set());
    const [worksheetBa, setWorksheetBa] = useState([]);
    const [dataBast, setDataBast] = useState(null);
    const [editingPoIndex, setEditingPoIndex] = useState(null); // Track which PO row is being edited
    const [approvalHistory, setApprovalHistory] = useState(false);

    const [isActiveSubmit, setActiveSubmit] = useState(false);

    // File States
    const [appSCurvedFile, setAppSCurvedFile] = useState(null);
    const [dokumenScan, setDokumenScan] = useState(null);
    const [dokumentasiProgress, setDokumentasiProgress] = useState(null);
    const [rincianProgress, setRincianProgress] = useState(null);
    const [otherDokumen, setOtherDokumen] = useState([]);
    const [dokumenGuarantee, setDokumenGuarantee] = useState(null);
    // Mandatory: scancopy draft TTD basah PIC vendor.
    const [signedBappBast, setSignedBappBast] = useState(null);

    const uniqueSavedPoNums = Array.from(new Set((row.worksheet_ba || []).map(w => w.PONum).filter(Boolean)));
    const initialSelectedPoNum = uniqueSavedPoNums.length === 1 ? uniqueSavedPoNums[0] : '';
    
    let initialProjectPos = row.project_pos || [];
    if (initialSelectedPoNum) {
        initialProjectPos = initialProjectPos.filter(po => po.PONum === initialSelectedPoNum);
    }

    const { data, setData } = useForm({
        idBeritaAcara: row.id,
        idProject: row.project_id || '',
        selectedPoNum: initialSelectedPoNum,
        Currency: row.Currency || '',
        BAType: row.BAType || '',
        ProjectType: row.ProjectType || '',
        ProjectName: row.ProjectName || '',
        VendorName: row.VendorName || '',
        ProjectValue: row.ProjectValue || '',
        ProgressValue: row.ProgressValue || '',
        WorkProgressPercent: row.WorkProgressPercent || '',
        PICName: row.PICName || '',
        PICPosition: row.PICPosition || '',
        PICAddress: row.PICAddress || '',
        WithGuarantee: row.WithGuarantee || '',
        worksheet_bas: row.worksheet_ba || [],
        attachments: row.attachments || [],
        project_pos: initialProjectPos,
        berita_acara: row.berita_acara || [],
        WithDeviasi: row.WithDeviasi || 0,
        KetDeviasi: row.KetDeviasi || '',
        WithRetency: row.WithRetency || '',
        PercentRetency: row.PercentRetency || '',
        is_progress_pekerjaan: row.is_progress_pekerjaan !== null && row.is_progress_pekerjaan !== undefined ? row.is_progress_pekerjaan : 1,
        summary: row.summary || null, // Summary dari BAST yang sedang di-edit
        ContractSign: row.ContractSign || 0,
        WithPotongProposional: row.WithPotongProposional || 0,
        PotongProposional: row.PotongProposional || '',
        WithPotongDiakhir: row.WithPotongDiakhir || 0,
        PotongDiakhir: row.PotongDiakhir || '',
        RealisasiSama: row.RealisasiSama || 0,
        RealisasiTidakSama: row.RealisasiTidakSama || 0,
        CustomMaxProgress: row.CustomMaxProgress || '',
        DpValue: row.DpValue || '',
        DpValidityPeriodStart: row.DpValidityPeriodStart || '',
        DpValidityPeriodEnd: row.DpValidityPeriodEnd || '',
        PotonganUangMuka: row.PotonganUangMuka || '',
        PotonganRetensi: row.PotonganRetensi || '',
        NilaiTagihan: row.NilaiTagihan || '',
        isAdjusmentActive: row.isAdjusmentActive || false,
        adjusment: row.adjusment || 0,
        adjusmentMode: row.adjusmentMode || 'plus',
        ValidityPeriodGuaranteeEnd: row.project?.ValidityPeriodGuaranteeEnd || row.ValidityPeriodGuaranteeEnd || '',
        ContractValue: row.project?.ContractValue || row.ContractValue || '',
    });

    // Fallback fetch projects via API bila inertia props kosong (hard refresh tanpa header)
    const [fetchedProjects, setFetchedProjects] = useState(null);
    useEffect(() => {
        const projList = projects?.data || [];
        if (projList.length === 0 && fetchedProjects === null) {
            const token = localStorage.getItem('token');
            const t = localStorage.getItem('type') ? atob(localStorage.getItem('type')) : null;
            if (t === 'vendor' && token) {
                axios.get('/api/vendor/projects', { headers: { Authorization: `Bearer ${token}` } })
                    .then((res) => {
                        const result = res.data?.result;
                        const data = Array.isArray(result) ? result : result?.data ?? result ?? [];
                        setFetchedProjects(Array.isArray(data) ? data : []);
                    })
                    .catch(() => setFetchedProjects([]));
            }
        }
    }, [projects, fetchedProjects]);
    useEffect(() => {
        if ((projects?.data || []).length > 0) setFetchedProjects(null);
    }, [projects]);

    const effectiveProjects = fetchedProjects !== null ? fetchedProjects : (projects?.data || []);

    // Filtered Projects and POs
    const filteredProjects = useMemo(() => {
        const type = localStorage.getItem('type') ? atob(localStorage.getItem('type')) : null;
        const projList = effectiveProjects || [];
        const uname = localStorage.getItem('uname') ? atob(localStorage.getItem('uname')) : null;
        return type === 'vendor'
            ? projList.filter((project) =>
                String(project.VendorId) === String(user) ||
                (uname && String(project.VendorId) === String(uname)) ||
                String(project.VendorName).trim().toLowerCase() === String(user).trim().toLowerCase()
              )
            : projList;
    }, [effectiveProjects, user]);

    const projectPOs = useMemo(() => {
        return filteredProjects.map((p) => p.project_pos).flat();
    }, [filteredProjects]);

    const groupedByProjectId = projectPOs.reduce((acc, item) => {
        if (!acc[item.project_id]) acc[item.project_id] = [];
        acc[item.project_id].push(item.PONum);
        return acc;
    }, {});

    const convertedDataProjectPOs = [];
    Object.keys(groupedByProjectId).forEach((projectId) => {
        const ponums = groupedByProjectId[projectId];
        if (ponums.length > 1) {
            // Option to select all (concatenated)
            convertedDataProjectPOs.push({
                project_id: projectId,
                pos: { value: ponums.join(', '), label: ponums.join(', ') },
            });
            // Option to select individual POs
            ponums.forEach((ponum) => {
                convertedDataProjectPOs.push({
                    project_id: `${projectId}_${ponum}`,
                    pos: { value: ponum, label: ponum },
                });
            });
        } else if (ponums.length === 1) {
            convertedDataProjectPOs.push({
                project_id: projectId,
                pos: { value: ponums[0], label: ponums[0] },
            });
        }
    });

    const convertedDataBAType = ba_types.map((item) => ({
        value: item.Value,
        label: item.Text,
    }));

    // Direct project check - no debounce needed since it's called manually
    const checkProject = async () => {
        if (!data.idProject) return;

        const res = await showDataProject(data.idProject);

        if (res.data.result?.berita_acara) {
            const total = res.data.result.berita_acara.reduce(
                (sum, ba) => sum + (parseFloat(ba.WorkProgressPercent) || 0),
                0,
            );
            setTotalBAPPPercentage(parseFloat(total.toFixed(2)));
        }

        const SumTotalValueBOQ = data.worksheet_bas?.reduce((acc, item) => acc + (parseFloat(item.Invoice) || 0), 0);
        setTotalBOQ(SumTotalValueBOQ);

        // Set worksheetBa jika worksheet_bas kosong
        if (res.data.result) {
            if (!data.worksheet_bas || data.worksheet_bas.length === 0) {
                setWorksheetBa(res.data.result.worksheet_ba || []);
            } else {
                setWorksheetBa([]);
            }

            // Load dataBast from bast_first (BAST I data with summary)
            if (res.data.result.bast_first && data.BAType === 'BAST') {
                setDataBast({
                    id: res.data.result.bast_first.id,
                    BAType: res.data.result.bast_first.BAType,
                    DocNum: res.data.result.bast_first.DocNum,
                    summary: res.data.result.bast_first.summary || null,
                });
            } else {
                setDataBast(null);
            }
        }
    };

    // useEffect for checkProject - DISABLED (now called manually on button press)
    // useEffect(() => {
    //     if (data.idProject) debouncedCheckProject();
    //     return () => clearTimeout(checkProjectTimeoutRef.current);
    // }, [data.idProject]);

    // Update sum percentage when progress changes
    useEffect(() => {
        if (data.WorkProgressPercent !== undefined && totalBAPPPercentage !== undefined) {
            const sum = parseFloat(data.WorkProgressPercent || 0) + parseFloat(totalBAPPPercentage || 0);
            const roundedSum = parseFloat(sum.toFixed(2));
            setSumPercentage(prev => prev !== roundedSum ? roundedSum : prev);
        } else {
            setSumPercentage(0);
        }
    }, [data.WorkProgressPercent, totalBAPPPercentage]);

    // Clear worksheetBa when BAType changes to BAPP
    useEffect(() => {
        if (data?.BAType === 'BAPP' && worksheetBa.length > 0) {
            setWorksheetBa([]);
        }
    }, [data?.BAType]);

    // Auto-load dataBast saat modal dibuka untuk BAST (baik yang sudah ada draft maupun baru)
    // DISABLED - dataBast sekarang di-load oleh checkProject() saat button edit diklik
    // useEffect(() => {
    //     const loadBastData = async () => {
    //         if (isOpen && data.idProject && data.BAType === 'BAST') {
    //             console.log('🔄 Auto-loading dataBast for BAST...', {
    //                 isOpen,
    //                 idProject: data.idProject,
    //                 BAType: data.BAType,
    //                 hasWorksheetBas: !!(data.worksheet_bas && data.worksheet_bas.length > 0)
    //             });
    //
    //             try {
    //                 const res = await showDataProject(data.idProject);
    //
    //                 console.log('📦 showDataProject response:', {
    //                     hasBastFirst: !!res.data.result?.bast_first,
    //                     bastFirst: res.data.result?.bast_first
    //                 });
    //
    //                 if (res.data.result?.bast_first) {
    //                     console.log('✅ bast_first found:', res.data.result.bast_first);
    //                     setDataBast({
    //                         id: res.data.result.bast_first.id,
    //                         BAType: res.data.result.bast_first.BAType,
    //                         DocNum: res.data.result.bast_first.DocNum,
    //                         summary: res.data.result.bast_first.summary || null,
    //                     });
    //                 } else {
    //                     console.log('❌ No bast_first found - ini mungkin BAST I');
    //                     setDataBast(null);
    //                 }
    //             } catch (error) {
    //                 console.error('❌ Error loading dataBast:', error);
    //                 setDataBast(null);
    //             }
    //         }
    //     };
    //
    //     loadBastData();
    // }, [isOpen, data.idProject, data.BAType]);

    // Reload worksheetBa when modal opens - DISABLED (now called manually via button)
    // useEffect(() => {
    //     if (isOpen && data.idProject) {
    //         // Reload worksheetBa jika worksheet_bas kosong
    //         const reloadWorksheetBa = async () => {
    //             const res = await showDataProject(data.idProject);
    //             if (res.data.result) {
    //                 if (!data.worksheet_bas || data.worksheet_bas.length === 0) {
    //                     setWorksheetBa(res.data.result.worksheet_ba || []);
    //                 }
    //             }
    //         };
    //         reloadWorksheetBa();
    //     }
    // }, [isOpen, data.idProject]);

    const fetchProject = async (value) => {
        let projectId = value ? String(value) : null;
        let selectedPoNum = null;
        if (projectId && projectId.includes('_')) {
            const parts = projectId.split('_');
            projectId = parts[0];
            selectedPoNum = parts[1];
        }

        setIsLoading(true);
        setData((prev) => ({
            ...prev,
            selectedPoNum: null,
            worksheet_bas: [],
            ProjectValue: '',
            VendorName: '',
            ProjectName: '',
            Currency: '',
        }));
        setTermSheet([]);
        setSelectedRows([]);
        setWorksheetBa([]); // Reset worksheetBa
 
        const res = await showDataProject(projectId);
        if (res.data.meta.code === 200) {
            await handleDeleteWorksheet();
            const result = res.data.result;
            const total = (result.berita_acara || []).reduce(
                (sum, ba) => sum + (parseFloat(ba.WorkProgressPercent) || 0),
                0,
            );
 
            let projectPOs = result.project_pos || [];
            if (selectedPoNum) {
                projectPOs = projectPOs.filter(po => String(po.PONum) === String(selectedPoNum));
            }

            setTimeout(() => {
                setData((prev) => ({
                    ...prev,
                    idProject: result.id,
                    selectedPoNum: selectedPoNum,
                    worksheet_bas: [],
                    WithGuarantee: result.WithGuarantee,
                    ProjectName: result.ProjectName,
                    VendorName: result.vendor?.VendorName || result.VendorName || '',
                    ProjectValue: result.ProjectValue,
                    Currency: result.Currency,
                    project_pos: projectPOs,
                    berita_acara: result.berita_acara,
                    ContractSign: result.ContractSign || 0,
                    WithPotongProposional: result.WithPotongProposional || 0,
                    PotongProposional: result.PotongProposional || '',
                    WithPotongDiakhir: result.WithPotongDiakhir || 0,
                    PotongDiakhir: result.PotongDiakhir || '',
                    RealisasiSama: result.RealisasiSama || 0,
                    RealisasiTidakSama: result.RealisasiTidakSama || 0,
                    CustomMaxProgress: result.CustomMaxProgress || '',
                    DpValue: result.DpValue || '',
                }));
                setTotalBAPPPercentage(parseFloat(total.toFixed(2)));
                setPercentRetency(parseFloat(result.PercentRetency).toFixed(2));

                // Set worksheetBa jika worksheet_bas kosong
                if (!result.worksheet_bas || result.worksheet_bas.length === 0) {
                    setWorksheetBa(result.worksheet_ba || []);
                } else {
                    setWorksheetBa([]);
                }

                setIsLoading(false);
            }, 300);
        }
    };

    // Fetch term sheet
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

    // API Calls
    const showDataProject = (ProjectId) =>
        callAPI({
            url: `/api/vendor/transaction-vendor/${ProjectId}/show-project`,
            method: 'GET',
            token: true,
        });

    const getTermSheet = (value) =>
        callAPI({
            url: `/api/vendor/transaction-vendor/${value}/term-sheet`,
            method: 'GET',
            token: true,
        });

    const handleDeleteWorksheet = () =>
        callAPI({
            url: `/api/vendor/transaction-vendor/${data.idBeritaAcara}/delete-worksheetba`,
            method: 'DELETE',
            token: true,
        });

    const deleteFile = (id) =>
        callAPI({
            url: `/api/vendor/transaction-vendor/delete-file/${id}`,
            method: 'DELETE',
            token: true,
        });

    // File upload handlers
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
                break;
        }
    };

    const handleDelete = async (nameType, id) => {
        try {
            const res = await deleteFile(id);
            if (res.data.meta.code === 200) {
                setAttachments((prev) => prev.filter((item) => item.id !== id));
                setDeletedTypes((prev) => new Set(prev).add(nameType));
                showSuccessToast('File deleted successfully');
            }
        } catch (error) {
            showErrorToast('Failed to delete file');
        }
    };

    const isDeleted = (nameType) => deletedTypes.has(nameType);

    // Bug fix: single setData call for deviasi
    const handleCheckboxChangeWithDeviasi = (checked) => {
        setIsWithDeviasi(checked);
        if (!checked) {
            setData((prev) => ({ ...prev, WithDeviasi: 0, KetDeviasi: '' }));
        } else {
            setData((prev) => ({ ...prev, WithDeviasi: 1 }));
        }
    };

    // Handle input change with character limit
    const handleChange = (e) => {
        const { name, value } = e.target;
        if (value.length <= 400) {
            setData((prev) => ({ ...prev, [name]: value }));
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

    // Handler to update project_pos TotalValue
    const handleProjectPosChange = (index, field, value) => {
        setData((prev) => {
            const updated = [...(prev.project_pos || [])];
            updated[index] = {
                ...updated[index],
                [field]: value
            };
            return { ...prev, project_pos: updated };
        });
    };

    // Exclude BA yang sedang diedit agar nilai progresnya tidak terhitung ganda.
    const { projectPosWithRemaining, hasExceededTransactionValue } = useMemo(() => {
        if (!data.project_pos || !data.worksheet_bas) {
            return { projectPosWithRemaining: data.project_pos || [], hasExceededTransactionValue: false };
        }
        let exceeded = false;
        const rows = data.project_pos.map((projectPo) => {
            const { PONum, TotalValue, project_id } = projectPo;
            const matchingRows = data.worksheet_bas?.filter((row) => row.PONum === PONum) || [];
            const totalInvoice = matchingRows.reduce((sum, row) => sum + (parseFloat(row.Invoice) || 0), 0);
            const bappRows = data.berita_acara?.filter(
                (ba) =>
                    ba.project_id === project_id &&
                    ba.BAType === 'BAPP' &&
                    String(ba.id) !== String(data.idBeritaAcara),
            ) || [];
            const totalProgressValue = bappRows.reduce((sum, ba) => sum + (parseFloat(ba.ProgressValue) || 0), 0);
            const remainingValue = parseFloat(TotalValue || 0) - totalInvoice;
            const totalProgressExceeds = totalProgressValue + totalInvoice;
            const transactionValue = parseFloat(data.ProjectValue || 0);
            if (totalProgressExceeds > transactionValue) {
                exceeded = true;
            }
            return {
                ...projectPo,
                TotalInvoice: totalInvoice.toFixed(2),
                RemainingValue: remainingValue.toFixed(2),
            };
        });
        return { projectPosWithRemaining: rows, hasExceededTransactionValue: exceeded };
    }, [data.project_pos, data.worksheet_bas, data.berita_acara, data.ProjectValue, data.idBeritaAcara]);

    useEffect(() => {
        setActiveSubmit(hasExceededTransactionValue);
    }, [hasExceededTransactionValue]);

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

    const sendReviewer = async (id) => {
            try {
                await axios.post('/api/send-reviewer', { id }, { headers: { Accept: 'application/json' } });
            } catch (err) {
                console.error('Approval send failed:', err);
            }
        };

    // Submit handler
    const handleSubmit = async (type) => {
        setIsSubmitLoading(true);
        const token = localStorage.getItem('token');

        try {
            let res;
            if (type === 'Draft') {
                setIsDraftLoading(true);
                res = await draftApp(type);
            } else if (type === 'Submit') {
                // Mandatory signed: cek file baru + attachment yang sudah tersimpan.
                const hasSavedSigned = (attachments || []).some((a) => a.NameType === 'signed_bapp_bast');
                if (!signedBappBast && !hasSavedSigned && row.DocStatus !== 'Completed') {
                    showErrorToast('Belum ada upload tanda tangan basah. Wajib upload scancopy draft BAPP/BAST yang sudah ditandatangani basah PIC vendor.');
                    setIsSubmitLoading(false);
                    return;
                }
                if (row.DocStatus !== 'Completed' && data.attachments.length === 0) {
                    const requiredFiles = {
                        Project: [
                            { key: 'appSCurvedFile', value: appSCurvedFile },
                            { key: 'dokumentasiProgress', value: dokumentasiProgress },
                            { key: 'rincianProgress', value: rincianProgress },
                        ],
                        'Non Project': [{ key: 'dokumenScan', value: dokumenScan }],
                    };

                    const missingFields = requiredFiles[data.ProjectType] || [];
                    const hasMissing = missingFields.some((field) => !field.value);

                    if (hasMissing) {
                        showInfoToast('Please upload required files.');
                        setIsSubmitLoading(false);
                        return;
                    }
                }
                // Upload file DULU baru update: gate mandatory backend
                // (signed_bapp_bast harus sudah ada di DB) tidak bisa dipenuhi
                // bila file baru diupload sesudah update sukses — deadlock 422.
                // row.id adalah berita_acara id (sama dgn yg dipakai updateData).
                const filesReady = await uploadMainFiles(row.id, token, type);
                if (!filesReady) {
                    setIsSubmitLoading(false);
                    return;
                }
                res = await updateData(type);
            }

            if (res.error) {
                setErrors(res.data);
                showErrorToast('Submission failed. Please check inputs.');
                setIsSubmitLoading(false);
                setIsDraftLoading(false);
                return;
            }

            if (res.data?.meta?.code === 200) {
                // Bulletproof resolution for berita_acara.id supporting all casing styles (snake_case, camelCase, lowercase)
                let baId = null;
                if (res.data?.result) {
                    const keys = Object.keys(res.data.result);
                    const baKey = keys.find(k => k.toLowerCase().replace('_', '') === 'beritaacara');
                    if (baKey) {
                        baId = res.data.result[baKey]?.id;
                    }
                }
                if (!baId) {
                    showErrorToast('Gagal mendapatkan ID dokumen dari server.');
                    setIsSubmitLoading(false);
                    setIsDraftLoading(false);
                    return;
                }

                // Upload additional files
                if (otherDokumen && otherDokumen.length > 0) {
                    await handleOtherDokumenUpload(baId, token);
                }
                if (dokumenGuarantee) {
                    await uploadGuaranteeFile(baId, token);
                }
                // Main files untuk Submit sudah diupload SEBELUM update
                // (lihat atas) — jangan upload ulang agar tidak duplikat.
                if (type !== 'Submit') {
                    await uploadMainFiles(baId, token, type);
                }

                showSuccessToast('Submission successful.');
                setIsSubmitLoading(false);
                setIsDraftLoading(false);

                if (type === 'Submit') {
                    if (row.DocStatus !== 'Completed') {
                        await sendReviewer(baId);
                    }
                    if (data.attachments.length > 0) {
                        await sendFileMerge(baId, type);
                    }
                }

                if (handleReload) {
                    handleReload();
                }
            }
        } catch (error) {
            showErrorToast('An error occurred. Please try again.');
            setIsSubmitLoading(false);
        }
    };

    const handleOtherDokumenUpload = async (id, token) => {
        if (!otherDokumen.length) return;
        const formData = new FormData();
        otherDokumen.forEach((file) => formData.append('fileSupport[]', file));
        formData.append('NameType', 'otherDokumen');
        formData.append('id', id);

        try {
            await axios.post('/api/vendor/transaction-vendor/upload-file-support', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                    Authorization: `Bearer ${token}`,
                },
            });
        } catch (error) {
            showErrorToast('Failed to upload supporting documents.');
        }
    };

    const uploadGuaranteeFile = async (id, token) => {
        const formData = new FormData();
        formData.append('fileSupport', dokumenGuarantee);
        formData.append('NameType', 'dokumenGuarantee');
        formData.append('id', id);

        try {
            await axios.post('/api/vendor/transaction-vendor/upload-file-guarantee', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                    Authorization: `Bearer ${token}`,
                },
            });
        } catch (error) {
            showErrorToast('Failed to upload guarantee file');
        }
    };

    const uploadMainFiles = async (id, token, type) => {
        const files = [
            { file: appSCurvedFile, name: 'appSCurvedFile' },
            { file: dokumenScan, name: 'dokumenScan' },
            { file: dokumentasiProgress, name: 'dokumentasiProgress' },
            { file: rincianProgress, name: 'rincianProgress' },
            { file: signedBappBast, name: 'signedBappBast' },
        ].filter(({ file }) => file);

        if (files.length === 0) return true;

        // Validasi total ukuran file maksimal 10MB
        const maxTotalSize = 10 * 1024 * 1024; // 10MB in bytes
        const totalSize = files.reduce((sum, { file }) => sum + file.size, 0);

        if (totalSize > maxTotalSize) {
            const totalSizeMB = (totalSize / (1024 * 1024)).toFixed(2);
            showErrorToast(`Total file size exceeds 10MB. Current total: ${totalSizeMB}MB`);
            setIsSubmitLoading(false);
            setIsDraftLoading(false);
            return false;
        }

        const formData = new FormData();
        files.forEach(({ file, name }) => {
            formData.append('files[]', file);
            formData.append('NameType[]', name);
        });
        formData.append('type', type);
        formData.append('id', id);

        try {
            const res = await axios.post('/api/vendor/transaction-vendor/upload-file', formData, {
                headers: {
                    'Content-Type': 'multipart/form-data',
                    Authorization: `Bearer ${token}`,
                },
            });
            const uploaded = res.data.result;
            setAttachments((prev) => [
                ...prev,
                ...uploaded.map((file) => ({
                    id: file.id,
                    NameType: file.NameType,
                    AttchName: file.AttchName,
                    UrlPath: file.UrlPath,
                })),
            ]);
            return true;
        } catch (error) {
            const backendMsg = error?.response?.data?.meta?.message || error?.response?.data?.message;
            showErrorToast(backendMsg || 'Gagal upload file. Pastikan scancopy TTD basah sudah diupload.');
            return false;
        }
    };

    const sendFileMerge = async (id, type) => {
        try {
            const token = localStorage.getItem('token');
            await axios.get(`/api/vendor/transaction-vendor/send-file-merge?id=${id}&type=${type}`, {
                headers: { Authorization: `Bearer ${token}` },
            });
        } catch (err) {
            showErrorToast('Failed to merge files.');
        }
    };

    const sendApproval = async (beritaAcaraId) => {
        try {
            await axios.post('/api/send-approval', { id: beritaAcaraId });
        } catch (err) {
            showErrorToast('Failed to send approval');
        }
    };

    const draftApp = (type) =>
        callAPI({
            url: `/api/vendor/transaction-vendor/${row.id}?type=${type}`,
            method: 'POST',
            token: true,
            data: data,
        });

    const updateData = (type) =>
        callAPI({
            url: `/api/vendor/transaction-vendor/${row.id}?type=${type}`,
            method: 'POST',
            token: true,
            data: data,
        });

    const handleCloseDialog = () => {
        setErrors({});
        setWorksheetBa([]); // Reset worksheetBa state
        setData({
            idBeritaAcara: row.id,
            idProject: row.project_id || '',
            Currency: row.Currency || '',
            BAType: row.BAType || '',
            ProjectType: row.ProjectType || '',
            ProjectName: row.ProjectName || '',
            VendorName: row.VendorName || '',
            ProjectValue: row.ProjectValue || '',
            ProgressValue: row.ProgressValue || '',
            WorkProgressPercent: row.WorkProgressPercent || '',
            PICName: row.PICName || '',
            PICPosition: row.PICPosition || '',
            PICAddress: row.PICAddress || '',
            WithGuarantee: row.WithGuarantee || '',
            worksheet_bas: row.worksheet_ba || [],
            attachments: row.attachments || [],
            project_pos: row.project_pos || [],
            berita_acara: row.berita_acara || [],
            WithDeviasi: row.WithDeviasi || 0,
            KetDeviasi: row.KetDeviasi || '',
            WithRetency: row.WithRetency || '',
            PercentRetency: row.PercentRetency || '',
            is_progress_pekerjaan: row.is_progress_pekerjaan !== null && row.is_progress_pekerjaan !== undefined ? row.is_progress_pekerjaan : 1,
            ContractSign: row.ContractSign || 0,
            WithPotongProposional: row.WithPotongProposional || 0,
            PotongProposional: row.PotongProposional || '',
            WithPotongDiakhir: row.WithPotongDiakhir || 0,
            PotongDiakhir: row.PotongDiakhir || '',
            RealisasiSama: row.RealisasiSama || 0,
            RealisasiTidakSama: row.RealisasiTidakSama || 0,
            CustomMaxProgress: row.CustomMaxProgress || '',
            DpValue: row.DpValue || '',
            DpValidityPeriodStart: row.DpValidityPeriodStart || '',
            DpValidityPeriodEnd: row.DpValidityPeriodEnd || '',
            PotonganUangMuka: row.PotonganUangMuka || '',
            PotonganRetensi: row.PotonganRetensi || '',
            NilaiTagihan: row.NilaiTagihan || '',
            summary: row.summary || null,
        });
        onOpenChange(false);
    };

    return (
        <>
            {' '}
            <Button
                isIconOnly
                size="sm"
                variant="flat"
                color="primary"
                onPress={() => {
                    checkProject();
                    onOpen();
                }}
                aria-label="Edit transaction"
            >
                <IconPencil className="size-4" />
            </Button>
            <LoadingModal
                loading={isDraftLoading || isSubmitLoading}
                setLoading={(val) => { setIsDraftLoading(val); setIsSubmitLoading(val); }}
            />
            <CustomModal
                placement="center"
                isOpen={isOpen}
                onOpenChange={onOpenChange}
                size="full"
                scrollBehavior="inside"
                backdrop="blur"
                isDismissable={false}
                isKeyboardDismissDisabled={false}
                hideCloseButton
                onClose={onOpenChange}
                title={
                    <div className="flex justify-between items-center gap-3 w-full">
                        <span>{t('editTransaction')}</span>
                        <div className="flex items-center gap-1 bg-white/10 rounded-lg p-1">
                            <button
                                onClick={() => setLang('id')}
                                className={`px-2 py-1 rounded text-xs font-medium transition-colors ${lang === 'id' ? 'bg-white text-[#517789] text-opacity-100' : 'text-white hover:bg-white/20'}`}
                            >
                                ID
                            </button>
                            <button
                                onClick={() => setLang('en')}
                                className={`px-2 py-1 rounded text-xs font-medium transition-colors ${lang === 'en' ? 'bg-white text-[#517789] text-opacity-100' : 'text-white hover:bg-white/20'}`}
                            >
                                EN
                            </button>
                        </div>
                    </div>
                }
                aria-labelledby="edit-modal-title"
                footerContent={
                    <>
                        {/* Warning: Jaminan Pelaksanaan expired */}
                        {isPerformanceGuaranteeExpired && (
                            <div className="w-full rounded-lg bg-red-50 border border-red-300 px-4 py-3 text-sm text-red-700 flex items-start gap-2 mb-2">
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
                            <div className="w-full rounded-lg bg-orange-50 border border-orange-300 px-4 py-3 text-sm text-orange-700 flex items-start gap-2 mb-2">
                                <span className="font-bold shrink-0">⚠</span>
                                <span>
                                    Masa berlaku jaminan uang muka telah berakhir dan masih terdapat sisa potongan. Pengajuan tidak dapat dilakukan.
                                </span>
                            </div>
                        )}
                        <Button
                            variant="light"
                            onPress={handleCloseDialog}
                            isDisabled={isDraftLoading || isSubmitLoading}
                        >
                            Cancel
                        </Button>
                        <Button
                            onClick={() => handleSubmit('Draft')}
                            color="default"
                            isLoading={isDraftLoading}
                            isDisabled={row.DocStatus === 'Submit' || row.DocStatus === 'Completed' ? true : false}
                        >
                            Save As Draft
                        </Button>
                        {data.BAType === 'BAST' && (
                            <Button
                                color="primary"
                                isLoading={isSubmitLoading}
                                isDisabled={!isWithDeviasi && (sumPercentage < 100 || sumPercentage > 100)}
                                onClick={() => handleSubmit('Submit')}
                            >
                                {row.DocStatus === 'Completed' ? 'Update' : 'Update For Approval BAST'}
                            </Button>
                        )}
                        {data.BAType === 'BAPP' && (
                            <Button
                                color="primary"
                                isLoading={isSubmitLoading}
                                isDisabled={isDpGuaranteeExpired || isPerformanceGuaranteeExpired || isActiveSubmit}
                                onClick={() => handleSubmit('Submit')}
                            >
                                {row.DocStatus === 'Completed' ? 'Update' : 'Update For Approval BAPP'}
                            </Button>
                        )}
                    </>
                }
            >
                <div className="mb-4">
                    <p className="text-sm text-gray-500">
                        Attention: All fields marked with <span className="text-red-500">*</span> are required.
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
                                    isDisabled={isLoading}
                                    // allowsEmptyCollection
                                    selectedKey={(() => {
                                        if (!data?.idProject) return undefined;
                                        if (!data.selectedPoNum) return String(data.idProject);
                                        const keyWithPo = `${data.idProject}_${data.selectedPoNum}`;
                                        return convertedDataProjectPOs.some((c) => String(c.project_id) === keyWithPo)
                                            ? keyWithPo
                                            : String(data.idProject);
                                    })()}
                                    aria-label="Select PO Number"
                                    isReadOnly
                                    size="md"
                                    className="flex-grow"
                                    // items={convertedDataProjectPOs}
                                >
                                    {convertedDataProjectPOs.map((item) => (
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
                                    isDisabled={isLoading}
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
                                selectedKey={`${data?.BAType}`}
                                // items={convertedDataBAType}
                                onSelectionChange={(key) => setData('BAType', key)}
                            >
                                {convertedDataBAType.map((item) => (
                                    <AutocompleteItem key={item.value}>{item.label}</AutocompleteItem>
                                ))}
                                {/* {(item) => <AutocompleteItem key={item.value}>{item.label}</AutocompleteItem>} */}
                            </Autocomplete>
                        </div>
                        <div className="space-y-2">
                            <Input
                                size="md"
                                isReadOnly
                                value={data?.ProjectName}
                                label="Transaction Name"
                                labelPlacement="outside"
                                placeholder="Enter Transaction Name"
                                // onChange={(e) => setData('ProjectName', e.target.value)}
                            />
                        </div>
                        <div className="space-y-2">
                            <Input
                                size="md"
                                isReadOnly
                                value={data?.VendorName}
                                label="Vendor Name"
                                labelPlacement="outside"
                                placeholder="Enter Vendor Name"
                                // onChange={(e) => setData('VendorName', e.target.value)}
                            />
                        </div>
                        <div className="space-y-2">
                            <Input
                                size="md"
                                isReadOnly
                                value={formatCurrency(data?.ProjectValue, data?.Currency)}
                                label="Transaction Value"
                                labelPlacement="outside"
                                placeholder="Enter Transaction Value"
                                onChange={(e) => {
                                    const numericValue = parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                    setData('ProjectValue', numericValue);
                                }}
                            />
                        </div>
                        <div className="space-y-2">
                            <Input
                                size="md"
                                isReadOnly
                                value={formatCurrency(data?.ProgressValue, data?.Currency)}
                                label="Progress Value"
                                labelPlacement="outside"
                                placeholder="Enter Progress Value"
                                onChange={(e) => {
                                    const numericValue = parseFloat(e.target.value.replace(/[^\d]/g, '')) || 0;
                                    setData('ProgressValue', numericValue);
                                }}
                            />
                        </div>
                        <div className="space-y-2">
                            <Input
                                size="md"
                                isReadOnly
                                value={data?.WorkProgressPercent}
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
                                    value={data.is_progress_pekerjaan !== null && data.is_progress_pekerjaan !== undefined ? String(data.is_progress_pekerjaan) : "1"}
                                    onValueChange={(key) => {
                                        setData('is_progress_pekerjaan', parseInt(key));
                                    }}
                                >
                                    <Radio value="1">Selesai Dikerjakan</Radio>
                                    <Radio value="0">Selesai Masa Pemeliharaan</Radio>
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
                                        <table className="border-collapse w-full">
                                            <thead>
                                                <tr>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        No
                                                    </th>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        PO Number
                                                    </th>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        Value
                                                    </th>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        Remaining Value
                                                    </th>
                                                    <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                        Action
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {data?.project_pos?.map((row, index) => (
                                                    <tr key={index}>
                                                        <td className="border border-gray-300 text-md  p-2">
                                                            {index + 1}
                                                        </td>
                                                        <td className="border border-gray-300 text-md  p-2">
                                                            {row.PONum}
                                                        </td>
                                                        <td className="border border-gray-300 text-md p-2">
                                                            {editingPoIndex === index ? (
                                                                <Input
                                                                    type="number"
                                                                    value={row.TotalValue || ''}
                                                                    onChange={(e) =>
                                                                        handleProjectPosChange(
                                                                            index,
                                                                            'TotalValue',
                                                                            e.target.value,
                                                                        )
                                                                    }
                                                                    size="sm"
                                                                    className="w-full"
                                                                />
                                                            ) : (
                                                                formatCurrency(row.TotalValue, data.Currency)
                                                            )}
                                                        </td>
                                                        <td className="border border-gray-300 text-md p-2 bg-gray-100">
                                                            {formatCurrency(row.RemainingValue, data.Currency)}
                                                        </td>
                                                        <td className="border border-gray-300 text-md p-2 text-center">
                                                            {editingPoIndex === index ? (
                                                                <Button
                                                                    size="sm"
                                                                    color="success"
                                                                    isIconOnly
                                                                    variant="flat"
                                                                    onPress={() => setEditingPoIndex(null)}
                                                                >
                                                                    <IconCheck className="size-4" />
                                                                </Button>
                                                            ) : (
                                                                <Button
                                                                    size="sm"
                                                                    color="primary"
                                                                    isIconOnly
                                                                    variant="flat"
                                                                    onPress={() => setEditingPoIndex(index)}
                                                                >
                                                                    <IconPencil className="size-4" />
                                                                </Button>
                                                            )}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div className="space-y-2">
                        <h3 className="text-lg font-semibold">PIC Information</h3>
                        <div className="grid lg:grid-cols-2 gap-4">
                            <Input
                                size="md"
                                isRequired
                                labelPlacement="outside"
                                label="PIC Name"
                                placeholder="Enter PIC name"
                                value={data.PICName}
                                onChange={(e) => setData('PICName', e.target.value)}
                                required
                            />
                            <Input
                                size="md"
                                isRequired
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
                                size="md"
                                labelPlacement="outside"
                                label="PIC Address"
                                isRequired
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
                        setData={setData}
                        isActiveSubmit={isActiveSubmit}
                        data={data}
                        worksheetBa={
                            data.worksheet_bas && data.worksheet_bas.length > 0 ? data.worksheet_bas : worksheetBa
                        }
                        dataBast={dataBast}
                        currentSummary={row.summary}
                        handleCloseDialog={handleCloseDialog}
                        setActiveSubmit={setActiveSubmit}
                    />
                </div>
                {data.BAType == 'BAST' && (
                    <div className="flex items-center space-x-2">
                        <div className="grid lg:grid-cols-2 gap-4 w-full">
                            <div className="grid flex-1 gap-2">
                                <h1 className="font-bold">Check Progress Percentage BAST</h1>
                                <div className="flex items-center gap-4">
                                    <table className="border-collapse">
                                        <tr>
                                            <th className="text-md  p-2"></th>
                                            <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                %
                                            </th>
                                            <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                Value
                                            </th>
                                        </tr>
                                        <tr>
                                            <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                Total All BAPP
                                            </th>
                                            <td className="border border-gray-300 text-md p-2">
                                                {totalBAPPPercentage}
                                            </td>
                                            <td className="border border-gray-300 text-md p-2">
                                                {formatCurrency(data?.ProgressValue, data.Currency)}
                                            </td>
                                        </tr>
                                        <tr>
                                            <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                Progress Work
                                            </th>
                                            <td className="border border-gray-300 text-md p-2">
                                                {data.WorkProgressPercent}
                                            </td>
                                            <td className="border border-gray-300 text-md p-2">
                                                {formatCurrency(
                                                    (data?.ProgressValue),
                                                    data.Currency,
                                                )}
                                            </td>
                                        </tr>
                                        <tr>
                                            <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                Retency
                                            </th>
                                            <td className="border border-gray-300 text-md p-2">{percentRetency}</td>
                                            <td className="border border-gray-300 text-md p-2">
                                                {formatCurrency(
                                                    (percentRetency * data.ProjectValue) / 100,
                                                    data.Currency,
                                                )}
                                            </td>
                                        </tr>
                                        <tr>
                                            <th className="border border-gray-300 text-md bg-[#043952] text-white p-2">
                                                Total Progress
                                            </th>
                                            <td className="border border-gray-300 text-md p-2">
                                                <span
                                                    className={cn(
                                                        'text-md', // Default class
                                                        (sumPercentage < 100 || sumPercentage > 100) && 'text-red-500', // Apply red if sumPercentage is not exactly 100
                                                        sumPercentage === 100 && 'text-green-500', // Apply green if sumPercentage equals 100
                                                    )}
                                                >
                                                    {data.WorkProgressPercent}
                                                </span>
                                            </td>
                                            <td className="border border-gray-300 text-md p-2">
                                                {/* {formatCurrency(
                                                    (totalBAPPPercentage * totalBOQ) / 100 +
                                                        (data.WorkProgressPercent * totalBOQ) / 100,
                                                    data.Currency,
                                                )} */}
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                )}
                {(sumPercentage < 100 || sumPercentage > 100) && data.BAType === 'BAST' && (
                    <div className="flex items-center space-x-2">
                        <div className="grid lg:grid-cols-2 gap-2 w-full">
                            <div className="grid flex-1 gap-2">
                                <div className="flex items-center space-x-2">
                                    <Checkbox
                                        isSelected={isWithDeviasi}
                                        onValueChange={handleCheckboxChangeWithDeviasi}
                                        size="md"
                                        color="primary"
                                    >
                                        {/* <span className="text-[12px] font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70"> */}
                                        With Deviasi
                                        {/* </span> */}
                                    </Checkbox>
                                </div>
                            </div>
                        </div>
                    </div>
                )}

                {isWithDeviasi && (
                    <div className="flex items-center space-x-2">
                        <div className="grid lg:grid-cols-1 gap-4 w-full">
                            <div className="grid flex-1 gap-2">
                                <Textarea
                                    name="KetDeviasi"
                                    label={t('deviationNotes')}
                                    labelPlacement="outside"
                                    maxLength={400}
                                    value={data.KetDeviasi}
                                    className="mt-1 block w-full h-[140px]"
                                    isFocused={true}
                                    size="md"
                                    onChange={handleChange}
                                />
                                <div className="flex justify-between text-[12px] text-gray-500 mt-1">
                                    <span>{data.KetDeviasi?.length ?? 0}/400</span>
                                    {data.KetDeviasi?.length === 400 && (
                                        <span className="text-red-500">Maximum limit reached</span>
                                    )}
                                </div>
                            </div>
                        </div>
                    </div>
                )}
                <Divider className="my-2" />

                <div className="flex flex-col gap-4">
                    <h1 className="font-bold">List Attachment</h1>

                    <div className="lg:w-1/2">
                        <table className="border-collapse">
                            <thead>
                                <tr className="bg-blue-900" role="row">
                                    <th className="border p-2 text-left text-md text-white">No</th>
                                    <th className="border p-2 text-left text-md text-white">Name Document</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                {attachments?.map((item, index) => (
                                    <tr key={item.id || index}>
                                        <td className="border p-2 text-md text-center">{index + 1}</td>
                                        <td className="border p-2 text-md">
                                            <SharePointFileViewer
                                                idAttch={item.id} // Pass the attachment ID
                                                fileName={item.AttchName} // Pass the file name
                                            />
                                        </td>
                                        <td className="border p-2 text-md">
                                            <Button
                                                isIconOnly
                                                variant="light"
                                                // className="bg-transparent"
                                                onClick={() => handleDelete(item.NameType, item.id)}
                                            >
                                                <X className="h-4 w-4 text-red-500" />
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {row.DocStatus !== 'Completed' ? (
                        <div className="space-y-4">
                            <h1 className="font-bold">Upload File Attachments</h1>

                            {/* Show total size for main files */}
                            {(appSCurvedFile || dokumenScan || dokumentasiProgress || rincianProgress) && (
                                <div className="flex items-center justify-between bg-gray-50 border border-gray-200 rounded-lg p-3">
                                    <span
                                        className={`text-sm font-medium ${parseFloat(getTotalMainFilesSize()) > 10 ? 'text-red-500' : 'text-gray-700'}`}
                                    >
                                        Total size of main files: {getTotalMainFilesSize()} MB / 10 MB
                                    </span>
                                    {parseFloat(getTotalMainFilesSize()) > 10 && (
                                        <span className="text-red-500 font-semibold text-sm">⚠ Exceeds limit!</span>
                                    )}
                                </div>
                            )}

                            <div className="grid lg:grid-cols-2 gap-4">
                                {/* Approved S Curved */}
                                {data.ProjectType === 'Project' && (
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
                                )}

                                {/* Scan dokumen persetujuan */}
                                {data.ProjectType === 'Non Project' && (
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

                                {/* Dokumentasi Progress */}
                                {data.ProjectType === 'Project' && (
                                    <FileUpload
                                        name="dokumentasiProgress"
                                        label={t('progressDocumentation')}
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
                                )}

                                {/* Rincian Progress */}
                                {data.ProjectType === 'Project' && (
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
                                )}

                                {/* Other Documents */}
                                {(data.ProjectType === 'Project' || data.ProjectType === 'Non Project') && (
                                    <FileUpload
                                        name="otherDokumen"
                                        label={t('otherDocuments')}
                                        accept="application/pdf,.docx,.xlsx,application/zip"
                                        multiple
                                        onFileChange={handleFileChange}
                                        currentFile={otherDokumen}
                                    />
                                )}

                                {/* Dokumen Guarantee */}
                                {(data.WithGuarantee === true || data.WithGuarantee === 1 || data.WithGuarantee === '1' || data.WithGuarantee === 'true') && (
                                    <FileUpload
                                        name="dokumenGuarantee"
                                        label="Guarantee Document"
                                        accept="application/pdf,.docx,.xlsx"
                                        onFileChange={handleFileChange}
                                        currentFile={dokumenGuarantee}
                                    />
                                )}

                                <div className="lg:col-span-2 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">
                                    Alur: Generate Draft PDF via tombol printer di tabel → Print → Tanda tangan basah PIC vendor → Upload scancopy di bawah ini → Submit for Approval.
                                </div>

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
                    ) : (
                        <div className="flex flex-col gap-4">
                            <div className="flex flex-row justify-start items-center gap-2">
                                <h1 className="font-bold">Approval</h1>
                                <Button
                                    variant="link"
                                    onClick={() => setApprovalHistory((prev) => !prev)}
                                    className="p-0 text-[11px] text-gray-500"
                                >
                                    (Approval History)
                                </Button>
                            </div>
                            {approvalHistory && (
                                <div className="lg:w-full overflow-x-auto">
                                    <table className="border-collapse w-full">
                                        <thead>
                                            <tr className="bg-blue-900">
                                                <th className="border border-gray-300 p-2 text-left text-sm text-white">No</th>
                                                <th className="border border-gray-300 p-2 text-left text-sm text-white">Name</th>
                                                <th className="border border-gray-300 p-2 text-left text-sm text-white">Approval Level</th>
                                                <th className="border border-gray-300 p-2 text-left text-sm text-white">Action Date</th>
                                                <th className="border border-gray-300 p-2 text-left text-sm text-white">Status</th>
                                                <th className="border border-gray-300 p-2 text-left text-sm text-white">Comment</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {row.ba_apps?.history_ba_app_wfs?.map((item, index) => (
                                                <tr key={item.id || index}>
                                                    <td className="border border-gray-300 p-2 text-[13px] text-center">{index + 1}</td>
                                                    <td className="border border-gray-300 p-2 text-[13px]">{item.ApproverName}</td>
                                                    <td className="border border-gray-300 p-2 text-[13px]">
                                                        {(() => {
                                                            switch (item.ApprovalLevel) {
                                                                case 'Checker':
                                                                    return 'Reviewer';
                                                                case 'Depthead':
                                                                    return 'Department Head';
                                                                case 'Divhead':
                                                                    return 'Division Head';
                                                                case 'Director':
                                                                    return 'Director';
                                                                default:
                                                                    return item.ApprovalLevel;
                                                            }
                                                        })()}
                                                    </td>
                                                    <td className="border border-gray-300 p-2 text-[13px]">{item.ActionDate}</td>
                                                    <td className="border border-gray-300 p-2 text-[13px]">
                                                        {(() => {
                                                            switch (item.Action) {
                                                                case 'APP':
                                                                    return 'Approved';
                                                                case 'REJ':
                                                                    return 'Rejected';
                                                                case 'ONP':
                                                                    return 'OnProgress';
                                                                default:
                                                                    return 'Waiting';
                                                            }
                                                        })()}{' '}
                                                    </td>
                                                    <td className="border border-gray-300 p-2 text-[13px]">{item.Comment}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                            <div className="lg:w-full overflow-x-auto">
                                <table className="border-collapse w-full">
                                    <thead>
                                        <tr className="bg-blue-900">
                                            <th className="border border-gray-300 p-2 text-left text-sm text-white">No</th>
                                            <th className="border border-gray-300 p-2 text-left text-sm text-white">Name</th>
                                            <th className="border border-gray-300 p-2 text-left text-sm text-white">Approval Level</th>
                                            <th className="border border-gray-300 p-2 text-left text-sm text-white">Action Date</th>
                                            <th className="border border-gray-300 p-2 text-left text-sm text-white">Status</th>
                                            <th className="border border-gray-300 p-2 text-left text-sm text-white">Comment</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {row.ba_apps?.ba_app_wfs?.map((item, index) => (
                                            <tr key={item.id || index}>
                                                <td className="border border-gray-300 p-2 text-[13px] text-center">{index + 1}</td>
                                                <td className="border border-gray-300 p-2 text-[13px]">{item.ApproverName}</td>
                                                <td className="border border-gray-300 p-2 text-[13px]">
                                                    {(() => {
                                                        switch (item.ApprovalLevel) {
                                                            case 'Checker':
                                                                return 'Reviewer';
                                                            case 'Depthead':
                                                                return 'Department Head';
                                                            case 'Divhead':
                                                                return 'Division Head';
                                                            case 'Director':
                                                                return 'Director';
                                                            default:
                                                                return item.ApprovalLevel;
                                                        }
                                                    })()}
                                                </td>
                                                <td className="border border-gray-300 p-2 text-[13px]">{item.ActionDate}</td>
                                                <td className="border border-gray-300 p-2 text-[13px]">
                                                    {(() => {
                                                        switch (item.Action) {
                                                            case 'APP':
                                                                return 'Approved';
                                                            case 'REJ':
                                                                return 'Rejected';
                                                            case 'ONP':
                                                                return 'OnProgress';
                                                            default:
                                                                return 'Waiting';
                                                        }
                                                    })()}
                                                </td>
                                                <td className="border border-gray-300 p-2 text-[13px]">{item.Comment}</td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    )}
                </div>
                <TermSheetModal
                    isModalOpen={isModalOpen}
                    closeModal={isModalOpen ? () => setIsModalOpen(false) : null}
                    termSheet={termSheet}
                    currency={data?.Currency}
                    project_pos={data?.project_pos}
                    setSelectedRows={setSelectedRows}
                    setData={setData}
                    worksheetBa={data.worksheet_bas}
                />
            </CustomModal>
        </>
    );
}
