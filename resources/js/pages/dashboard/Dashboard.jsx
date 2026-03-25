import { useState, useEffect } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';

function KpiCard({ label, value, sub, color }) {
    const colors = {
        blue:   'bg-blue-50 border-blue-200 text-blue-700',
        green:  'bg-green-50 border-green-200 text-green-700',
        red:    'bg-red-50 border-red-200 text-red-700',
        yellow: 'bg-yellow-50 border-yellow-200 text-yellow-700',
    };
    return (
        <div className={`border rounded-xl p-5 ${colors[color]}`}>
            <p className="text-sm font-medium opacity-75">{label}</p>
            <p className="text-4xl font-bold mt-1">{value ?? '—'}</p>
            {sub && <p className="text-xs mt-1 opacity-60">{sub}</p>}
        </div>
    );
}

export default function Dashboard() {
    const [kpis, setKpis] = useState(null);
    const [loading, setLoading] = useState(true);

    useEffect(() => {
        api.get('/dashboard/kpis')
            .then(res => setKpis(res.data))
            .finally(() => setLoading(false));
    }, []);

    if (loading) return (
        <Layout>
            <div className="flex items-center justify-center h-64">
                <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-900"></div>
            </div>
        </Layout>
    );

    const today = kpis?.today;

    return (
        <Layout>
            <div className="space-y-6">
                {/* KPIs */}
                <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <KpiCard label="Total empleados"  value={today?.total}          color="blue"   />
                    <KpiCard label="Presentes"         value={today?.present}        color="green"  sub={`${today?.attendance_pct}% asistencia`} />
                    <KpiCard label="Ausentes"          value={today?.absent}         color="red"    />
                    <KpiCard label="Tardanzas"         value={today?.late}           color="yellow" />
                </div>

                {/* Últimos 7 días */}
                <div className="bg-white rounded-xl shadow-sm p-6">
                    <h2 className="text-lg font-semibold text-gray-800 mb-4">Últimos 7 días</h2>
                    <div className="space-y-2">
                        {kpis?.last7days?.map((day) => (
                            <div key={day.date} className="flex items-center gap-3">
                                <span className="text-sm text-gray-500 w-24">{day.date}</span>
                                <div className="flex-1 bg-gray-100 rounded-full h-4 overflow-hidden">
                                    <div
                                        className="bg-blue-600 h-4 rounded-full transition-all"
                                        style={{ width: `${day.total > 0 ? (day.present / day.total) * 100 : 0}%` }}
                                    />
                                </div>
                                <span className="text-sm font-medium text-gray-700 w-16 text-right">
                                    {day.present}/{day.total}
                                </span>
                            </div>
                        ))}
                    </div>
                </div>

                {/* Por área */}
                <div className="bg-white rounded-xl shadow-sm p-6">
                    <h2 className="text-lg font-semibold text-gray-800 mb-4">Asistencia por área</h2>
                    <div className="grid grid-cols-2 md:grid-cols-3 gap-3">
                        {kpis?.by_area?.map((area) => (
                            <div key={area.area} className="bg-gray-50 rounded-lg p-3 flex justify-between items-center">
                                <span className="text-sm text-gray-700">{area.area}</span>
                                <span className="font-bold text-blue-700">{area.count}</span>
                            </div>
                        ))}
                    </div>
                </div>
            </div>
        </Layout>
    );
}