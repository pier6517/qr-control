import { StrictMode } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider, useAuth } from './context/AuthContext';
import Login from './pages/auth/Login';
import Dashboard from './pages/dashboard/Dashboard';
import '../css/app.css';
import Scanner from './pages/scanner/Scanner';
import Reports from './pages/reports/Reports';
import Attendances from './pages/attendances/Attendances';
import Payroll from "./pages/payroll/Payroll";


function PrivateRoute({ children }) {
    const { isAuthenticated, loading } = useAuth();
    if (loading) return (
        <div className="min-h-screen flex items-center justify-center">
            <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-900"></div>
        </div>
    );
    return isAuthenticated ? children : <Navigate to="/" />;
}

import Employees from './pages/employees/Employees';

function App() {
    return (
        <BrowserRouter>
            <Routes>
                <Route path="/" element={<Login />} />
                <Route path="/dashboard" element={
                    <PrivateRoute><Dashboard /></PrivateRoute>
                } />
                <Route path="/employees" element={
                    <PrivateRoute><Employees /></PrivateRoute>
                } />
                <Route path="/scanner" element={
                <PrivateRoute><Scanner /></PrivateRoute>

                } />

                <Route path="/reports" element={
                <PrivateRoute><Reports /></PrivateRoute>
                } />

                <Route path="/attendances" element={
                <PrivateRoute><Attendances /></PrivateRoute>
                 } />
                <Route path="/payroll" element={
                    <PrivateRoute><Payroll /></PrivateRoute>
} />

            </Routes>
        </BrowserRouter>
    );
}
createRoot(document.getElementById('app')).render(
    <StrictMode>
        <AuthProvider>
            <App />
        </AuthProvider>
    </StrictMode>
);