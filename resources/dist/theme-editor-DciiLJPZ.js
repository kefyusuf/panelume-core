import { G as c, b as f, x as s, H as h, J as b, Q as n, X as m } from "./index-DyOU8Qgo.js";
var u = Object.defineProperty, g = Object.getOwnPropertyDescriptor, l = (t, r, i, e) => {
  for (var o = e > 1 ? void 0 : e ? g(r, i) : r, p = t.length - 1, d; p >= 0; p--)
    (d = t[p]) && (o = (e ? d(r, i, o) : d(o)) || o);
  return e && o && u(r, i, o), o;
};
let a = class extends c {
  constructor() {
    super(...arguments), this.api = new f(), this.themeId = 0, this._themes = [], this._theme = null, this._activeTab = "light", this._saving = !1, this._previewEl = "card";
  }
  async connectedCallback() {
    super.connectedCallback(), await this._loadThemes();
  }
  async _loadThemes() {
    const t = await this.api.fetchJson("/api/themes");
    if (t.data) {
      this._themes = t.data.data;
      const r = this._themes.find((i) => i.id === this.themeId) || this._themes.find((i) => i.is_active) || this._themes[0];
      r && this._selectTheme(r);
    }
  }
  _selectTheme(t) {
    this._theme = t, t && !t.config && (t.config = this._defaultConfig()), this._applyPreview(), this.requestUpdate();
  }
  _defaultConfig() {
    return {
      colors: { primary: "#3b82f6", primary_hover: "#2563eb", success: "#22c55e", warning: "#f59e0b", error: "#ef4444", text: "#1e293b", muted: "#94a3b8", border: "#e2e8f0", card_bg: "#ffffff", header_bg: "#f8fafc", badge_bg: "#e2e8f0", badge_color: "#475569" },
      colors_dark: { primary: "#60a5fa", primary_hover: "#3b82f6", success: "#4ade80", warning: "#fbbf24", error: "#f87171", text: "#f1f5f9", muted: "#64748b", border: "#334155", card_bg: "#1e293b", header_bg: "#0f172a", badge_bg: "#334155", badge_color: "#cbd5e1" },
      font: { family: "system-ui, sans-serif" },
      spacing: { radius: "6px", radius_lg: "8px", shadow_sm: "0 1px 3px rgba(0,0,0,0.08)", shadow_md: "0 4px 6px rgba(0,0,0,0.07)" },
      branding: { logo_url: null, favicon_url: null, app_name: "Panelume" }
    };
  }
  _updateColor(t, r, i) {
    this._theme && (this._theme = { ...this._theme, config: { ...this._theme.config, [t]: { ...this._theme.config[t], [r]: i } } }, this._applyPreview(), this.requestUpdate());
  }
  _updateConfig(t, r) {
    if (!this._theme) return;
    const i = JSON.parse(JSON.stringify(this._theme.config));
    let e = i;
    for (let o = 0; o < t.length - 1; o++) e = e[t[o]];
    e[t[t.length - 1]] = r, this._theme = { ...this._theme, config: i }, this._applyPreview(), this.requestUpdate();
  }
  _applyPreview() {
    if (!this._theme) return;
    const t = this._activeTab === "dark" && this._theme.config.colors_dark ? this._theme.config.colors_dark : this._theme.config.colors, r = document.documentElement, i = {
      primary: "--fp-primary-color",
      primary_hover: "--fp-primary-hover",
      success: "--fp-success-color",
      warning: "--fp-warning-color",
      error: "--fp-error-color",
      text: "--fp-text-color",
      muted: "--fp-muted-color",
      border: "--fp-border-color",
      card_bg: "--fp-card-bg",
      header_bg: "--fp-header-bg",
      badge_bg: "--fp-badge-bg",
      badge_color: "--fp-badge-color"
    };
    for (const [e, o] of Object.entries(i))
      t[e] && r.style.setProperty(o, t[e]);
    this._theme.config.font.family && r.style.setProperty("--fp-font-family", this._theme.config.font.family), this._theme.config.spacing.radius && r.style.setProperty("--fp-radius", this._theme.config.spacing.radius), this._theme.config.spacing.radius_lg && r.style.setProperty("--fp-radius-lg", this._theme.config.spacing.radius_lg);
  }
  async _save() {
    if (!this._theme) return;
    this._saving = !0;
    const t = this._theme.id ? "PUT" : "POST", r = this._theme.id ? `/api/themes/${this._theme.id}` : "/api/themes", i = { name: this._theme.name, config: this._theme.config, is_dark: this._theme.is_dark }, e = await this.api.fetchJson(r, { method: t, body: JSON.stringify(i) });
    this._saving = !1, e.data && (this._theme = e.data.data, this.dispatchEvent(new CustomEvent("theme-saved", { detail: { theme: this._theme }, bubbles: !0, composed: !0 })));
  }
  async _apply() {
    var r;
    if (!((r = this._theme) != null && r.id)) return;
    (await this.api.fetchJson(`/api/themes/${this._theme.id}/apply`, { method: "POST" })).data && this.dispatchEvent(new CustomEvent("theme-applied", { detail: { id: this._theme.id }, bubbles: !0, composed: !0 }));
  }
  _exportJson() {
    if (!this._theme) return;
    const t = new Blob([JSON.stringify(this._theme.config, null, 2)], { type: "application/json" }), r = URL.createObjectURL(t), i = document.createElement("a");
    i.href = r, i.download = `${this._theme.name || "theme"}.json`, i.click(), URL.revokeObjectURL(r);
  }
  _importJson() {
    const t = document.createElement("input");
    t.type = "file", t.accept = ".json", t.onchange = async () => {
      var i;
      const r = (i = t.files) == null ? void 0 : i[0];
      if (r)
        try {
          const e = await r.text(), o = JSON.parse(e);
          this._theme && (this._theme = { ...this._theme, config: o }, this._applyPreview(), this.requestUpdate());
        } catch {
          alert("Invalid JSON file");
        }
    }, t.click();
  }
  render() {
    var r, i;
    if (this._themes.length === 0 && !this._theme)
      return s`<div style="text-align:center;padding:40px;color:var(--fp-muted-color,#94a3b8);">No themes yet. Create one to get started.</div>`;
    const t = this._activeTab === "dark" && ((r = this._theme) != null && r.config.colors_dark) ? this._theme.config.colors_dark : ((i = this._theme) == null ? void 0 : i.config.colors) || {};
    return s`
            <div class="toolbar">
                <select class="theme-select" @change=${(e) => this._selectTheme(this._themes.find((o) => o.id === Number(e.target.value)) || null)}>
                    <option value="">-- Select theme --</option>
                    ${this._themes.map((e) => {
      var o;
      return s`<option value=${e.id} ?selected=${e.id === ((o = this._theme) == null ? void 0 : o.id)}>${e.name}${e.is_active ? " (active)" : ""}</option>`;
    })}
                </select>
                <button class="btn btn-primary" @click=${this._save} ?disabled=${this._saving}>${this._saving ? "Saving..." : "Save"}</button>
                <button class="btn btn-primary" @click=${this._apply}>Apply</button>
                <button class="btn btn-secondary" @click=${this._exportJson}>Export</button>
                <button class="btn btn-secondary" @click=${this._importJson}>Import</button>
            </div>

            ${this._theme ? s`
                <div class="field-group">
                    <label>Theme Name</label>
                    <input .value=${this._theme.name} @input=${(e) => {
      this._theme = { ...this._theme, name: e.target.value }, this.requestUpdate();
    }}>
                </div>

                <div class="editor-layout">
                    <div class="editor-panel">
                        <div class="tab-bar">
                            <button class="tab ${this._activeTab === "light" ? "active" : ""}" @click=${() => {
      this._activeTab = "light", this._applyPreview();
    }}>Light</button>
                            <button class="tab ${this._activeTab === "dark" ? "active" : ""}" @click=${() => {
      this._activeTab = "dark", this._applyPreview();
    }}>Dark</button>
                        </div>

                        <div class="color-grid">
                            ${Object.entries(t).map(([e, o]) => s`
                                <div class="color-item">
                                    <input type="color" .value=${String(o)} @input=${(p) => this._updateColor(this._activeTab === "dark" ? "colors_dark" : "colors", e, p.target.value)}>
                                    <label>${e.replace(/_/g, " ")}</label>
                                    <input type="text" .value=${String(o)} @input=${(p) => this._updateColor(this._activeTab === "dark" ? "colors_dark" : "colors", e, p.target.value)}>
                                </div>
                            `)}
                        </div>

                        <hr>

                        <div class="field-group">
                            <label>Font Family</label>
                            <select .value=${this._theme.config.font.family} @change=${(e) => this._updateConfig(["font", "family"], e.target.value)}>
                                <option value="system-ui, sans-serif">System UI</option>
                                <option value="Inter, system-ui, sans-serif">Inter</option>
                                <option value="Roboto, system-ui, sans-serif">Roboto</option>
                                <option value="'Segoe UI', system-ui, sans-serif">Segoe UI</option>
                            </select>
                        </div>

                        <div class="field-group">
                            <label>Border Radius</label>
                            <input type="text" .value=${this._theme.config.spacing.radius} @input=${(e) => this._updateConfig(["spacing", "radius"], e.target.value)}>
                        </div>

                        <div class="field-group">
                            <label>Border Radius (Large)</label>
                            <input type="text" .value=${this._theme.config.spacing.radius_lg} @input=${(e) => this._updateConfig(["spacing", "radius_lg"], e.target.value)}>
                        </div>

                        <hr>

                        <div class="field-group">
                            <label>App Name</label>
                            <input .value=${this._theme.config.branding.app_name} @input=${(e) => this._updateConfig(["branding", "app_name"], e.target.value)}>
                        </div>
                    </div>

                    <div>
                        <div class="preview-card" style="margin-bottom:16px;">
                            <div style="font-size:1.1rem;font-weight:600;margin-bottom:12px;color:var(--fp-text-color,#1e293b);">Preview</div>
                            <div style="display:flex;gap:8px;margin-bottom:16px;">
                                <button class="tab ${this._previewEl === "card" ? "active" : ""}" @click=${() => this._previewEl = "card"}>Card</button>
                                <button class="tab ${this._previewEl === "button" ? "active" : ""}" @click=${() => this._previewEl = "button"}>Button</button>
                                <button class="tab ${this._previewEl === "form" ? "active" : ""}" @click=${() => this._previewEl = "form"}>Form</button>
                            </div>

                            ${this._previewEl === "card" ? s`
                                <div class="preview-card">
                                    <div style="font-weight:600;margin-bottom:8px;">Sample Card</div>
                                    <div style="font-size:0.85rem;color:var(--fp-muted-color,#94a3b8);margin-bottom:12px;">This preview shows how cards will look.</div>
                                    <button class="preview-btn">Action</button>
                                </div>
                            ` : ""}

                            ${this._previewEl === "button" ? s`
                                <div style="display:flex;flex-direction:column;gap:12px;">
                                    <button class="preview-btn">Primary Button</button>
                                    <button class="preview-btn" style="background:var(--fp-success-color,#22c55e);">Success</button>
                                    <button class="preview-btn" style="background:var(--fp-error-color,#ef4444);">Danger</button>
                                    <button class="preview-btn" style="background:var(--fp-card-bg,#fff);color:var(--fp-text-color,#1e293b);border:1px solid var(--fp-border-color,#e2e8f0);">Secondary</button>
                                </div>
                            ` : ""}

                            ${this._previewEl === "form" ? s`
                                <div style="display:flex;flex-direction:column;gap:12px;">
                                    <input style="padding:8px 12px;border:1px solid var(--fp-border-color,#e2e8f0);border-radius:var(--fp-radius,6px);font-size:0.875rem;" placeholder="Text input" value="Sample">
                                    <select style="padding:8px 12px;border:1px solid var(--fp-border-color,#e2e8f0);border-radius:var(--fp-radius,6px);font-size:0.875rem;"><option>Option 1</option></select>
                                </div>
                            ` : ""}
                        </div>

                        <div class="preview-card">
                            <div style="font-size:0.85rem;color:var(--fp-muted-color,#94a3b8);">
                                ${Object.keys(t).length} colors · ${this._theme.config.font.family} · ${this._theme.config.spacing.radius} radius
                            </div>
                        </div>
                    </div>
                </div>
            ` : ""}
        `;
  }
};
a.styles = h`
        :host { display: block; font-family: var(--fp-font-family, system-ui, sans-serif); color: var(--fp-text-color, #1e293b); }
        .toolbar { display: flex; gap: 8px; margin-bottom: 16px; flex-wrap: wrap; }
        .editor-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        @media (max-width: 900px) { .editor-layout { grid-template-columns: 1fr; } }
        .editor-panel { background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius-lg, 8px); padding: 20px; }
        .color-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .color-item { display: flex; align-items: center; gap: 8px; }
        .color-item label { flex: 1; font-size: 0.8rem; color: var(--fp-muted-color, #94a3b8); text-transform: capitalize; }
        .color-item input[type="color"] { width: 40px; height: 40px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 6px; cursor: pointer; padding: 0; }
        .color-item input[type="text"] { width: 100px; padding: 4px 8px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; font-size: 0.8rem; font-family: monospace; }
        .tab-bar { display: flex; gap: 8px; margin-bottom: 16px; }
        .tab { padding: 6px 16px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 6px; cursor: pointer; font-size: 0.85rem; background: transparent; color: var(--fp-muted-color, #94a3b8); }
        .tab.active { background: var(--fp-primary-color, #3b82f6); color: #fff; border-color: var(--fp-primary-color, #3b82f6); }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; cursor: pointer; font-size: 0.85rem; white-space: nowrap; }
        .btn-primary { background: var(--fp-primary-color, #3b82f6); color: #fff; }
        .btn-primary:hover { background: var(--fp-primary-hover, #2563eb); }
        .btn-secondary { background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); color: var(--fp-text-color, #1e293b); }
        .btn-secondary:hover { background: var(--fp-header-bg, #f8fafc); }
        .preview-card { padding: 20px; border-radius: var(--fp-radius-lg, 8px); background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); box-shadow: var(--fp-shadow-sm, 0 1px 3px rgba(0,0,0,0.08)); }
        .preview-btn { padding: 10px 20px; border: none; border-radius: var(--fp-radius, 6px); background: var(--fp-primary-color, #3b82f6); color: #fff; cursor: pointer; font-size: 0.9rem; }
        .theme-select { padding: 6px 10px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); font-size: 0.85rem; flex: 1; }
        .field-group { margin-bottom: 12px; }
        .field-group label { display: block; font-size: 0.8rem; color: var(--fp-muted-color, #94a3b8); margin-bottom: 4px; text-transform: capitalize; }
        .field-group input, .field-group select { width: 100%; padding: 6px 10px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); font-size: 0.85rem; box-sizing: border-box; }
        hr { margin: 16px 0; border: none; border-top: 1px solid var(--fp-border-color, #e2e8f0); }
    `;
l([
  b({ type: Number, attribute: "theme-id" })
], a.prototype, "themeId", 2);
l([
  n()
], a.prototype, "_themes", 2);
l([
  n()
], a.prototype, "_theme", 2);
l([
  n()
], a.prototype, "_activeTab", 2);
l([
  n()
], a.prototype, "_saving", 2);
l([
  n()
], a.prototype, "_previewEl", 2);
a = l([
  m("fp-theme-editor")
], a);
export {
  a as ThemeEditor
};
