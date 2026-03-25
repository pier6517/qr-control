import { useState, useEffect } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';

export default function Attendances() {
    const [attendances, setAttendances] = useState([]);
    const [loading, setLoading] = useState(true);
    const [date, setDate] = useState(new Date().toISOString().split('T')[0]);
    const [meta, setMeta] = useState(null);
    const [page, setPage] = useState(1);
    const [summary, setSummary] = useState(null);

    const fetchAttendances = async (p = 1) => {
        setLoading(true);
        try {
            const res = await api.get('/attendances', {
                params: { date, page: p, per_page: 15 }
            });
            setAttendances(res.data.data || []);
            setMeta(res.data.meta || null);
        } finally {
            setLoading(false);
        }
    };

    const fetchSummary = async () => {
        try {
            const res = await api.get('/dashboard/kpis');
            setSummary(res.data.today);
        } catch {}
    };

    useEffect(() => {
        fetchAttendances(page);
        fetchSummary();
    }, [date, page]);

    const typeBadge = (type) => {
        const styles = {
            in:      'bg-green-100 text-green-700',
            out:     'bg-blue-100 text-blue-700',
            absence: 'bg-red-100 text-red-700',
        };
        const labels = {
            in:      'Entrada',
            out:     'Salida',
            absence: 'Falta',
        };
        return (
            <span className={`px-2 py-1 rounded-full text-xs font-medium ${styles[type] || 'bg-gray-100 text-gray-600'}`}>
                {labels[type] || type}
            </span>
        );
    };

    const formatTime = (timestamp) => {
        if (!timestamp) return '-';
        return new Date(timestamp).toLocaleTimeString('es-CO', {
            hour: '2-digit', minute: '2-digit'
        });
    };

    return (
        <Layout>
            <div className="space-y-6">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-bold text-gray-800">Asistencias</h2>
                    <div className="flex items-center gap-3">
                        <label className="text-sm text-gray-600">Fecha:</label>
                        <input
                            type="date"
                            value={date}
                            onChange={(e) => { setDate(e.target.value); setPage(1); }}
                            className="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        />
                        <button
                            onClick={() => fetchAttendances(page)}
                            className="bg-blue-900 hover:bg-blue-800 text-white px-4 py-2 rounded-lg text-sm font-medium transition"
                        >
                            Actualizar
                        </button>
                    </div>
                </div>

                {/* KPIs del día */}
                {summary && (
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div className="bg-blue-50 border border-blue-200 rounded-xl p-4 text-center">
                            <p className="text-3xl font-bold text-blue-700">{summary.total}</p>
                            <p className="text-sm text-blue-600 mt-1">Total</p>
                        </div>
                        <div className="bg-green-50 border border-green-200 rounded-xl p-4 text-center">
                            <p className="text-3xl font-bold text-green-700">{summary.present}</p>
                            <p className="text-sm text-green-600 mt-1">Presentes</p>
                        </div>
                        <div className="bg-red-50 border border-red-200 rounded-xl p-4 text-center">
                            <p className="text-3xl font-bold text-red-700">{summary.absent}</p>
                            <p className="text-sm text-red-600 mt-1">Ausentes</p>
                        </div>
                        <div className="bg-yellow-50 border border-yellow-200 rounded-xl p-4 text-center">
                            <p className="text-3xl font-bold text-yellow-700">{summary.late}</p>
                            <p className="text-sm text-yellow-600 mt-1">Tardanzas</p>
                        </div>
                    </div>
                )}

                {/* Tabla */}
                <div className="bg-white rounded-xl shadow-sm overflow-hidden">
                    {loading ? (
                        <div className="flex items-center justify-center h-48">
                            <div className="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-900"></div>
                        </div>
                    ) : (
                        <table className="w-full text-sm">
                            <thead className="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Empleado</th>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Area</th>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Tipo</th>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Hora</th>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Tardanza</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {attendances.length === 0 ? (
                                    <tr>
                                        <td colSpan={5} className="text-center py-12 text-gray-400">
                                            No hay registros para esta fecha
                                        </td>
                                    </tr>
                                ) : attendances.map((att) => (
                                    <tr key={att.id} className="hover:bg-gray-50 transition">
                                        <td className="px-4 py-3">
                                            <div className="font-medium text-gray-800">
                                                {att.employee?.full_name || '-'}
                                            </div>
                                            <div className="text-xs text-gray-400">
                                                {att.employee?.position || ''}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-gray-600">
                                            {att.employee?.area || '-'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {typeBadge(att.type)}
                                        </td>
                                        <td className="px-4 py-3 text-gray-600 font-mono">
                                            {formatTime(att.timestamp)}
                                        </td>
                                        <td className="px-4 py-3">
                                            {att.is_late ? (
                                                <span className="text-yellow-600 text-xs font-medium">
                                                    {att.late_minutes} min
                                                </span>
                                            ) : (
                                                <span className="text-green-600 text-xs">A tiempo</span>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {/* Paginación */}
                {meta && (
                    <div className="flex items-center justify-between text-sm text-gray-500">
                        <span>Mostrando {attendances.length} de {meta.total} registros</span>
                        <div className="flex gap-2">
                            <button
                                onClick={() => setPage(p => Math.max(1, p - 1))}
                                disabled={page === 1}
                                className="px-3 py-1 border rounded-lg disabled:opacity-40 hover:bg-gray-50 transition"
                            >
                                Anterior
                            </button>
                            <span className="px-3 py-1">Pagina {page} de {meta.last_page}</span>
                            <button
                                onClick={() => setPage(p => Math.min(meta.last_page, p + 1))}
                                disabled={page === meta.last_page}
                                className="px-3 py-1 border rounded-lg disabled:opacity-40 hover:bg-gray-50 transition"
                            >
                                Siguiente
                            </button>
                        </div>
                    </div>
                )}
            </div>
        </Layout>
    );
}