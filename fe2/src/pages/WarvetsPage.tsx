import { useEffect, useMemo, useState } from "react";
import type { FormEvent } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { createWarvet, deleteWarvet, listWarvets, markWarvetDeceased, updateWarvet } from "../lib/api";
import { readSheetRows } from "../lib/excel";
import type { Warvet } from "../types";

type WarvetPayload = Omit<Warvet, "id">;

const requiredKeys = ["fullName", "nationalId", "gender", "pseudonym", "address", "phoneNumber", "accountNumber"] as const;

const emptyForm: WarvetPayload = {
  fullName: "",
  nationalId: "",
  gender: "Male",
  pseudonym: "",
  address: "",
  phoneNumber: "",
  accountNumber: "",
  createdBy: 1,
  creationDate: "",
};

function genderChipClass(gender: string): string {
  return gender.toLowerCase() === "female" ? "chip chip-female" : "chip chip-male";
}

export function WarvetsPage() {
  const qc = useQueryClient();
  const [searchText, setSearchText] = useState("");
  const [sortBy, setSortBy] = useState("id_desc");
  const [pageNumber, setPageNumber] = useState(1);
  const [pageSize, setPageSize] = useState(10);

  const [editing, setEditing] = useState<Warvet | null>(null);
  const [form, setForm] = useState<WarvetPayload>(emptyForm);

  const { data, isLoading } = useQuery({
    queryKey: ["warvets", searchText, sortBy, pageNumber, pageSize],
    queryFn: () => listWarvets({ searchText, sortBy, pageNumber, pageSize }),
  });

  useEffect(() => {
    if (editing) {
      setForm({
        fullName: editing.fullName,
        nationalId: editing.nationalId,
        gender: editing.gender,
        pseudonym: editing.pseudonym,
        address: editing.address,
        phoneNumber: editing.phoneNumber,
        accountNumber: editing.accountNumber,
        createdBy: 1,
        creationDate: editing.creationDate ?? "",
      });
    } else {
      setForm(emptyForm);
    }
  }, [editing]);

  const totalPages = useMemo(() => Math.max(1, Math.ceil((data?.total ?? 0) / pageSize)), [data?.total, pageSize]);

  function updateField<K extends keyof WarvetPayload>(key: K, value: WarvetPayload[K]) {
    setForm((prev) => ({ ...prev, [key]: value }));
  }

  async function save(e: FormEvent) {
    e.preventDefault();
    const payload = { ...form, createdBy: 1, creationDate: new Date().toISOString().slice(0, 10) };
    if (editing) {
      await updateWarvet(editing.id, payload);
    } else {
      await createWarvet(payload);
    }
    setEditing(null);
    await qc.invalidateQueries({ queryKey: ["warvets"] });
  }

  async function onDelete(id: number) {
    if (!confirm("Delete warvet?")) return;
    await deleteWarvet(id);
    await qc.invalidateQueries({ queryKey: ["warvets"] });
  }

  async function onMarkDeceased(w: Warvet) {
    const cert = prompt(`Death certificate number for ${w.fullName}`);
    if (!cert) return;
    await markWarvetDeceased(w.id, cert);
    await qc.invalidateQueries({ queryKey: ["warvets"] });
  }

  async function onImport(file: File | null) {
    if (!file) return;
    const rows = await readSheetRows(file);

    let ok = 0;
    let skipped = 0;

    for (const row of rows) {
      const payload: Record<string, string | number> = {
        createdBy: 1,
        creationDate: new Date().toISOString().slice(0, 10),
      };

      for (const k of requiredKeys) {
        const v = String(row[k] ?? "").trim();
        payload[k] = v;
      }

      const missing = requiredKeys.some((k) => !String(payload[k] ?? "").trim());
      if (missing) {
        skipped += 1;
        continue;
      }

      try {
        await createWarvet(payload);
        ok += 1;
      } catch {
        skipped += 1;
      }
    }

    alert(`Warvets import complete: ${ok} inserted, ${skipped} skipped`);
    await qc.invalidateQueries({ queryKey: ["warvets"] });
  }

  return (
    <section>
      <div className="section-head">
        <h1>Warvets</h1>
        <p>Maintain warvet records, update details, and process deceased status.</p>
        <span className="record-meta">Total records: {data?.total ?? 0}</span>
      </div>
      <form className="form-grid" onSubmit={save}>
        <input value={form.fullName} onChange={(e) => updateField("fullName", e.target.value)} placeholder="Full Name" required />
        <input value={form.nationalId} onChange={(e) => updateField("nationalId", e.target.value)} placeholder="National ID" required />
        <input value={form.pseudonym} onChange={(e) => updateField("pseudonym", e.target.value)} placeholder="Pseudonym" required />
        <select value={form.gender} onChange={(e) => updateField("gender", e.target.value)}>
          <option>Male</option><option>Female</option>
        </select>
        <input value={form.address} onChange={(e) => updateField("address", e.target.value)} placeholder="Address" required />
        <input value={form.phoneNumber} onChange={(e) => updateField("phoneNumber", e.target.value)} placeholder="Phone" required />
        <input value={form.accountNumber} onChange={(e) => updateField("accountNumber", e.target.value)} placeholder="Account" required />
        <button type="submit">{editing ? "Update" : "Create"}</button>
        {editing ? <button className="btn-secondary" type="button" onClick={() => setEditing(null)}>Cancel edit</button> : null}
      </form>

      <div className="toolbar toolbar-modern">
        <label className="control search-control">
          <span>Search</span>
          <input placeholder="Name, ID, pseudonym..." value={searchText} onChange={(e) => setSearchText(e.target.value)} />
        </label>
        <label className="control">
          <span>Sort by</span>
          <select value={sortBy} onChange={(e) => setSortBy(e.target.value)}>
            <option value="id_desc">Newest</option>
            <option value="fullName">Name asc</option>
            <option value="fullName_desc">Name desc</option>
            <option value="gender">Gender asc</option>
            <option value="creationDate_desc">Date desc</option>
          </select>
        </label>
        <label className="control control-small">
          <span>Page size</span>
          <select value={pageSize} onChange={(e) => setPageSize(Number(e.target.value))}>
            <option value={5}>5</option><option value={10}>10</option><option value={25}>25</option>
          </select>
        </label>
        <label className="file-btn">
          Import Excel
          <input type="file" accept=".xlsx,.xls,.csv" onChange={(e) => onImport(e.target.files?.[0] ?? null)} />
        </label>
      </div>

      {isLoading ? (
        <div className="skeleton-stack">
          {Array.from({ length: 7 }).map((_, i) => (
            <div className="skeleton-line" key={i} />
          ))}
        </div>
      ) : (data?.data.length ?? 0) === 0 ? (
        <div className="empty-state">
          <h3>No warvets found</h3>
          <p>Adjust filters or import data from an Excel file.</p>
        </div>
      ) : (
        <div className="table-wrap">
          <table>
            <thead><tr><th>#</th><th>Name</th><th>National ID</th><th>Gender</th><th>Pseudonym</th><th>Address</th><th>Phone</th><th>Account</th><th>Status</th><th /></tr></thead>
            <tbody>
              {data?.data.map((w, idx) => (
                <tr key={w.id}>
                  <td data-label="#">{(pageNumber - 1) * pageSize + idx + 1}</td>
                  <td data-label="Name">{w.fullName}</td>
                  <td data-label="National ID">{w.nationalId}</td>
                  <td data-label="Gender"><span className={genderChipClass(w.gender)}>{w.gender}</span></td>
                  <td data-label="Pseudonym">{w.pseudonym}</td>
                  <td data-label="Address">{w.address}</td>
                  <td data-label="Phone">{w.phoneNumber}</td>
                  <td data-label="Account">{w.accountNumber}</td>
                  <td data-label="Status">
                    <span className={w.isDeceased || w.deathCertificateNumber ? "chip chip-danger" : "chip chip-ok"}>
                      {w.isDeceased || w.deathCertificateNumber ? "Deceased" : "Active"}
                    </span>
                  </td>
                  <td data-label="Actions" className="actions">
                    <button
                      className="icon-btn icon-btn-edit"
                      title="Edit warvet"
                      aria-label="Edit warvet"
                      onClick={() => setEditing(w)}
                    >
                      ✎
                    </button>
                    <button
                      className="icon-btn icon-btn-warn"
                      title="Mark deceased"
                      aria-label="Mark deceased"
                      disabled={Boolean(w.isDeceased || w.deathCertificateNumber)}
                      onClick={() => onMarkDeceased(w)}
                    >
                      ✚
                    </button>
                    <button
                      className="icon-btn icon-btn-delete"
                      title="Delete warvet"
                      aria-label="Delete warvet"
                      onClick={() => onDelete(w.id)}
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
