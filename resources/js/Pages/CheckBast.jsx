import { formatCurrency } from '@/lib/utils';

import { Head } from '@inertiajs/react';

function CheckBast(props) {
    const beritaAcara = props.beritaAcara;

    return (
        <>
            <Head title="CHECK BAST/BAPP" />
            <img
                src="/images/badge.png"
                alt="logo"
                className="flex items-center w-20 lg:left-[34%] lg:top-[3%] top-[3%] absolute"
            />
            <div className="flex justify-center p-6">
                <img src="/images/Demo Geo Logo - Full Color 1.png" alt="logo" className="w-40" />
            </div>
            <div className="flex justify-center p-4">
                <table>
                    <tr className="bg-[#043952]">
                        <td className="w-full text-left text-md font-bold h-[25px] pl-2 text-white" colSpan="2">
                            BAST/BAPP INFORMATION
                        </td>
                    </tr>
                    <tr>
                        <td colSpan="2"></td>
                    </tr>
                    <tr>
                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                            <strong>Project Name</strong>
                        </td>
                        <td className="w-[500px]">
                            <table>
                                <tr>
                                    <td className="border border-1 p-1 text-sm">{beritaAcara.project?.ProjectName}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                            <strong>Abbreviation</strong>
                        </td>
                        <td className="w-[500px]">
                            <table>
                                <tr>
                                    <td className="border border-1 p-1 text-sm">{beritaAcara.project?.Abbreviation}</td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                            <strong>Vendor Name</strong>
                        </td>
                        <td className="w-[500px]">
                            <table>
                                <tr>
                                    <td className="border border-1 p-1 text-sm">
                                        {beritaAcara.project?.vendor?.VendorName}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                            <strong>Project Value</strong>
                        </td>
                        <td className="w-[500px]">
                            <table>
                                <tr>
                                    <td className="border border-1 p-1 text-sm">
                                        {formatCurrency(beritaAcara.ProgressValue, beritaAcara.project?.Currency)}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                            <strong>Document Number</strong>
                        </td>
                        <td className="w-[500px]">
                            <table>
                                <tr>
                                    <td className="border border-1 p-1 text-sm">
                                        {beritaAcara.berita_acara_app?.DocNum}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td className="w-[150px] align-middle p-2 text-left text-md font-medium pl-2">
                            <strong>Approval Status</strong>
                        </td>
                        <td className="w-[500px]">
                            <table>
                                <tr>
                                    <td className="border border-1 p-1 text-sm">
                                        {beritaAcara.berita_acara_app?.ApprovalStatus}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td>&nbsp;</td>
                    </tr>
                    <tr className="bg-[#043952]">
                        <td className="w-full text-left text-md font-bold h-[25px] pl-2 text-white" colSpan="2">
                            APPROVAL
                        </td>
                    </tr>
                    <tr>
                        <td colSpan={2}>
                            <table className="w-full" cellpadding="0" cellspacing="0">
                                <tr className="bg-[#DFF4FF]">
                                    <th className="border p-1 text-left text-sm text-black">Approver Level</th>
                                    <th className="border p-1 text-left text-sm text-black">Approver Name</th>
                                    <th className="border p-1 text-left text-sm text-black">Date Approval</th>
                                    <th className="border p-1 text-left text-sm text-black">Status</th>
                                </tr>
                                {beritaAcara.berita_acara_app?.ba_app_wfs?.map((item, index) => (
                                    <tr key={index}>
                                        <td className="border p-2 text-[13px]">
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
                                                }
                                            })()}
                                        </td>
                                        <td className="border p-1 text-[13px]">{item.ApproverName}</td>
                                        <td className="border p-1 text-[13px]">{item.ActionDate}</td>
                                        <td className="border p-1 text-[13px]">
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
                                    </tr>
                                ))}
                            </table>
                        </td>
                    </tr>
                </table>
            </div>
        </>
    );
}

export default CheckBast;
