type ActionItem = {
  label: string;
  onClick: () => void;
  tone?: "default" | "warn" | "danger";
  disabled?: boolean;
};

type ActionMenuProps = {
  label?: string;
  items: ActionItem[];
};

export function ActionMenu({ label = "Row actions", items }: ActionMenuProps) {
  function runAction(item: ActionItem, event: MouseEvent<HTMLButtonElement>) {
    item.onClick();
    const details = event.currentTarget.closest("details");
    details?.removeAttribute("open");
  }

  return (
    <details className="action-menu">
      <summary className="action-menu-trigger" aria-label={label}>⋯</summary>
      <div className="action-menu-list" role="menu" aria-label={label}>
        {items.map((item) => (
          <button
            key={item.label}
            type="button"
            role="menuitem"
            className={`action-menu-item action-menu-item-${item.tone ?? "default"}`}
            disabled={item.disabled}
            onClick={(e) => runAction(item, e)}
          >
            {item.label}
          </button>
        ))}
      </div>
    </details>
  );
}
import type { MouseEvent } from "react";
