import { G as h, b as f, x as l, H as u, J as a, Q as n, X as b } from "./index-DyOU8Qgo.js";
var g = Object.defineProperty, m = Object.getOwnPropertyDescriptor, r = (i, o, e, p) => {
  for (var s = p > 1 ? void 0 : p ? m(o, e) : o, d = i.length - 1, c; d >= 0; d--)
    (c = i[d]) && (s = (p ? c(o, e, s) : c(s)) || s);
  return p && s && g(o, e, s), s;
};
let t = class extends h {
  constructor() {
    super(...arguments), this.api = new f(), this.field = "", this.label = "", this.value = "", this.context = "", this.loading = !1, this._result = "", this._error = "", this._generating = !1, this._showCustom = !1, this._customPrompt = "";
  }
  render() {
    return l`
            <div style="position:relative;display:inline-block;">
                <button class="ai-btn ${this._generating ? "generating" : ""} ${this._error ? "error" : ""}"
                    @click=${this._toggleDropdown}
                    title="Generate with AI">
                    ✨ AI
                </button>
                ${this._showCustom ? l`
                    <div class="ai-dropdown">
                        <div style="font-size:0.75rem;font-weight:600;color:var(--fp-muted-color,#94a3b8);margin-bottom:6px;">Generate with AI</div>
                        <input type="text" .value=${this._customPrompt}
                            placeholder="Describe what to generate..."
                            @input=${(i) => this._customPrompt = i.target.value}
                            style="width:100%;padding:4px 8px;border:1px solid var(--fp-border-color,#e2e8f0);border-radius:4px;font-size:0.8rem;box-sizing:border-box;margin-bottom:6px;">
                        <div style="display:flex;gap:4px;">
                            <button class="ai-option" style="background:var(--fp-primary-color,#3b82f6);color:#fff;text-align:center;"
                                @click=${this._generate} ?disabled=${this._generating}>
                                ${this._generating ? "Generating..." : "Generate"}
                            </button>
                            <button class="ai-option" @click=${this._close}>Cancel</button>
                        </div>
                        ${this._result ? l`<div class="ai-result">✓ Generated</div>` : ""}
                        ${this._error ? l`<div class="ai-error">${this._error}</div>` : ""}
                    </div>
                ` : ""}
            </div>
        `;
  }
  _toggleDropdown() {
    this._showCustom = !this._showCustom, this._showCustom && !this._customPrompt && (this._customPrompt = `Generate content for ${this.label}`), this._error = "", this._result = "";
  }
  _close() {
    this._showCustom = !1, this._customPrompt = "";
  }
  async _generate() {
    var i;
    this._generating = !0, this._error = "", this._result = "";
    try {
      const o = { prompt: this._customPrompt, context: this.context }, e = await this.api.fetchJson("/api/ai/custom", {
        method: "POST",
        body: JSON.stringify(o)
      });
      if (e.error) {
        this._error = e.error.message || "AI request failed";
        return;
      }
      (i = e.data) != null && i.content && (this._result = e.data.content, this.dispatchEvent(new CustomEvent("ai-result", {
        detail: { field: this.field, content: e.data.content },
        bubbles: !0,
        composed: !0
      })));
    } catch (o) {
      this._error = o.message || "Request failed";
    } finally {
      this._generating = !1;
    }
  }
};
t.styles = u`
        :host { display: inline-block; }
        .ai-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 4px;
            background: var(--fp-card-bg, #fff);
            color: var(--fp-muted-color, #94a3b8);
            cursor: pointer;
            font-size: 0.7rem;
            transition: all 0.15s;
            white-space: nowrap;
        }
        .ai-btn:hover { color: var(--fp-primary-color, #3b82f6); border-color: var(--fp-primary-color, #3b82f6); }
        .ai-btn.generating { opacity: 0.6; pointer-events: none; }
        .ai-btn.error { color: var(--fp-error-color, #ef4444); border-color: var(--fp-error-color, #ef4444); }
        .ai-dropdown {
            position: absolute;
            right: 0;
            top: 100%;
            background: var(--fp-card-bg, #fff);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            box-shadow: var(--fp-shadow-md, 0 4px 6px rgba(0,0,0,0.07));
            z-index: 50;
            min-width: 200px;
            padding: 8px;
            margin-top: 4px;
        }
        .ai-option {
            display: block;
            width: 100%;
            padding: 6px 10px;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 0.8rem;
            text-align: left;
            border-radius: 4px;
            color: var(--fp-text-color, #1e293b);
        }
        .ai-option:hover { background: var(--fp-header-bg, #f8fafc); }
        .ai-result { font-size: 0.75rem; color: var(--fp-success-color, #22c55e); padding: 2px 0; }
        .ai-error { font-size: 0.75rem; color: var(--fp-error-color, #ef4444); padding: 2px 0; }
    `;
r([
  a({ type: String })
], t.prototype, "field", 2);
r([
  a({ type: String })
], t.prototype, "label", 2);
r([
  a({ type: String })
], t.prototype, "value", 2);
r([
  a({ type: String })
], t.prototype, "context", 2);
r([
  a({ type: Boolean })
], t.prototype, "loading", 2);
r([
  n()
], t.prototype, "_result", 2);
r([
  n()
], t.prototype, "_error", 2);
r([
  n()
], t.prototype, "_generating", 2);
r([
  n()
], t.prototype, "_showCustom", 2);
r([
  n()
], t.prototype, "_customPrompt", 2);
t = r([
  b("fp-ai-assistant")
], t);
export {
  t as AiAssistant
};
