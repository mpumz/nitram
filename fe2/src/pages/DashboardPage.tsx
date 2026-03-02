import { useQuery } from "@tanstack/react-query";
import { dashboardCounts } from "../lib/api";

export function DashboardPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["dashboard-counts"],
    queryFn: dashboardCounts,
  });

  if (isLoading) return <p>Loading dashboard...</p>;

  return (
    <section>
      <h1>Dashboard</h1>
      <div className="cards">
        <article className="card"><h3>Male Warvets</h3><p>{data?.male ?? 0}</p></article>
        <article className="card"><h3>Female Warvets</h3><p>{data?.female ?? 0}</p></article>
        <article className="card"><h3>Beneficiaries</h3><p>{data?.beneficiaries ?? 0}</p></article>
        <article className="card"><h3>Deceased</h3><p>{data?.deceased ?? 0}</p></article>
        <article className="card"><h3>Users</h3><p>{data?.users ?? 0}</p></article>
      </div>
    </section>
  );
}
