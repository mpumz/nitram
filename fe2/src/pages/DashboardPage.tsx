import { useQuery } from "@tanstack/react-query";
import { dashboardCounts } from "../lib/api";

export function DashboardPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["dashboard-counts"],
    queryFn: dashboardCounts,
  });

  return (
    <section>
      <div className="section-head">
        <h1>Dashboard</h1>
        <p>Current operational snapshot for warvets, beneficiaries, and users.</p>
      </div>
      {isLoading ? (
        <div className="cards">
          {Array.from({ length: 5 }).map((_, i) => (
            <article className="card" key={i}>
              <div className="skeleton-line skeleton-title" />
              <div className="skeleton-line skeleton-value" />
            </article>
          ))}
        </div>
      ) : (
        <div className="cards">
          <article className="card"><h3><span className="card-icon">♂</span>Male Warvets</h3><p>{data?.male ?? 0}</p></article>
          <article className="card"><h3><span className="card-icon">♀</span>Female Warvets</h3><p>{data?.female ?? 0}</p></article>
          <article className="card"><h3><span className="card-icon">◎</span>Beneficiaries</h3><p>{data?.beneficiaries ?? 0}</p></article>
          <article className="card"><h3><span className="card-icon">✚</span>Deceased</h3><p>{data?.deceased ?? 0}</p></article>
          <article className="card"><h3><span className="card-icon">⌘</span>Users</h3><p>{data?.users ?? 0}</p></article>
        </div>
      )}
    </section>
  );
}
