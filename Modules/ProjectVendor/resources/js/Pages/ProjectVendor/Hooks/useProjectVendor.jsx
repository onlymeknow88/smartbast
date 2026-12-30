import { useEffect, useState } from 'react';
import axios from 'axios';

/**
 * Hook untuk mengelola state dan logika bisnis halaman ProjectVendor/Index
 * Menerima props dari Inertia (projects, ba_types, page_settings)
 * - Fallback: jika props.projects kosong (hard refresh tanpa header JWT), fetch via API /api/vendor/projects
 * - Fetch-only refresh: tableRefreshKey trigger fetch tanpa router.reload (tidak refresh page)
 */
export function useProjectVendor(props, externalRefreshKey) {
    const initialProjects = props.projects?.data ?? [];
    const ba_types = props.ba_types;
    const [fetchedProjects, setFetchedProjects] = useState(null);

    const fetchProjectsViaAPI = () => {
        const token = localStorage.getItem('token');
        const type = localStorage.getItem('type') ? atob(localStorage.getItem('type')) : null;
        if (type === 'vendor' && token) {
            return axios
                .get('/api/vendor/projects', {
                    headers: { Authorization: `Bearer ${token}` },
                })
                .then((res) => {
                    const result = res.data?.result;
                    const data = Array.isArray(result) ? result : result?.data ?? result ?? [];
                    setFetchedProjects(Array.isArray(data) ? data : []);
                })
                .catch(() => setFetchedProjects([]));
        }
        return Promise.resolve();
    };

    // Tentukan projects yang dipakai: fetched (API) jika ada, else inertia props
    const projects = fetchedProjects !== null ? fetchedProjects : initialProjects;

    // Fallback fetch jika inertia props kosong (hard refresh tanpa header)
    useEffect(() => {
        if (initialProjects.length === 0 && fetchedProjects === null) {
            fetchProjectsViaAPI();
        }
    }, [initialProjects.length, fetchedProjects]);

    // Jika inertia props berubah (misal navigasi), sync ulang
    useEffect(() => {
        if (initialProjects.length > 0) {
            setFetchedProjects(null);
        }
    }, [initialProjects.length]);

    // External refresh (dari Create/Edit/Delete) → fetch via API saja, tanpa router.reload
    useEffect(() => {
        if (externalRefreshKey !== undefined && externalRefreshKey > 0) {
            fetchProjectsViaAPI();
        }
    }, [externalRefreshKey]);

    // Ambil info user dari localStorage
    const user = atob(localStorage.getItem('user') || '');
    const type = localStorage.getItem('type') ? atob(localStorage.getItem('type')) : null;
    const uname = localStorage.getItem('uname') ? atob(localStorage.getItem('uname')) : null;

    // Filter project berdasarkan tipe user (vendor hanya lihat miliknya)
    const filteredProjects =
        type === 'vendor'
            ? projects.filter(
                  (project) =>
                      String(project.VendorId) === String(user) ||
                      (uname && String(project.VendorId) === String(uname)) ||
                      String(project.VendorName).trim().toLowerCase() === String(user).trim().toLowerCase(),
              )
            : projects;

    // Ambil project_type dari filtered projects
    const project_type = filteredProjects.map((project) => project.ProjectType);

    // Group PO per project
    const project_pos = filteredProjects.map((project) => project.project_pos).flat();
    const groupedByProjectId = project_pos.reduce((acc, item) => {
        if (!acc[item.project_id]) {
            acc[item.project_id] = [];
        }
        acc[item.project_id].push(item.PONum);
        return acc;
    }, {});

    const convertedDataProjectPOs = [];
    Object.keys(groupedByProjectId).forEach((project_id) => {
        const ponums = groupedByProjectId[project_id];
        if (ponums.length > 1) {
            // Option to select all (concatenated)
            convertedDataProjectPOs.push({
                project_id: project_id,
                pos: { value: ponums.join(', '), label: ponums.join(', ') },
            });
            // Option to select individual POs
            ponums.forEach((ponum) => {
                convertedDataProjectPOs.push({
                    project_id: `${project_id}_${ponum}`,
                    pos: { value: ponum, label: ponum },
                });
            });
        } else if (ponums.length === 1) {
            convertedDataProjectPOs.push({
                project_id: project_id,
                pos: { value: ponums[0], label: ponums[0] },
            });
        }
    });

    // Convert BA types untuk select option
    const convertedDataBAType = ba_types.map((item) => ({
        value: item.Value,
        label: item.Text,
    }));

    // Refresh key untuk force re-render DataTable
    const [refreshKey, setRefreshKey] = useState(0);
    const refreshFunction = () => setRefreshKey((prevKey) => prevKey + 1);

    return {
        convertedDataProjectPOs,
        convertedDataBAType,
        project_type,
        refreshKey,
        refreshFunction,
    };
}
