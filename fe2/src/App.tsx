import { Navigate, Route, Routes, useLocation } from "react-router-dom";
import { Nav } from "./components/Nav";
import { getStoredUser } from "./lib/auth";
import { LoginPage } from "./pages/LoginPage";
import { DashboardPage } from "./pages/DashboardPage";
import { UsersPage } from "./pages/UsersPage";
import { WarvetsPage } from "./pages/WarvetsPage";
import { BeneficiariesPage } from "./pages/BeneficiariesPage";

function Protected({ children }: { children: React.ReactNode }) {
  const user = getStoredUser();
  const location = useLocation();

  if (!user) {
    return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  }

  return <>{children}</>;
}

function Shell({ children }: { children: React.ReactNode }) {
  return (
    <div className="app-shell">
      <Nav />
      <main className="content">{children}</main>
    </div>
  );
}

export default function App() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route path="/" element={<Protected><Shell><DashboardPage /></Shell></Protected>} />
      <Route path="/users" element={<Protected><Shell><UsersPage /></Shell></Protected>} />
      <Route path="/warvets" element={<Protected><Shell><WarvetsPage /></Shell></Protected>} />
      <Route path="/beneficiaries" element={<Protected><Shell><BeneficiariesPage /></Shell></Protected>} />
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}
