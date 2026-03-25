import { useState, useEffect } from 'react';
import Layout from '../../components/Layout';
import api from '../../services/api';
import EmployeeForm from './EmployeeForm';
import QRModal from '../../components/QRModal';

export default function Employees() {
    const [employees, setEmployees] = useState([]);
    const [loading, setLoading] = useState(true);
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);
    const [meta, setMeta] = useState(null);
    const [showForm, setShowForm] = useState(false);
    const [editingEmployee, setEditingEmployee] = useState(null);
    const [qrEmployee, setQrEmployee] = useState(null);

    const fetchEmployees = async (p = 1, q = '') => {
        setLoading(true);
        try {
            const res = await api.get('/employees', { params: { page: p, search: q } });
            setEmployees(res.data.data);
            setMeta(res.data.meta);
        } finally {
            setLoading(false);
        }
    };

    useEffect(() => {
        fetchEmployees(page, search);
    }, [page]);

    const handleSearch = (e) => {
        e.preventDefault();
        setPage(1);
        fetchEmployees(1, search);
    };

    const handleNew = () => {
        setEditingEmployee(null);
        setShowForm(true);
    };

    const handleEdit = (emp) => {
        setEditingEmployee(emp);
        setShowForm(true);
    };

    const handleSaved = () => {
        setShowForm(false);
        setEditingEmployee(null);
        fetchEmployees(page, search);
    };

    const statusBadge = (active) => (
        <span className={`px-2 py-1 rounded-full text-xs font-medium ${
            active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
        }`}>
            {active ? 'Activo' : 'Inactivo'}
        </span>
    );

    return (
        <Layout>
            <div className="space-y-4">
                <div className="flex items-center justify-between">
                    <h2 className="text-xl font-bold text-gray-800">Empleados</h2>
                    <button
                        onClick={handleNew}
                        className="bg-blue-900 hover:bg-blue-800 text-white px-4 py-2 rounded-lg text-sm font-medium transition"
                    >
                        + Nuevo empleado
                    </button>
                </div>

                <form onSubmit={handleSearch} className="flex gap-2">
                    <input
                        type="text"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Buscar por nombre, codigo..."
                        className="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 text-sm"
                    />
                    <button type="submit" className="bg-gray-800 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm transition">
                        Buscar
                    </button>
                </form>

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
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Codigo</th>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Area</th>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Turno</th>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Estado</th>
                                    <th className="text-left px-4 py-3 text-gray-600 font-medium">Acciones</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100">
                                {employees.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="text-center py-12 text-gray-400">
                                            No se encontraron empleados
                                        </td>
                                    </tr>
                                ) : employees.map((emp) => (
                                    <tr key={emp.id} className="hover:bg-gray-50 transition">
                                        <td className="px-4 py-3">
                                            <div className="font-medium text-gray-800">{emp.full_name}</div>
                                            <div className="text-xs text-gray-400">{emp.position}</div>
                                        </td>
                                        <td className="px-4 py-3 text-gray-600 font-mono">{emp.code || emp.internal_id}</td>
                                        <td className="px-4 py-3 text-gray-600">{emp.area}</td>
                                        <td className="px-4 py-3 text-gray-600">{emp.shift?.name || '-'}</td>
                                        <td className="px-4 py-3">{statusBadge(emp.active)}</td>
                                        <td className="px-4 py-3">
                                            <button
                                                onClick={() => setQrEmployee(emp)}
                                                className="text-blue-600 hover:text-blue-800 text-xs font-medium mr-3"
                                            >
                                                Ver QR
                                            </button>
                                            <button
                                                onClick={() => handleEdit(emp)}
                                                className="text-gray-500 hover:text-gray-700 text-xs font-medium"
                                            >
                                                Editar
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    )}
                </div>

                {meta && (
                    <div className="flex items-center justify-between text-sm text-gray-500">
                        <span>Mostrando {employees.length} de {meta.total} empleados</span>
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

            {showForm && (
                <EmployeeForm
                    employee={editingEmployee}
                    onClose={() => { setShowForm(false); setEditingEmployee(null); }}
                    onSaved={handleSaved}
                />
            )}

            {qrEmployee && (
                <QRModal
                    employee={qrEmployee}
                    onClose={() => setQrEmployee(null)}
                />
            )}
        </Layout>
    );
}