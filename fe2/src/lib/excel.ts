import * as XLSX from "xlsx";

const NORMALIZE_MAP: Record<string, string> = {
  fullname: "fullName",
  "full name": "fullName",
  nationalid: "nationalId",
  "national id": "nationalId",
  idnumber: "nationalId",
  gender: "gender",
  sex: "gender",
  pseudonym: "pseudonym",
  warname: "pseudonym",
  alias: "pseudonym",
  address: "address",
  phonenumber: "phoneNumber",
  "phone number": "phoneNumber",
  contact: "phoneNumber",
  mobile: "phoneNumber",
  accountnumber: "accountNumber",
  "account number": "accountNumber",
  bankaccount: "accountNumber",
  pensionnumber: "pensionNumber",
  "pension number": "pensionNumber",
  pensionno: "pensionNumber",
  createdby: "createdBy",
  creationdate: "creationDate",
  datecreated: "creationDate",
};

function keyify(v: string): string {
  return v.toLowerCase().replace(/[\s_\-\/.]+/g, "").trim();
}

function normalizeHeader(header: unknown): string | null {
  if (header == null) return null;
  const raw = String(header).trim();
  if (!raw) return null;
  const condensed = keyify(raw);
  if (NORMALIZE_MAP[raw.toLowerCase()]) return NORMALIZE_MAP[raw.toLowerCase()];
  if (NORMALIZE_MAP[condensed]) return NORMALIZE_MAP[condensed];
  return raw;
}

function normalizeGender(v: unknown): string {
  const raw = String(v ?? "").trim().toLowerCase();
  if (raw === "m" || raw === "male") return "Male";
  if (raw === "f" || raw === "female") return "Female";
  return String(v ?? "").trim();
}

export async function readSheetRows(file: File): Promise<Record<string, string>[]> {
  const buffer = await file.arrayBuffer();
  const workbook = XLSX.read(buffer, { type: "array" });

  const firstNonEmpty = workbook.SheetNames.find((name) => {
    const sheet = workbook.Sheets[name];
    if (!sheet) return false;
    const rows = XLSX.utils.sheet_to_json(sheet, { header: 1 }) as unknown[][];
    return rows.some((r) => Array.isArray(r) && r.some((c) => String(c ?? "").trim() !== ""));
  });

  if (!firstNonEmpty) return [];
  const sheet = workbook.Sheets[firstNonEmpty];
  const rows = XLSX.utils.sheet_to_json(sheet, { header: 1, defval: "" }) as unknown[][];
  if (!rows.length) return [];

  const headers = rows[0].map(normalizeHeader);
  const out: Record<string, string>[] = [];

  for (let i = 1; i < rows.length; i += 1) {
    const source = rows[i];
    const target: Record<string, string> = {};

    for (let c = 0; c < headers.length; c += 1) {
      const header = headers[c];
      if (!header) continue;
      const raw = source[c];
      const val = String(raw ?? "").trim();
      if (val === "") continue;
      target[header] = header === "gender" ? normalizeGender(val) : val;
    }

    if (Object.keys(target).length > 0) out.push(target);
  }

  return out;
}
