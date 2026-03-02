export function toProperCase(value: string | null | undefined): string {
  const input = String(value ?? "").trim();
  if (!input) return "";
  return input
    .toLowerCase()
    .replace(/\b([a-z])/g, (m) => m.toUpperCase());
}
