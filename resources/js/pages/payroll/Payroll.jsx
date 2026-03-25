import { useState, useEffect } from "react";
import Layout from "../../components/Layout";
import api from "../../services/api";

const formatCOP = (value) =>
    new Intl.NumberFormat("es-CO", { style: "currency", currency: "COP", minimumFractionDigits: 0 }).format(value);

const statusBadge = (status) => {
    const styles = { draft: "bg-yellow-100 text-yellow-700", approved: "bg-blue-100 text-blue-700", paid: "bg-green-100 text-green-700" };
    const labels = { draft: "Borrador", approved: "Aprobado", paid: "Pagado" };
    return <span className={`px-2 py-1 rounded-full text-xs font-medium ${styles[status]}`}>{labels[status]}</span>;
};

export default function Payroll() {
    const [periods, setPeriods] = useState([]);
    const [loading, setLoading] = useState(true);
    const [calculating, setCalculating] = useState(false);
    const [message, setMessage] = useState("");
    const [dateFrom, setDateFrom] = useState("");
    const [dateTo, setDateTo] = useState("");
    const [summary, setSummary] = useState(null);

    const fetchPeriods = async () => {
        setLoading(true);
        try {
            const res = await api.get("/payroll");
            setPeriods(res.data.data || []);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchPeriods();
        // Setear quincena actual por defecto
        const now = new Date();
        const day = now.getDate();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, "0");
        if (day <= 15) {
            setDateFrom(`${year}-${month}-01`);
            setDateTo(`${year}-${month}-15`);
        } else {
            setDateFrom(`${year}-${month}-16`);
            setDateTo(`${year}-${month}-${new Date(year, now.getMonth() + 1, 0).getDate()}`);
        }
    }, []);

    const handleCalculate = async () => {
        if (!dateFrom || !dateTo) { setMessage("Selecciona el período"); return; }
        setCalculating(true);
        setMessage("");
        try {
            const res = await api.post("/payroll/calculate", { date_from: dateFrom, date_to: dateTo });
            setMessage(res.data.message);
            fetchPeriods();
            fetchSummary();
        } catch (err) {
            setMessage(err.response?.data?.message || "Error al calcular");
        } finally {
            setCalculating(false);
        }
    };

    const fetchSummary = async () => {
        if (!dateFrom || !dateTo) return;
        try {
            const res = await api.get("/payroll/summary", { params: { date_from: dateFrom, date_to: dateTo } });
            setSummary(res.data);
        } catch {}
    };

    const handleApprove = async (id) => {
        await api.patch(`/payroll/${id}/approve`);
        fetchPeriods();
    };

    const handlePaid = async (id) => {
        await api.patch(`/payroll/${id}/paid`);
        fetchPeriods();
    };

    return (
        <Layout>
            <div className="space-y-6">
                <h2 className="text-xl font-bold text-gray-800">Liquidacion de Nomina</h2>

                {/* Calcular periodo */}
                <div className="bg-white rounded-xl shadow-sm p-6">
                    <h3 className="font-semibold text-gray-800 mb-4">Calcular quincena</h3>
                    <div className="flex gap-3 items-end flex-wrap">
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Desde</label>
                            <input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)}
                                className="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Hasta</label>
                            <input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)}
                                className="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                        <button onClick={handleCalculate} disabled={calculating}
                            className="bg-blue-900 hover:bg-blue-800 disabled:bg-blue-300 text-white px-6 py-2 rounded-lg text-sm font-medium transition">
                            {calculating ? "Calculando..." : "Calcular todos"}
                        </button>
                        <button onClick={fetchSummary}
                            className="bg-gray-700 hover:bg-gray-600 text-white px-4 py-2 rounded-lg text-sm font-medium transition">
                            Ver resumen
                        </button>
                    </div>
                    {message && (
                        <div className="mt-3 bg-blue-50 border border-blue-200 text-blue-700 px-4 py-3 rounded-lg text-sm">{message}</div>
                    )}
                </div>

                {/* Resumen */}
                {summary && (
                    <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div className="bg-blue-50 border border-blue-200 rounded-xl p-4 text-center">
                            <p className="text-2xl font-bold text-blue-700">{summary.total_employees}</p>
                            <p className="text-sm text-blue-600 mt-1">Empleados</p>
                        </div>
                        <div className="bg-green-50 border border-green-200 rounded-xl p-4 text-center">
                            <p className="text-2xl font-bold text-green-700">{summary.total_ordinary_hours}h</p>
                            <p className="text-sm text-green-600 mt-1">Horas ordinarias</p>
                        </div>
                        <div className="bg-yellow-50 border border-yellow-200 rounded-xl p-4 text-center">
                            <p className="text-2xl font-bold text-yellow-700">{summary.total_extra_hours}h</p>
                            <p className="text-sm text-yellow-600 mt-1">Horas extra</p>
                        </div>
                        <div className="bg-purple-50 border border-purple-200 rounded-xl p-4 text-center">
                            <p className="text-xl font-bold text-purple-700">{formatCOP(summary.total_to_pay)}</p>
                            <p className="text-sm text-purple-600 mt-1">Total a pagar</p>
                        </div>
                    </div>
                )}

                {/* Tabla de liquidaciones */}
                <div className="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div className="px-6 py-4 border-b border-gray-100">
                        <h3 className="font-semibold text-gray-800">Liquidaciones</h3>
                    </div>
                    {loading ? (
                        <div className="flex items-center justify-center h-48">
                            <div className="animate-spin rounded-full h-10 w-10 border-b-2 border-blue-900"></div>
                        </div>
                    ) : periods.length === 0 ? (
                        <div className="text-center py-12 text-gray-400">No hay liquidaciones calculadas</div>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="bg-gray-50 border-b border-gray-200">
                                    <tr>
                                        <th className="text-left px-4 py-3 text-gray-600 font-medium">Empleado</th>
                                        <th className="text-left px-4 py-3 text-gray-600 font-medium">Periodo</th>
                                        <th className="text-right px-4 py-3 text-gray-600 font-medium">H. Ordinarias</th>
                                        <th className="text-right px-4 py-3 text-gray-600 font-medium">H. Extra</th>
                                        <th className="text-right px-4 py-3 text-gray-600 font-medium">H. Nocturnas</th>
                                        <th className="text-right px-4 py-3 text-gray-600 font-medium">Total</th>
                                        <th className="text-left px-4 py-3 text-gray-600 font-medium">Estado</th>
                                        <th className="text-left px-4 py-3 text-gray-600 font-medium">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-100">
                                    {periods.map((p) => (
                                        <tr key={p.id} className="hover:bg-gray-50 transition">
                                            <td className="px-4 py-3">
                                                <div className="font-medium text-gray-800">{p.employee?.full_name}</div>
                                                <div className="text-xs text-gray-400">{p.employee?.area}</div>
                                            </td>
                                            <td className="px-4 py-3 text-gray-600 text-xs">
                                                {p.period_start?.split("T")[0]} al {p.period_end?.split("T")[0]}
                                            </td>
                                            <td className="px-4 py-3 text-right text-gray-700">{p.ordinary_hours}h</td>
                                            <td className="px-4 py-3 text-right text-yellow-600">
                                                {(parseFloat(p.extra_day_hours) + parseFloat(p.extra_night_hours)).toFixed(2)}h
                                            </td>
                                            <td className="px-4 py-3 text-right text-blue-600">{p.night_hours}h</td>
                                            <td className="px-4 py-3 text-right font-semibold text-gray-800">
                                                {formatCOP(p.total_value)}
                                            </td>
                                            <td className="px-4 py-3">{statusBadge(p.status)}</td>
                                            <td className="px-4 py-3">
                                                <div className="flex gap-2">
                                                    {p.status === "draft" && (
                                                        <button onClick={() => handleApprove(p.id)}
                                                            className="text-blue-600 hover:text-blue-800 text-xs font-medium">
                                                            Aprobar
                                                        </button>
                                                    )}
                                                    {p.status === "approved" && (
                                                        <button onClick={() => handlePaid(p.id)}
                                                            className="text-green-600 hover:text-green-800 text-xs font-medium">
                                                            Marcar pagado
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </div>
            </div>
        </Layout>
    );
}