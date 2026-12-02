import { G as b, A as c, x as n, y as f, z as u, H as _, J as l, Q as h, E as x, X as g } from "./index-DyOU8Qgo.js";
import { Sortable as y } from "./sortable.esm-_q_rP9Ug.js";
var v = Object.defineProperty, I = Object.getOwnPropertyDescriptor, a = (e, s, t, r) => {
  for (var i = r > 1 ? void 0 : r ? I(s, t) : s, d = e.length - 1, p; d >= 0; d--)
    (p = e[d]) && (i = (r ? p(s, t, i) : p(i)) || i);
  return r && i && v(s, t, i), i;
};
let o = class extends b {
  constructor() {
    super(...arguments), this.name = "", this.value = [], this.blocks = [], this.subFields = [], this.minItems = 0, this.maxItems = 0, this.blockPickerLabel = "Add Block", this.presets = [], this._items = [], this._selectedIndex = -1, this._sortable = null;
  }
  willUpdate(e) {
    e.has("value") && this._syncItems();
  }
  firstUpdated() {
    this._initSortable();
  }
  updated() {
    this._reinitSortable();
  }
  disconnectedCallback() {
    super.disconnectedCallback(), this._destroySortable();
  }
  _syncItems() {
    const e = this.value ?? [];
    this._items = e.map((s) => {
      const t = s;
      return { type: String(t._blockType ?? ""), data: { ...t } };
    });
  }
  _initSortable() {
    this._destroySortable();
    const e = this._itemsContainer;
    e && (this._sortable = new y(e, {
      handle: ".drag-handle",
      animation: 200,
      ghostClass: "sortable-ghost",
      chosenClass: "sortable-chosen",
      onEnd: (s) => {
        if (s.oldIndex === void 0 || s.newIndex === void 0) return;
        const t = [...this._items], [r] = t.splice(s.oldIndex, 1);
        t.splice(s.newIndex, 0, r), this._items = t, this._emit();
      }
    }));
  }
  _reinitSortable() {
    this._sortable || this._initSortable();
  }
  _destroySortable() {
    this._sortable && (this._sortable.destroy(), this._sortable = null);
  }
  _getBlockSchema(e) {
    return this.blocks.find((s) => s.name === e);
  }
  getValue() {
    return this._collectItems();
  }
  _collectItems() {
    var t;
    const e = (t = this.shadowRoot) == null ? void 0 : t.querySelectorAll("fp-form-renderer");
    if (!e) return this._items.map((r) => ({ ...r.data, _blockType: r.type }));
    const s = [];
    return this._items.forEach((r, i) => {
      const d = e[i], p = d ? d.getValues() : r.data;
      s.push({ ...p, _blockType: r.type });
    }), s;
  }
  _emit() {
    this.dispatchEvent(new CustomEvent("input", {
      bubbles: !0,
      composed: !0,
      detail: { name: this.name, value: this._collectItems() }
    }));
  }
  _addBlock(e) {
    this.maxItems > 0 && this._items.length >= this.maxItems || (this._items = [...this._items, { type: e, data: {} }], this._selectedIndex = this._items.length - 1, this._emit(), this.requestUpdate());
  }
  _insertPreset(e) {
    this.maxItems > 0 && this._items.length >= this.maxItems || (this._items = [...this._items, {
      type: e.type,
      data: { ...e.defaults ?? {} }
    }], this._selectedIndex = this._items.length - 1, this._emit(), this.requestUpdate());
  }
  _removeItem(e) {
    this.minItems > 0 && this._items.length <= this.minItems || (this._items = this._items.filter((s, t) => t !== e), this._selectedIndex === e ? this._selectedIndex = -1 : this._selectedIndex > e && this._selectedIndex--, this._emit(), this.requestUpdate());
  }
  _selectItem(e) {
    this._selectedIndex = this._selectedIndex === e ? -1 : e;
  }
  _onItemInput(e, s) {
    e.stopPropagation(), this._emit();
  }
  render() {
    const e = this.maxItems === 0 || this._items.length < this.maxItems, s = this.minItems === 0 || this._items.length > this.minItems;
    return n`
            <div>
                ${this._items.length === 0 ? n`
                    <div class="empty-state">
                        No blocks yet. Click a block type below to add.
                    </div>
                ` : n`
                    <div class="items">
                        ${f(this._items, (t, r) => `block-${r}`, (t, r) => {
      const i = this._getBlockSchema(t.type), d = (i == null ? void 0 : i.label) ?? t.type, p = (i == null ? void 0 : i.subFields) ?? this.subFields;
      return n`
                                <div class=${u({
        item: !0,
        selected: this._selectedIndex === r
      })}>
                                    <div class="item-header" @click=${() => this._selectItem(r)}>
                                        <div class="item-title">
                                            <span class="drag-handle">&#x2630;</span>
                                            <span class="block-badge">${d}</span>
                                            <span>Block ${r + 1}</span>
                                        </div>
                                        ${s ? n`
                                            <button type="button" class="btn-remove"
                                                @click=${(m) => {
        m.stopPropagation(), this._removeItem(r);
      }}
                                                title="Remove block">&times;</button>
                                        ` : c}
                                    </div>
                                    <fp-form-renderer .rendererPlugins=${this.rendererPlugins}
                                        .schema=${{ schemaVersion: "1.0", resource: "", fields: p }}
                                        .data=${t.data}
                                        @input=${(m) => this._onItemInput(m, r)}>
                                    </fp-form-renderer>
                                </div>
                            `;
    })}
                    </div>
                `}
                ${e && this.presets.length > 0 ? n`
                    <div class="block-picker-bar" data-fp-builder-presets style="margin-top:8px;">
                        <span style="font-size:0.75rem;color:var(--fp-muted-color,#94a3b8);margin-right:8px;">Presets</span>
                        ${this.presets.map((t) => n`
                            <button type="button" class="block-picker-btn"
                                @click=${() => this._insertPreset(t)}
                                title=${t.label}>
                                + ${t.label}
                            </button>
                        `)}
                    </div>
                ` : ""}
                ${e && this.blocks.length > 0 ? n`
                    <div class="block-picker-bar">
                        ${this.blocks.map((t) => n`
                            <button type="button" class="block-picker-btn"
                                @click=${() => this._addBlock(t.name)}
                                title=${t.label}>
                                ${t.icon ? n`<span>${t.icon}</span>` : c}
                                + ${t.label}
                            </button>
                        `)}
                    </div>
                ` : c}
                ${this.minItems > 0 || this.maxItems > 0 ? n`
                    <div class="hint-text">
                        ${this._items.length}
                        ${this.minItems > 0 ? ` / min: ${this.minItems}` : ""}
                        ${this.maxItems > 0 ? ` / max: ${this.maxItems}` : ""}
                        blocks
                    </div>
                ` : c}
            </div>
        `;
  }
};
o.styles = _`
        :host {
            display: block;
            font-family: inherit;
        }
        .layout {
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }
        .canvas {
            flex: 1;
            min-width: 0;
        }
        .items {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .item {
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            background: var(--fp-card-bg, #fff);
            padding: 12px;
            transition: border-color 0.15s;
        }
        .item:hover {
            border-color: var(--fp-primary-color, #3b82f6);
        }
        .item.selected {
            border-color: var(--fp-primary-color, #3b82f6);
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2);
        }
        .item-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
            cursor: pointer;
        }
        .item-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--fp-text-color, #1e293b);
        }
        .drag-handle {
            cursor: grab;
            color: var(--fp-muted-color, #94a3b8);
            user-select: none;
            font-size: 1rem;
        }
        .drag-handle:active {
            cursor: grabbing;
        }
        .block-badge {
            font-size: 0.7rem;
            padding: 2px 6px;
            border-radius: 4px;
            background: var(--fp-primary-color, #3b82f6);
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .btn-remove {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--fp-error-color, #ef4444);
            font-size: 1.2rem;
            padding: 2px 6px;
            border-radius: 4px;
            transition: background 0.1s;
            line-height: 1;
        }
        .btn-remove:hover {
            background: #fef2f2;
        }
        .block-picker-bar {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 8px;
        }
        .block-picker-btn {
            padding: 8px 14px;
            background: var(--fp-card-bg, #fff);
            border: 1px dashed var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            cursor: pointer;
            font-size: 0.85rem;
            color: var(--fp-text-color, #1e293b);
            transition: border-color 0.15s, background 0.15s;
            font-family: inherit;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .block-picker-btn:hover {
            border-color: var(--fp-primary-color, #3b82f6);
            background: #f8faff;
        }
        .block-picker-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .empty-state {
            padding: 24px;
            text-align: center;
            color: var(--fp-muted-color, #94a3b8);
            font-size: 0.85rem;
            border: 1px dashed var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
        }
        .hint-text {
            font-size: 0.75rem;
            color: var(--fp-muted-color, #94a3b8);
            margin-top: 6px;
        }
        .sortable-ghost {
            opacity: 0.4;
            border: 2px dashed var(--fp-primary-color, #3b82f6);
        }
        .sortable-chosen {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
    `;
a([
  l({ attribute: !1 })
], o.prototype, "rendererPlugins", 2);
a([
  l({ type: String })
], o.prototype, "name", 2);
a([
  l({ type: Array })
], o.prototype, "value", 2);
a([
  l({ type: Array })
], o.prototype, "blocks", 2);
a([
  l({ type: Array })
], o.prototype, "subFields", 2);
a([
  l({ type: Number })
], o.prototype, "minItems", 2);
a([
  l({ type: Number })
], o.prototype, "maxItems", 2);
a([
  l({ type: String })
], o.prototype, "blockPickerLabel", 2);
a([
  l({ type: Array })
], o.prototype, "presets", 2);
a([
  h()
], o.prototype, "_items", 2);
a([
  h()
], o.prototype, "_selectedIndex", 2);
a([
  x(".items")
], o.prototype, "_itemsContainer", 2);
o = a([
  g("fp-form-builder")
], o);
export {
  o as FormBuilder
};
