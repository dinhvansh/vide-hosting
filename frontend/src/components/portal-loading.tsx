"use client";

import { useI18n } from "@/lib/i18n";

export function PortalLoading({ variant = "dashboard" }: { variant?: "dashboard" | "detail" | "account" }) {
  const { t } = useI18n();

  return (
    <main className={`portal-loading portal-loading-${variant}`} role="status" aria-live="polite" aria-busy="true">
      <span className="portal-loading-label">{t("Đang tải Vive Host…")}</span>
      <div className="portal-loading-frame" aria-hidden="true">
        <div className="portal-loading-bar portal-skeleton" />
        <div className="portal-loading-hero portal-skeleton" />
        <div className="portal-loading-grid">
          <div className="portal-skeleton" />
          <div className="portal-skeleton" />
          <div className="portal-skeleton" />
        </div>
        <div className="portal-loading-panel portal-skeleton" />
      </div>
    </main>
  );
}
