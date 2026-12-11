import { G as h, A as p, x as d, y as c, H as b, J as n, Q as f, E as u, X as _ } from "./index-DyOU8Qgo.js";
import { Sortable as v } from "./sortable.esm-_q_rP9Ug.js";
var g = Object.defineProperty, x = Object.getOwnPropertyDescriptor, a = (e, t, s, r) => {
  for (var o = r > 1 ? void 0 : r ? x(t, s) : t, m = e.length - 1, l; m >= 0; m--)
    (l = e[m]) && (o = (r ? l(t, s, o) : l(o)) || o);
  return r && o && g(t, s, o), o;
};
let i = class extends h {
  constructor() {
    super(...arguments), this.name = "", this.value = [], this.subFields = [], this.minItems = 0, this.maxItems = 0, this.addLabel = "Add Item", this.defaultItems = 0, this._items = [], this._sortable = null;
  }
  willUpdate(e) {
    e.has("value") && this._syncItems();
  }
  firstUpdated() {
    this._initSortable(), this._items.length === 0 && this.defaultItems > 0 && this._ensureDefaultItems();
  }
  updated() {
    this._reinitSortable();
  }
  disconnectedCallback() {
    super.disconnectedCallback(), this._destroySortable();
  }
  _syncItems() {
    const e = this.value ?? [];
    this._items = e.map((t) => ({ ...t }));
  }
  _ensureDefaultItems() {
    for (; this._items.length < this.defaultItems; )
      this._items = [...this._items, {}];
    this._emit(), this.requestUpdate();
  }
  _initSortable() {
    this._destroySortable();
    const e = this._itemsContainer;
    e && (this._sortable = new v(e, {
      handle: ".drag-handle",
      animation: 200,
      ghostClass: "sortable-ghost",
      chosenClass: "sortable-chosen",
      onEnd: (t) => {
        if (t.oldIndex === void 0 || t.newIndex === void 0) return;
        const s = [...this._items], [r] = s.splice(t.oldIndex, 1);
        s.splice(t.newIndex, 0, r), this._items = s, this._emit();
      }
    }));
  }
  _reinitSortable() {
    this._sortable || this._initSortable();
  }
  _destroySortable() {
    this._sortable && (this._sortable.destroy(), this._sortable = null);
  }
  getValue() {
    return this._collectItems();
  }
  _collectItems() {
    var s;
    const e = (s = this.shadowRoot) == null ? void 0 : s.querySelectorAll("fp-form-renderer");
    if (!e) return this._items;
    const t = [];
    return e.forEach((r) => {
      const o = r;
      t.push(o.getValues());
    }), t;
  }
  _emit() {
    this.dispatchEvent(new CustomEvent("input", {
      bubbles: !0,
      composed: !0,
      detail: { name: this.name, value: this._collectItems() }
    }));
  }
  _addItem() {
    this.maxItems > 0 && this._items.length >= this.maxItems || (this._items = [...this._items, {}], this._emit(), this.requestUpdate());
  }
  _removeItem(e) {
    this.minItems > 0 && this._items.length <= this.minItems || (this._items = this._items.filter((t, s) => s !== e), this._emit(), this.requestUpdate());
  }
  _onItemInput(e, t) {
    e.stopPropagation(), this._emit();
  }
  render() {
    const e = this.maxItems === 0 || this._items.length < this.maxItems, t = this.minItems === 0 || this._items.length > this.minItems;
    return d`
            <div>
                ${this._items.length === 0 ? d`
                    <div class="empty-state">No items yet</div>
                ` : d`
                    <div class="items">
                        ${c(this._items, (s, r) => `item-${r}`, (s, r) => d`
                            <div class="item">
                                <div class="item-header">
                                    <div class="item-title">
                                        <span class="drag-handle">&#x2630;</span>
                                        <span>Item ${r + 1}</span>
                                    </div>
                                    ${t ? d`
                                        <button type="button" class="btn-remove"
                                            @click=${() => this._removeItem(r)}
                                            title="Remove item">&times;</button>
                                    ` : p}
                                </div>
                                <fp-form-renderer .rendererPlugins=${this.rendererPlugins}
                                    .schema=${{ schemaVersion: "1.0", resource: "", fields: this.subFields }}
                                    .data=${s}
                                    @input=${(o) => this._onItemInput(o, r)}>
                                </fp-form-renderer>
                            </div>
                        `)}
                    </div>
                `}
                ${e ? d`
                    <button type="button" class="btn-add" @click=${this._addItem}>
                        + ${this.addLabel}
                    </button>
                ` : p}
                ${this.minItems > 0 || this.maxItems > 0 ? d`
                    <div class="hint-text">
                        ${this._items.length}
                        ${this.minItems > 0 ? ` / min: ${this.minItems}` : ""}
                        ${this.maxItems > 0 ? ` / max: ${this.maxItems}` : ""}
                        items
                    </div>
                ` : p}
            </div>
        `;
  }
};
i.styles = b`
        :host {
            display: block;
            font-family: inherit;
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
            position: relative;
            transition: border-color 0.15s;
        }
        .item:hover {
            border-color: var(--fp-primary-color, #3b82f6);
        }
        .item-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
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
        .btn-add {
            margin-top: 8px;
            padding: 8px 16px;
            background: var(--fp-card-bg, #fff);
            border: 1px dashed var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            color: var(--fp-primary-color, #3b82f6);
            font-size: 0.85rem;
            cursor: pointer;
            transition: border-color 0.15s, background 0.15s;
            font-family: inherit;
            width: 100%;
            text-align: center;
        }
        .btn-add:hover {
            border-color: var(--fp-primary-color, #3b82f6);
            background: #f8faff;
        }
        .btn-add:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .empty-state {
            padding: 16px;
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
  n({ attribute: !1 })
], i.prototype, "rendererPlugins", 2);
a([
  n({ type: String })
], i.prototype, "name", 2);
a([
  n({ type: Array })
], i.prototype, "value", 2);
a([
  n({ type: Array })
], i.prototype, "subFields", 2);
a([
  n({ type: Number })
], i.prototype, "minItems", 2);
a([
  n({ type: Number })
], i.prototype, "maxItems", 2);
a([
  n({ type: String })
], i.prototype, "addLabel", 2);
a([
  n({ type: Number })
], i.prototype, "defaultItems", 2);
a([
  f()
], i.prototype, "_items", 2);
a([
  u(".items")
], i.prototype, "_itemsContainer", 2);
i = a([
  _("fp-repeater")
], i);
export {
  i as Repeater
};
