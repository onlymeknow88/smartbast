import { Card, CardBody } from "@heroui/react";
import { useEffect, useState } from "react";

import { Head } from "@inertiajs/react";

export default function SuccessActivasi(props) {
    const [user, setUser] = useState(null);
 useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        setUser(params.get('user'));
    }, []);
    return (
        <>
        <Head title="Success" />
            <div className="min-h-screen bg-gradient-to-br from-[#05374D] to-[#13848C] flex items-center justify-center p-4">
                <div className="absolute top-8 right-8 z-10">
                            <img
                                src="/images/Demo Geo Full Monochrome.png"
                                alt="Demo Logo"
                                className="h-20 opacity-90"
                            />
                        </div>
                          <div className="absolute bottom-0 left-0 z-0">
                            <img
                                src="/images/background-sidebar.png"
                                alt="Background"
                                className="h-80 opacity-30"
                            />
                        </div>
                <Card>
                    <CardBody className="p-10">

                    <h2 className="mb-6 text-center text-2xl font-bold text-gray-900">Activation Success</h2>
                    <p className="mb-6 text-center text-gray-700 text-lg">
                       Success activated email <p className="text-blue-500 underline">{user}</p>
                    </p>
                    </CardBody>
                </Card>

            </div>
        </>
    );
}
