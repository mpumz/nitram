import { Link, NavLink, useNavigate } from "react-router-dom";
import { clearStoredUser, getStoredUser } from "../lib/auth";

export function Nav({ children }: { children: React.ReactNode }) {
  const navigate = useNavigate();
  const user = getStoredUser();
  const date = new Date().toLocaleDateString(undefined, {
    weekday: "short",
    year: "numeric",
    month: "short",
    day: "numeric",
  });

  return (
    <div className="app-shell">
      <header className="topbar topbar-shell">
        <div className="topbar-left">
          <div className="nav-brand">
            <Link to="/">NITRAM</Link>
          </div>

          <nav className="nav-links nav-links-top">
            <NavLink to="/">
              <span>▦ Dashboard</span>
            </NavLink>
            <NavLink to="/warvets">
              <span>⚑ Warvets</span>
            </NavLink>
            <NavLink to="/beneficiaries">
              <span>◉ Beneficiaries</span>
            </NavLink>
            <NavLink to="/users">
              <span>👤 Users</span>
            </NavLink>
          </nav>
        </div>

        <div className="topbar-right">
          <time>{date}</time>
          <div className="user-inline">
            <div className="user-meta">
              <strong>{user?.fullname}</strong>
              <p>{user?.role}</p>
            </div>
            <button
              className="logout-link"
              onClick={() => {
                clearStoredUser();
                navigate("/login");
              }}
            >
              Logout
            </button>
          </div>
        </div>
      </header>

      <main className="content content-wide">{children}</main>
    </div>
  );
}
