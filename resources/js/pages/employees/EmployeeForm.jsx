import { useState, useEffect } from 'react';
import api from '../../services/api';

const SHIFTS = [
    { id: 1, name: 'Turno Mañana' },
    { id: 2, name: 'Turno Tarde' },
    { id: 3, name: 'Turno Noche' },
    { id: 4, name: 'Jornada Completa' },
];

const EMPTY_FORM = {
    internal_id: '',
    dni: '',
    full_name: '',
    area: '',
    position: '',
    email: '',
    phone: '',
    shift_id: 1,
    active: true,
};

// FUERA del componente para evitar re-renders
function Field({ label, field, form, errors, onChange, type = 'text', placeholder }) {
    return (
        <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">{label}</label>
            <input
                type={type}
                value={form[field]}
                onChange={(e) => onChange(field, e.target.value)}
                placeholder={placeholder}
                className={`w-full px-3 py-2 border rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 ${
                    errors[field] ? 'border-red-400 bg-red-50' : 'border-gray-300'
                }`}
            />
            {errors[field] && <p className="text-red-500 text-xs mt-1">{errors[field][0]}</p>}
        </div>
    );
}

export default function EmployeeForm({ employee, onClose, onSaved }) {
    const [form, setForm] = useState(EMPTY_FORM);
    const [errors, setErrors] = useState({});
    const [loading, setLoading] = useState(false);
    const isEditing = !!employee;

    useEffect(() => {
        if (employee) {
            setForm({
                internal_id: employee.internal_id || '',
                dni:         employee.dni || '',
                full_name:   employee.full_name || '',
                area:        employee.area || '',
                position:    employee.position || '',
                email:       employee.email || '',
                phone:       employee.phone || '',
                shift_id:    employee.shift_id || 1,
                active:      employee.active ?? true,
            });
        } else {
            setForm(EMPTY_FORM);
        }
    }, [employee]);

    const handleChange = (field, value) => {
        setForm(f => ({ ...f, [field]: value }));
        setErrors(er => ({ ...er, [field]: null }));
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setErrors({});

        try {
            if (isEditing) {
                await api.put(`/employees/${employee.id}`, form);
            } else {
                await api.post('/employees', form);
            }
            onSaved();
        } catch (err) {
            if (err.response?.status === 422) {
                setErrors(err.response.data.errors || {});
            } else {
                setErrors({ general: err.response?.data?.message || 'Error al guardar' });
            }
        } finally {
            setLoading(false);
        }
    };

    return (
        <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4">
            <div className="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">

                {/* Header */}
                <div className="flex items-center justify-between p-6 border-b">
                    <h2 className="text-lg font-bold text-gray-800">
                        {isEditing ? '✏️ Editar empleado' : '➕ Nuevo empleado'}
                    </h2>
                    <button onClick={onClose} className="text-gray-400 hover:text-gray-600 text-2xl leading-none">×</button>
                </div>

                {/* Form */}
                <form onSubmit={handleSubmit} className="p-6 space-y-4">
                    {errors.general && (
                        <div className="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm">
                            {errors.general}
                        </div>
                    )}

                    <div className="grid grid-cols-2 gap-4">
                        <Field label="ID Interno"   field="internal_id" form={form} errors={errors} onChange={handleChange} placeholder="EMP-011" />
                        <Field label="DNI / Cédula" field="dni"         form={form} errors={errors} onChange={handleChange} placeholder="12345678" />
                    </div>

                    <Field label="Nombre completo" field="full_name" form={form} errors={errors} onChange={handleChange} placeholder="Carlos Ramírez Torres" />

                    <div className="grid grid-cols-2 gap-4">
                        <Field label="Área"  field="area"     form={form} errors={errors} onChange={handleChange} placeholder="Sistemas" />
                        <Field label="Cargo" field="position" form={form} errors={errors} onChange={handleChange} placeholder="Desarrollador" />
                    </div>

                    <Field label="Correo electrónico" field="email" type="email" form={form} errors={errors} onChange={handleChange} placeholder="carlos@empresa.com" />

                    <div className="grid grid-cols-2 gap-4">
                        <Field label="Teléfono" field="phone" form={form} errors={errors} onChange={handleChange} placeholder="970784616" />
                        <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">Turno</label>
                            <select
                                value={form.shift_id}
                                onChange={(e) => handleChange('shift_id', e.target.value)}
                                className="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                                {SHIFTS.map(s => (
                                    <option key={s.id} value={s.id}>{s.name}</option>
                                ))}
                            </select>
                        </div>
                    </div>

                    <div className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            id="active"
                            checked={form.active}
                            onChange={(e) => handleChange('active', e.target.checked)}
                            className="w-4 h-4 text-blue-600 rounded"
                        />
                        <label htmlFor="active" className="text-sm font-medium text-gray-700">
                            Empleado activo
                        </label>
                    </div>

                    {/* Buttons */}
                    <div className="flex gap-3 pt-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-sm font-medium hover:bg-gray-50 transition"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            disabled={loading}
                            className="flex-1 px-4 py-2 bg-blue-900 hover:bg-blue-800 disabled:bg-blue-300 text-white rounded-lg text-sm font-medium transition"
                        >
                            {loading ? 'Guardando...' : isEditing ? 'Guardar cambios' : 'Crear empleado'}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    );
}