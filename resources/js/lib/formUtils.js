// utils/formUtils.js
export const calculateRemainingValues = (project_pos, worksheet_bas, berita_acara, ProjectValue) => {
    return project_pos?.map(projectPo => {
        const totalInvoice = worksheet_bas
            .filter(row => row.PONum === projectPo.PONum)
            .reduce((sum, row) => sum + (parseFloat(row.Invoice) || 0), 0);

        const bappRows = berita_acara?.filter(
            ba => ba.project_id === projectPo.project_id && ba.BAType === 'BAPP'
        );
        const totalProgressValue = bappRows.reduce(
            (sum, ba) => sum + (parseFloat(ba.ProgressValue) || 0),
            0
        );

        const remainingValue = parseFloat(projectPo.TotalValue || 0) - totalInvoice;
        const totalProgressExceeds = totalProgressValue + totalInvoice;

        return {
            ...projectPo,
            RemainingValue: remainingValue.toFixed(2),
            isOverProgress: totalProgressExceeds > parseFloat(ProjectValue || 0)
        };
    });
};

export const validateRequiredFiles = (ProjectType, files) => {
    const required = {
        Project: ['appSCurvedFile', 'dokumentasiProgress', 'rincianProgress'],
        'Non Project': ['dokumenScan']
    };
    return (required[ProjectType] || []).every(field => files[field]);
};
