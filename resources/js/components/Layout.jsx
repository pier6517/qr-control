import { useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import api from '../services/api';

export default function Layout({ children }) {
    const { user, logout } = useAuth();
    const location = useLocation();
    const navigate = useNavigate();
    const [sidebarOpen, setSidebarOpen] = useState(true);

    const handleLogout = async () => {
        try { await api.post('/auth/logout'); } catch {}
        logout();
        navigate('/');
    };

    const navItems = [
        { path: '/dashboard', label: 'Dashboard', icon: '📊' },
        { path: '/employees', label: 'Empleados', icon: '👥' },
        { path: '/scanner', label: 'Escáner QR', icon: '📷' },
        { path: '/reports', label: 'Reportes', icon: '📋' },
        { path: '/attendances', label: 'Asistencias', icon: '📅' },
        { path: "/payroll", label: "Nomina", icon: "💰" },

    ];

    return (
        <div className="flex h-screen bg-gray-100">
            {/* Sidebar */}
            <aside className={`${sidebarOpen ? 'w-64' : 'w-16'} bg-blue-900 text-white transition-all duration-300 flex flex-col`}>
                {/* Logo */}
                <div className="flex items-center gap-3 p-4 border-b border-blue-800">
                    <div className="w-8 h-8 bg-white rounded-lg flex items-center justify-center flex-shrink-0">
                        <span className="text-blue-900 font-bold text-sm">QR</span>
                    </div>
                    {sidebarOpen && <span className="font-bold text-lg">QR Control</span>}
                </div>

                {/* Nav */}
                <nav className="flex-1 p-3 space-y-1">
                    {navItems.map((item) => (
                        <Link
                            key={item.path}
                            to={item.path}
                            className={`flex items-center gap-3 px-3 py-2.5 rounded-lg transition ${
                                location.pathname === item.path
                                    ? 'bg-blue-700 text-white'
                                    : 'text-blue-200 hover:bg-blue-800 hover:text-white'
                            }`}
                        >
                            <span className="text-xl flex-shrink-0">{item.icon}</span>
                            {sidebarOpen && <span className="text-sm font-medium">{item.label}</span>}
                        </Link>
                    ))}
                </nav>

                {/* User */}
                <div className="p-3 border-t border-blue-800">
                    {sidebarOpen && (
                        <div className="mb-2 px-3">
                            <p className="text-sm font-medium truncate">{user?.name}</p>
                            <p className="text-xs text-blue-300 truncate">{user?.company}</p>
                        </div>
                    )}
                    <button
                        onClick={handleLogout}
                        className="flex items-center gap-3 px-3 py-2 w-full text-blue-200 hover:bg-blue-800 hover:text-white rounded-lg transition"
                    >
                        <span className="text-xl flex-shrink-0">🚪</span>
                        {sidebarOpen && <span className="text-sm">Cerrar sesión</span>}
                    </button>
                </div>
            </aside>

            {/* Main */}
            <div className="flex-1 flex flex-col overflow-hidden">
                {/* Topbar */}
                <header className="bg-white shadow-sm px-6 py-4 flex items-center gap-4">
                    <button
                        onClick={() => setSidebarOpen(!sidebarOpen)}
                        className="text-gray-500 hover:text-gray-700"
                    >
                        ☰
                    </button>
                    <h1 className="text-gray-700 font-semibold">
                        {navItems.find(i => i.path === location.pathname)?.label || 'QR Control'}
                    </h1>
                    <div className="ml-auto text-sm text-gray-500">
                        {new Date().toLocaleDateString('es-CO', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}
                    </div>
                </header>

                {/* Content */}
                <main className="flex-1 overflow-auto p-6">
                    {children}
                </main>
            </div>
        </div>
    );
}