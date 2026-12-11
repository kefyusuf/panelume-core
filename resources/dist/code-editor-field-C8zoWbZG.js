import { G as m, x as c, H as b, J as a, X as f } from "./index-DyOU8Qgo.js";
var g = Object.defineProperty, v = Object.getOwnPropertyDescriptor, t = (o, i, s, n) => {
  for (var r = n > 1 ? void 0 : n ? v(i, s) : i, l = o.length - 1, d; l >= 0; l--)
    (d = o[l]) && (r = (n ? d(i, s, r) : d(r)) || r);
  return n && r && g(i, s, r), r;
};
let e = class extends m {
  constructor() {
    super(...arguments), this.name = "", this.value = "", this.language = "plaintext", this.theme = "light", this.minLines = 5, this.maxLines = 30, this.disabled = !1, this.required = !1, this.field = null;
  }
  getValue() {
    return this.value;
  }
  _onInput(o) {
    this.value = o.target.value;
    const i = { name: this.name, value: this.value };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: i })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: i }));
  }
  render() {
    var l, d, p, h, u;
    const o = ((l = this.field) == null ? void 0 : l.language) ?? this.language, i = ((d = this.field) == null ? void 0 : d.theme) ?? this.theme, s = ((p = this.field) == null ? void 0 : p.minLines) ?? this.minLines, n = ((h = this.field) == null ? void 0 : h.maxLines) ?? this.maxLines, r = Math.max(s, Math.min(n, (this.value || "").split(`
`).length)) * 18 + 24;
    return c`
            <div class=${`code-editor ${i}`}>
                <div class="header">
                    <span>${o}</span>
                </div>
                <textarea name=${this.name} aria-label=${((u = this.field) == null ? void 0 : u.label) ?? this.name}
                    .value=${this.value}
                    style="min-height:${s * 18}px; height:${r}px;"
                    spellcheck="false"
                    ?disabled=${this.disabled}
                    ?required=${this.required}
                    @input=${this._onInput}></textarea>
            </div>
        `;
  }
};
e.styles = b`
        :host { display: block; font-family: inherit; }
        .code-editor { border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); overflow: hidden; }
        .code-editor.dark { background: #1e293b; color: #e2e8f0; }
        .header { display: flex; align-items: center; gap: 8px; padding: 6px 8px; border-bottom: 1px solid var(--fp-border-color, #e2e8f0); background: #fafafa; font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); }
        .code-editor.dark .header { background: #0f172a; border-bottom-color: #334155; }
        textarea { width: 100%; border: none; outline: none; padding: 12px; font-family: 'Menlo', 'Consolas', monospace; font-size: 0.85rem; resize: vertical; box-sizing: border-box; background: transparent; color: inherit; }
    `;
t([
  a({ type: String })
], e.prototype, "name", 2);
t([
  a({ type: String })
], e.prototype, "value", 2);
t([
  a({ type: String })
], e.prototype, "language", 2);
t([
  a({ type: String })
], e.prototype, "theme", 2);
t([
  a({ type: Number })
], e.prototype, "minLines", 2);
t([
  a({ type: Number })
], e.prototype, "maxLines", 2);
t([
  a({ type: Boolean })
], e.prototype, "disabled", 2);
t([
  a({ type: Boolean })
], e.prototype, "required", 2);
t([
  a({ type: Object })
], e.prototype, "field", 2);
e = t([
  f("fp-code-editor-field")
], e);
export {
  e as CodeEditorField
};
