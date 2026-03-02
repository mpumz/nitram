import { Link, NavLink, useNavigate } from "react-router-dom";
import { clearStoredUser, getStoredUser } from "../lib/auth";

export function Nav() {
  const navigate = useNavigate();
  const user = getStoredUser();

  return (
    <header className="nav">
      <div className="nav-brand">
        <Link to="/">Nitram FE2</Link>
      </div>
      <nav className="nav-links">
        <NavLink to="/">Dashboard</NavLink>
        <NavLink to="/warvets">Warvets</NavLink>
        <NavLink to="/beneficiaries">Beneficiaries</NavLink>
        <NavLink to="/users">Users</NavLink>
      </nav>
      <div className="nav-user">
        <span>{user?.fullname} ({user?.role})</span>
        <button
          onClick={() => {
            clearStoredUser();
            navigate("/login");
          }}
        >
          Logout
        </button>
      </div>
    </header>
  );
}
