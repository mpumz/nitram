import axios from "axios";
import type { Beneficiary, LoginResponse, PaginatedResponse, User, Warvet } from "../types";

const rawBase = import.meta.env.VITE_API_BASE ?? "/nitram/";
const API_BASE = rawBase.endsWith("/") ? rawBase : `${rawBase}/`;

export const api = axios.create({
  baseURL: API_BASE,
  headers: {
    "Content-Type": "application/json",
  },
});

function normalizePaginated<T>(payload: unknown): PaginatedResponse<T> {
  if (payload && typeof payload === "object" && Array.isArray((payload as { data?: unknown }).data)) {
    const p = payload as { data: T[]; total?: number; totalRecords?: number };
    return { data: p.data, total: p.total ?? p.totalRecords ?? p.data.length };
  }
  if (Array.isArray(payload)) {
    return { data: payload as T[], total: (payload as T[]).length };
  }
  return { data: [], total: 0 };
}

export async function login(username: string, password: string): Promise<LoginResponse> {
  const { data } = await api.post<LoginResponse>("login", { username, password });
  return data;
}

export async function listUsers(params: Record<string, string | number>) {
  const { data } = await api.get("users", { params });
  return normalizePaginated<User>(data);
}

export async function createUser(payload: Partial<User> & { password: string }) {
  return api.post("users", payload);
}

export async function updateUser(id: number, payload: Partial<User> & { password?: string }) {
  return api.put(`users/${id}`, payload);
}

export async function deleteUser(id: number) {
  return api.delete(`users/${id}`);
}

export async function listWarvets(params: Record<string, string | number>) {
  const { data } = await api.get("warvets", { params });
  return normalizePaginated<Warvet>(data);
}

export async function createWarvet(payload: Partial<Warvet>) {
  return api.post("warvets", payload);
}

export async function updateWarvet(id: number, payload: Partial<Warvet>) {
  return api.put(`warvets/${id}`, payload);
}

export async function deleteWarvet(id: number) {
  return api.delete(`warvets/${id}`);
}

export async function markWarvetDeceased(id: number, deathCertificateNumber: string) {
  return api.post(`warvets/${id}/deceased`, {
    markedBy: "Current User",
    deathCertificateNumber,
  });
}

export async function listBeneficiaries(params: Record<string, string | number>) {
  const { data } = await api.get("beneficiaries", { params });
  return normalizePaginated<Beneficiary>(data);
}

export async function createBeneficiary(payload: Partial<Beneficiary>) {
  return api.post("beneficiaries", payload);
}

export async function updateBeneficiary(id: number, payload: Partial<Beneficiary>) {
  return api.put(`beneficiaries/${id}`, payload);
}

export async function deleteBeneficiary(id: number) {
  return api.delete(`beneficiaries/${id}`);
}

export async function markBeneficiaryDeceased(id: number, deathCertificateNumber: string) {
  return api.post(`beneficiaries/${id}/deceased`, {
    markedBy: "Current User",
    deathCertificateNumber,
  });
}

function extractCount(payload: unknown): number {
  if (typeof payload === "number") return payload;
  if (typeof payload === "string") {
    const n = Number(payload);
    return Number.isFinite(n) ? n : 0;
  }
  if (Array.isArray(payload)) return payload.length;
  if (payload && typeof payload === "object") {
    const p = payload as Record<string, unknown>;
    const n = Number(p.total ?? p.count ?? p.value ?? 0);
    return Number.isFinite(n) ? n : 0;
  }
  return 0;
}

export async function dashboardCounts() {
  const [male, female, ben, dec, users] = await Promise.all([
    api.get("dashboard/male"),
    api.get("dashboard/female"),
    api.get("dashboard/beneficiaries"),
    api.get("dashboard/deceased"),
    api.get("dashboard/users"),
  ]);

  return {
    male: extractCount(male.data),
    female: extractCount(female.data),
    beneficiaries: extractCount(ben.data),
    deceased: extractCount(dec.data),
    users: extractCount(users.data),
  };
}
