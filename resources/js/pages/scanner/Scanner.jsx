import { useState, useEffect, useRef } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';

export default function Scanner() {
    const [result, setResult] = useState(null);
    const [error, setError] = useState('');
    const [loading, setLoading] = useState(false);
    const [manualToken, setManualToken] = useState('');
    const [recentScans, setRecentScans] = useState([]);
    const inputRef = useRef(null);

    useEffect(() => {
        inputRef.current?.focus();
        fetchRecentScans();
    }, []);

    const fetchRecentScans = async () => {
        try {
            const res = await api.get('/attendances/today');
            setRecentScans(res.data.data?.slice(0, 10) || []);
        } catch {}
    };

    const handleScan = async (token) => {
        if (!token.trim()) return;
        setLoading(true);
        setError('');
        setResult(null);

        try {
            const res = await api.post('/scan', { token: token.trim() });
            setResult(res.data);
            setManualToken('');
            fetchRecentScans();
            // Auto limpiar resultado después de 5 segundos
            setTimeout(() => setResult(null), 5000);
        } catch (err) {
            setError(err.response?.data?.message || 'Token inválido o expirado');
            setTimeout(() => setError(''), 4000);
        } finally {
            setLoading(false);
            inputRef.current?.focus();
        }
    };

    const handleKeyDown = (e) => {
        if (e.key === 'Enter') handleScan(manualToken);
    };

    const statusColor = (type) => {
        if (type === 'in') return 'bg-green-50 border-green-400 text-green-800';
        if (type === 'out') return 'bg-blue-50 border-blue-400 text-blue-800';
        return 'bg-red-50 border-red-400 text-red-800';
    };

    return (
        <Layout>
            <div className="max-w-4xl mx-auto space-y-6">

                {/* Scanner Input */}
                <div className="bg-white rounded-xl shadow-sm p-6">
                    <h2 className="text-lg font-bold text-gray-800 mb-4">📷 Escáner QR</h2>
                    <p className="text-sm text-gray-500 mb-4">
                        Escanea el código QR del empleado o ingresa el token manualmente.
                        El campo se activa automáticamente para lectores QR físicos.
                    </p>

                    <div className="flex gap-3">
                        <input
                            ref={inputRef}
                            type="text"
                            value={manualToken}
                            onChange={(e) => setManualToken(e.target.value)}
                            onKeyDown={handleKeyDown}
                            placeholder="Token QR del empleado..."
                            className="flex-1 px-4 py-3 border-2 border-blue-300 rounded-lg focus:outline-none focus:border-blue-600 font-mono text-sm"
                            disabled={loading}
                        />
                        <button
                            onClick={() => handleScan(manualToken)}
                            disabled={loading || !manualToken.trim()}
                            className="bg-blue-900 hover:bg-blue-800 disabled:bg-gray-300 text-white px-6 py-3 rounded-lg font-medium transition"
                        >
                            {loading ? '...' : 'Registrar'}
                        </button>
                    </div>
                </div>

                {/* Resultado */}
                {result && (
                    <div className={`border-2 rounded-xl p-6 ${statusColor(result.type)}`}>
                        <div className="flex items-center gap-4">
                            <span className="text-5xl">
                                {result.type === 'in' ? '✅' : result.type === 'out' ? '🔵' : '❌'}
                            </span>
                            <div>
                                <p className="text-2xl font-bold">{result.employee?.name}</p>
                                <p className="text-sm opacity-75">{result.employee?.area} — {result.employee?.company}</p>
                                <p className="text-lg font-semibold mt-1">{result.type_label}</p>
                                <p className="text-sm">{result.message}</p>
                                {result.is_late && (
                                    <span className="inline-block mt-1 bg-yellow-200 text-yellow-800 text-xs px-2 py-1 rounded-full">
                                        ⚠️ {result.delay_text}
                                    </span>
                                )}
                            </div>
                            <div className="ml-auto text-right">
                                <p className="text-sm opacity-60">Registrado a las</p>
                                <p className="text-xl font-bold">{result.timestamp?.split(' ')[1]}</p>
                            </div>
                        </div>
                    </div>
                )}

                {/* Error */}
                {error && (
                    <div className="border-2 border-red-300 bg-red-50 rounded-xl p-4 text-red-700 font-medium">
                        ❌ {error}
                    </div>
                )}

                {/* Registros recientes */}
                <div className="bg-white rounded-xl shadow-sm p-6">
                    <h3 className="text-md font-bold text-gray-800 mb-4">Registros de hoy</h3>
                    {recentScans.length === 0 ? (
                        <p className="text-gray-400 text-sm text-center py-8">No hay registros hoy</p>
                    ) : (
                        <div className="space-y-2">
                            {recentScans.map((scan, i) => (
                                <div key={i} className="flex items-center justify-between py-2 border-b border-gray-100 last:border-0">
                                    <div>
                                        <span className="font-medium text-gray-800 text-sm">{scan.employee?.full_name || scan.employee_id}</span>
                                        <span className="ml-2 text-xs text-gray-400">{scan.area}</span>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span className={`text-xs px-2 py-1 rounded-full font-medium ${
                                            scan.type === 'in' ? 'bg-green-100 text-green-700' :
                                            scan.type === 'out' ? 'bg-blue-100 text-blue-700' :
                                            'bg-red-100 text-red-700'
                                        }`}>
                                            {scan.type === 'in' ? 'Entrada' : scan.type === 'out' ? 'Salida' : 'Falta'}
                                        </span>
                                        <span className="text-xs text-gray-400">{scan.check_in || scan.check_out}</span>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </Layout>
    );
}