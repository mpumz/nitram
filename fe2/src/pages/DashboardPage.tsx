import { useQuery } from "@tanstack/react-query";
import { dashboardCounts } from "../lib/api";

export function DashboardPage() {
  const { data, isLoading } = useQuery({
    queryKey: ["dashboard-counts"],
    queryFn: dashboardCounts,
  });

  const male = data?.male ?? 0;
  const female = data?.female ?? 0;
  const beneficiaries = data?.beneficiaries ?? 0;
  const deceased = data?.deceased ?? 0;
  const users = data?.users ?? 0;
  const stats = [
    { label: "Male Warvets", value: male },
    { label: "Female Warvets", value: female },
    { label: "Beneficiaries", value: beneficiaries },
    { label: "Deceased", value: deceased },
    { label: "Users", value: users },
  ];
  const maxStat = Math.max(1, ...stats.map((s) => s.value));
  const genderTotal = Math.max(1, male + female);
  const malePct = Math.round((male / genderTotal) * 100);
  const femalePct = 100 - malePct;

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
          <article className="card card-male"><h3><span className="card-icon">♂</span>Male Warvets</h3><p>{data?.male ?? 0}</p></article>
          <article className="card card-female"><h3><span className="card-icon">♀</span>Female Warvets</h3><p>{data?.female ?? 0}</p></article>
          <article className="card card-beneficiaries"><h3><span className="card-icon">◎</span>Beneficiaries</h3><p>{data?.beneficiaries ?? 0}</p></article>
          <article className="card card-deceased"><h3><span className="card-icon">✚</span>Deceased</h3><p>{data?.deceased ?? 0}</p></article>
          <article className="card card-users"><h3><span className="card-icon">⌘</span>Users</h3><p>{data?.users ?? 0}</p></article>
        </div>
      )}
      {!isLoading ? (
        <div className="insights-grid">
          <article className="insight">
            <h3>Volume Trend Snapshot</h3>
            <p className="insight-sub">Relative scale by category</p>
            <div className="trend-list">
              {stats.map((s) => (
                <div className="trend-row" key={s.label}>
                  <span>{s.label}</span>
                  <div className="trend-meter">
                    <div style={{ width: `${Math.max(6, Math.round((s.value / maxStat) * 100))}%` }} />
                  </div>
                  <strong>{s.value}</strong>
                </div>
              ))}
            </div>
          </article>
          <article className="insight">
            <h3>Gender Mix</h3>
            <p className="insight-sub">Male vs female warvets</p>
            <div className="mix-pill">
              <div className="mix-male" style={{ width: `${malePct}%` }} />
              <div className="mix-female" style={{ width: `${femalePct}%` }} />
            </div>
            <div className="mix-legend">
              <span><i className="dot dot-male" /> Male {malePct}%</span>
              <span><i className="dot dot-female" /> Female {femalePct}%</span>
            </div>
          </article>
        </div>
      ) : null}
    </section>
  );
}
