import { useEffect, useState } from "react";
import type { FormEvent } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { createUser, deleteUser, listUsers, updateUser } from "../lib/api";
import type { Role, User } from "../types";

const roles: Role[] = ["User", "Admin", "SuperAdmin"];

function roleChipClass(role: Role): string {
  switch (role) {
    case "SuperAdmin":
      return "chip chip-danger";
    case "Admin":
      return "chip chip-warn";
    default:
      return "chip chip-info";
  }
}

export function UsersPage() {
  const qc = useQueryClient();
  const [searchText, setSearchText] = useState("");
  const [sortBy, setSortBy] = useState("id_desc");
  const [pageNumber, setPageNumber] = useState(1);
  const [pageSize, setPageSize] = useState(10);

  const [editing, setEditing] = useState<User | null>(null);
  const [fullname, setFullname] = useState("");
  const [username, setUsername] = useState("");
  const [role, setRole] = useState<Role>("User");
  const [password, setPassword] = useState("");

  const { data, isLoading } = useQuery({
    queryKey: ["users", searchText, sortBy, pageNumber, pageSize],
    queryFn: () => listUsers({ searchText, sortBy, pageNumber, pageSize }),
  });

  useEffect(() => {
    if (!editing) {
      setFullname("");
      setUsername("");
      setRole("User");
      setPassword("");
    }
  }, [editing]);

  function setForEdit(u: User) {
    setEditing(u);
    setFullname(u.fullname);
    setUsername(u.username);
    setRole(u.role);
    setPassword("");
  }

  async function onSubmit(e: FormEvent) {
    e.preventDefault();

    if (editing) {
      await updateUser(editing.id, {
        fullname,
        username,
        role,
        ...(password ? { password } : {}),
      });
    } else {
      await createUser({
        fullname,
        username,
        role,
        password,
        createdBy: 1,
        creationDate: new Date().toISOString().slice(0, 10),
      });
    }

    setEditing(null);
    await qc.invalidateQueries({ queryKey: ["users"] });
  }

  async function onDelete(id: number) {
    if (!confirm("Delete user?")) return;
    await deleteUser(id);
    await qc.invalidateQueries({ queryKey: ["users"] });
  }

  const totalPages = Math.max(1, Math.ceil((data?.total ?? 0) / pageSize));

  return (
    <section>
      <div className="section-head">
        <h1>Users</h1>
        <p>Manage access, roles, and account lifecycle for system operators.</p>
        <span className="record-meta">Total records: {data?.total ?? 0}</span>
      </div>
      <form className="form-grid" onSubmit={onSubmit}>
        <input placeholder="Full name" value={fullname} onChange={(e) => setFullname(e.target.value)} required />
        <input placeholder="Username" value={username} onChange={(e) => setUsername(e.target.value)} required />
        <select value={role} onChange={(e) => setRole(e.target.value as Role)}>{roles.map((r) => <option key={r}>{r}</option>)}</select>
        <input placeholder={editing ? "Password (optional)" : "Password"} type="password" value={password} onChange={(e) => setPassword(e.target.value)} required={!editing} />
        <button type="submit">{editing ? "Update" : "Create"}</button>
        {editing ? <button className="btn-secondary" type="button" onClick={() => setEditing(null)}>Cancel edit</button> : null}
      </form>

      <div className="toolbar toolbar-modern">
        <label className="control search-control">
          <span>Search</span>
          <input placeholder="Name, username, role..." value={searchText} onChange={(e) => setSearchText(e.target.value)} />
        </label>
        <label className="control">
          <span>Sort by</span>
          <select value={sortBy} onChange={(e) => setSortBy(e.target.value)}>
            <option value="id_desc">Newest</option>
            <option value="fullname">Name asc</option>
            <option value="fullname_desc">Name desc</option>
            <option value="creationdate_desc">Date desc</option>
          </select>
        </label>
        <label className="control control-small">
          <span>Page size</span>
          <select value={pageSize} onChange={(e) => setPageSize(Number(e.target.value))}>
            <option value={5}>5</option><option value={10}>10</option><option value={25}>25</option>
          </select>
        </label>
      </div>

      {isLoading ? (
        <div className="skeleton-stack">
          {Array.from({ length: 6 }).map((_, i) => (
            <div className="skeleton-line" key={i} />
          ))}
        </div>
      ) : (data?.data.length ?? 0) === 0 ? (
        <div className="empty-state">
          <h3>No users found</h3>
          <p>Try a different search term or create a new account.</p>
        </div>
      ) : (
        <div className="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Name</th><th>Username</th><th>Role</th><th>Date</th><th /></tr></thead>
            <tbody>
              {data?.data.map((u, idx) => (
                <tr key={u.id}>
                  <td data-label="#">{(pageNumber - 1) * pageSize + idx + 1}</td>
                  <td data-label="Name">{u.fullname}</td>
                  <td data-label="Username">{u.username}</td>
                  <td data-label="Role"><span className={roleChipClass(u.role)}>{u.role}</span></td>
                  <td data-label="Date">{u.creationdate ?? ""}</td>
                  <td data-label="Actions" className="actions">
                    <button
                      className="icon-btn icon-btn-edit"
                      title="Edit user"
                      aria-label="Edit user"
                      onClick={() => setForEdit(u)}
                    >
                      ✎
                    </button>
                    <button
                      className="icon-btn icon-btn-delete"
                      title="Delete user"
                      aria-label="Delete user"
                      onClick={() => onDelete(u.id)}
                    >
                      🗑
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      <div className="pager">
        <button className="btn-secondary" disabled={pageNumber <= 1} onClick={() => setPageNumber((p) => p - 1)}>Prev</button>
        <span>Page {pageNumber} / {totalPages}</span>
        <button className="btn-secondary" disabled={pageNumber >= totalPages} onClick={() => setPageNumber((p) => p + 1)}>Next</button>
      </div>
    </section>
  );
}
