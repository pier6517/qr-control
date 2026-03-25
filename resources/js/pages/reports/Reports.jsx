import { useState, useEffect } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';

export default function Reports() {
    const [reports, setReports] = useState([]);
    const [loading, setLoading] = useState(true);
    const [generating, setGenerating] = useState(false);
    const [date, setDate] = useState(new Date().toISOString().split('T')[0]);
    const [message, setMessage] = useState('');
    const [showForce, setShowForce] = useState(false);

    const fetchReports = async () => {
        setLoading(true);
        try {
            const res = await api.get('/reports');
            setReports(res.data.data || []);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchReports();
    }, []);

    const handleGenerate = async (force = false) => {
        setGenerating(true);
        setMessage('');
        try {
            const res = await api.post('/reports/generate', { date, force });
            if (res.data.can_force) {
                setMessage('Ya existe un reporte para esta fecha. Puedes regenerarlo.');
                setShowForce(true);
            } else {
                setMessage('Reporte en generacion. Ejecuta php artisan queue:work --once en la terminal.');
                setShowForce(false);
                setTimeout(() => fetchReports(), 3000);
            }
        } catch (err) {
            setMessage(err.response?.data?.message || 'Error al generar reporte');
        } finally {
            setGenerating(false);
        }
    };

    const handleDownload = async (reportId, type) => {
        try {
            const res = await api.get(`/reports/${reportId}/download/${type}`, {
                responseType: 'blob',
            });
            const ext = type === 'excel' ? 'xlsx' : 'pdf';
            const url = window.URL.createObjectURL(new Blob([res.data]));
            const link = document.createElement('a');
            link.href = url;
            link.setAttribute('download', `reporte_${reportId}.${ext}`);
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
        } catch (err) {
            setMessage('Error al descargar el archivo');
        }
    };

    const formatDate = (date) => {
        if (!date) return '-';
        return new Date(date).toLocaleDateString('es-CO', {
            year: 'numeric', month: 'long', day: 'numeric'
        });
    };

    return (
        <Layout>
            <div className="space-y-6">
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-bold text-gray-800">Reportes</h2>
                </div>

                <div className="bg-white rounded-xl shadow-sm p-6">
                    <h3 className="text-md font-semibold text-gray-800 mb-4">Generar nuevo reporte</h3>
                    <div className="flex gap-3 items-end">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Fecha</label>
                            <input
                                type="date"
                                value={date}
                                onChange={(e) => { setDate(e.target.value); setShowForce(false); setMessage(''); }}
                                className="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                            />
                        </div>
                        <button
                            onClick={() => handleGenerate(false)}
                            disabled={generating}
                            className="bg-blue-900 hover:bg-blue-800 disabled:bg-blue-300 text-white px-6 py-2 rounded-lg text-sm font-medium transition"
                        >
                            {generating ? 'Generando...' : 'Generar reporte'}
                        </button>
                    </div>
                    {message && (
                        <div className="mt-3 bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg text-sm flex items-center gap-3">
                            <span>{message}</span>
                            {showForce && (
                                <button
                                    onClick={() => handleGenerate(true)}
                                    disabled={generating}
                                    className="bg-blue-900 hover:bg-blue-800 text-white px-3 py-1 rounded text-xs font-medium"
                                >
                                    Regenerar
                                </button>
                            )}
                        </div>
                    )}
                </div>

                <div className="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div className="px-6 py-4 border-b border-gray-100">
                        <h3 className="font-semibold text-gray-800">Reportes generados</h3>
                    </div>
                    {loading ? (
                        <div className="flex items-center justify-center h-48">
                            <div className="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-900"></div>
                        </div>
                    ) : reports.length === 0 ? (
                        <div className="text-center py-12 text-gray-400">
                            No hay reportes generados aun
                        </div>
                    ) : (
                        <table className="w-full text-sm">
                            <thead className="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th className="text-left px-6 py-3 text-gray-600 font-medium">Fecha</th>
                                    <th className="text-left px-6 py-3 text-gray-600 font-medium">Tipo</th>
                                    <th className="text-left px-6 py-3 text-gray-600 font-medium">Generado</th>
                                    <th className="text-left px-6 py-3 text-gray-600 font-medium">Enviado</th>
                                    <th className="text-left px-6 py-3 text-gray-600 font-medium">Descargar</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {reports.map((report) => (
                                    <tr key={report.id} className="hover:bg-gray-50 transition">
                                        <td className="px-6 py-4 font-medium text-gray-800">
                                            {formatDate(report.report_date)}
                                        </td>
                                        <td className="px-6 py-4">
                                            <span className="bg-blue-100 text-blue-700 px-2 py-1 rounded-full text-xs font-medium">
                                                {report.type || 'daily'}
                                            </span>
                                        </td>
                                        <td className="px-6 py-4 text-gray-500 text-xs">
                                            {formatDate(report.created_at)}
                                        </td>
                                        <td className="px-6 py-4">
                                            {report.sent_at ? (
                                                <span className="text-green-600 text-xs">Enviado</span>
                                            ) : (
                                                <span className="text-gray-400 text-xs">No enviado</span>
                                            )}
                                        </td>
                                        <td className="px-6 py-4">
                                            <div className="flex gap-2">
                                                {report.excel_path && (
                                                    <button
                                                        onClick={() => handleDownload(report.id, 'excel')}
                                                        className="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-xs font-medium transition"
                                                    >
                                                        Excel
                                                    </button>
                                                )}
                                                {report.pdf_path && (
                                                    <button
                                                        onClick={() => handleDownload(report.id, 'pdf')}
                                                        className="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-xs font-medium transition"
                                                    >
                                                        PDF
                                                    </button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>
            </div>
        </Layout>
    );
}