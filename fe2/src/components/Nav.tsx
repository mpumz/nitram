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
      <aside className="sidebar">
        <div className="nav-brand">
          <Link to="/">NITRAM</Link>
          <small>Records System</small>
        </div>

        <nav className="nav-links">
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

        <div className="nav-user">
          <div>
            <strong>{user?.fullname}</strong>
            <p>{user?.role}</p>
          </div>
          <button
            onClick={() => {
              clearStoredUser();
              navigate("/login");
            }}
          >
            Logout
          </button>
        </div>
      </aside>

      <div className="shell-main">
        <header className="topbar">
          <div>
            <h2>Operations Console</h2>
            <p>Monitor and manage pension records</p>
          </div>
          <time>{date}</time>
        </header>
        <main className="content">{children}</main>
      </div>
    </div>
  );
}
