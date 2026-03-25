import { useState, useEffect } from "react";
import api from "../services/api";

export default function QRModal({ employee, onClose }) {
    const [qr, setQr] = useState(null);
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState("");

    useEffect(() => {
        api.get("/employees/" + employee.id + "/qr")
            .then(res => setQr(res.data))
            .catch(() => setError("No se pudo cargar el QR"))
            .finally(() => setLoading(false));
    }, [employee.id]);

    if (loading) return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div className="bg-white rounded-2xl p-8">
                <div className="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-900 mx-auto"></div>
            </div>
        </div>
    );

    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-2xl shadow-2xl w-full max-w-sm">
                <div className="flex items-center justify-between p-5 border-b">
                    <h2 className="text-lg font-bold text-gray-800">Codigo QR</h2>
                    <button onClick={onClose} className="text-gray-400 text-2xl">x</button>
                </div>
                <div className="p-6 text-center">
                    {error && (
                        <div className="bg-red-50 text-red-700 px-4 py-3 rounded-lg text-sm">{error}</div>
                    )}
                    {qr && (
                        <div>
                            <img src={qr.qr_image_url} alt="QR" className="w-52 h-52 mx-auto rounded-xl border-4 border-gray-100" />
                            <h3 className="font-bold text-gray-800 mt-4">{employee.full_name}</h3>
                            <p className="text-sm text-gray-500">{employee.position} - {employee.area}</p>
                            <p className="text-xs text-gray-400 mt-1">{employee.internal_id}</p>
                            <div className="flex gap-3 mt-6">
                                <a href={qr.qr_image_url} target="_blank" rel="noreferrer" className="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm text-center">
                                    Descargar
                                </a>
                                <button onClick={() => window.print()} className="flex-1 px-4 py-2 bg-blue-900 text-white rounded-lg text-sm">
                                    Imprimir
                                </button>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}