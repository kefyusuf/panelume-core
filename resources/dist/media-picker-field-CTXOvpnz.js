import { G as _, V as u, A as c, x as d, H as f, J as n, Q as p, X as m } from "./index-DyOU8Qgo.js";
var g = Object.defineProperty, v = Object.getOwnPropertyDescriptor, o = (t, e, r, i) => {
  for (var a = i > 1 ? void 0 : i ? v(e, r) : e, l = t.length - 1, h; l >= 0; l--)
    (h = t[l]) && (a = (i ? h(e, r, a) : h(a)) || a);
  return i && a && g(e, r, a), a;
};
function y(t) {
  if (!t || typeof t != "object") return null;
  const e = t;
  if (typeof e.name != "string" || typeof e.url != "string") return null;
  const r = e.thumbUrl ?? e.thumb_url;
  return {
    name: e.name,
    url: e.url,
    ...typeof e.id == "number" ? { id: e.id } : {},
    ...typeof r == "string" ? { thumbUrl: r } : {},
    ...typeof e.size == "number" ? { size: e.size } : {},
    ...typeof e.type == "string" ? { type: e.type } : {},
    ...typeof e.order == "number" ? { order: e.order } : {}
  };
}
let s = class extends _ {
  constructor() {
    super(...arguments), this.name = "", this.value = [], this.collection = "", this.conversionThumb = "", this.disk = "", this.uploadUrl = u("/api/upload"), this.deleteUrl = u("/api/media/"), this.libraryUrl = u("/api/media"), this.resource = "", this.modelId = 0, this.multiple = !0, this.enableConversions = !0, this.disabled = !1, this.required = !1, this.field = null, this._media = [], this._dragover = !1, this._busy = "", this._error = "", this._library = [], this._libraryOpen = !1, this._libraryPage = 1, this._libraryPageCount = 1, this._libraryScope = "";
  }
  get _resource() {
    var t;
    return ((t = this.field) == null ? void 0 : t.resource) ?? this.resource;
  }
  get _modelId() {
    var t;
    return ((t = this.field) == null ? void 0 : t.modelId) ?? this.modelId;
  }
  get _collection() {
    var t, e;
    return ((t = this.field) == null ? void 0 : t.collection) ?? ((e = this.field) == null ? void 0 : e.mediaCollection) ?? this.collection;
  }
  get _multiple() {
    var t;
    return ((t = this.field) == null ? void 0 : t.multiple) ?? this.multiple;
  }
  get _disabled() {
    var t, e;
    return this.disabled || !!((t = this.field) != null && t.disabled || (e = this.field) != null && e.readonly) || this._busy.length > 0;
  }
  willUpdate(t) {
    var r;
    const e = JSON.stringify([this._resource, this._modelId, this._collection]);
    this._libraryScope !== e && ((r = this._request) == null || r.abort(), this._libraryScope = e, this._library = [], this._libraryPage = 1, this._libraryPageCount = 1, this._libraryOpen = !1, this._error = ""), t.has("value") && (this._media = Array.isArray(this.value) ? [...this.value] : []);
  }
  disconnectedCallback() {
    var t;
    super.disconnectedCallback(), (t = this._request) == null || t.abort();
  }
  getValue() {
    return [...this._media];
  }
  _setMedia(t) {
    this._media = [...t], this.value = this._media;
    const e = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: e })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: e }));
  }
  _url(t) {
    const e = new URL(t, this.ownerDocument.baseURI);
    if (e.origin !== this.ownerDocument.location.origin || !["http:", "https:"].includes(e.protocol))
      throw new Error("Media requests must use this panel’s origin.");
    return e;
  }
  async _fetch(t, e, r = {}) {
    var l;
    const i = (l = this.ownerDocument.querySelector('meta[name="csrf-token"]')) == null ? void 0 : l.content, a = await fetch(t, {
      ...r,
      credentials: "same-origin",
      redirect: "error",
      signal: AbortSignal.any([e, AbortSignal.timeout(3e4)]),
      headers: { Accept: "application/json", ...i ? { "X-CSRF-TOKEN": i } : {} }
    });
    if (!a.ok) throw new Error("Media request failed (HTTP " + a.status + ").");
    return a;
  }
  async _run(t, e) {
    if (this._disabled) return;
    const r = new AbortController();
    this._request = r, this._busy = t, this._error = "";
    try {
      await e(r.signal);
    } catch (i) {
      r.signal.aborted || (this._error = i instanceof Error ? i.message : "Media request failed.");
    } finally {
      this._busy = "", this._request = void 0;
    }
  }
  _addFiles(t) {
    t.length && this._run("Uploading media…", async (e) => {
      var i;
      const r = this._url(((i = this.field) == null ? void 0 : i.uploadUrl) ?? this.uploadUrl);
      for (const a of this._multiple ? t : t.slice(0, 1)) {
        const l = new FormData();
        l.append("file", a), this._resource && l.append("resource", this._resource), this._modelId > 0 && l.append("model_id", String(this._modelId)), this._collection && l.append("collection", this._collection);
        const h = await this._fetch(r, e, { method: "POST", body: l }), b = y(await h.json());
        if (!b) throw new Error("The server returned an invalid media item.");
        if (e.aborted) return;
        this._select(b);
      }
    });
  }
  _onInput(t) {
    const e = t.target;
    this._addFiles(Array.from(e.files ?? [])), e.value = "";
  }
  _onDrop(t) {
    var e;
    t.preventDefault(), this._dragover = !1, this._addFiles(Array.from(((e = t.dataTransfer) == null ? void 0 : e.files) ?? []));
  }
  _select(t) {
    this._multiple ? this._media.some((e) => e.url === t.url || t.id !== void 0 && e.id === t.id) || this._setMedia([...this._media, t]) : this._setMedia([t]);
  }
  _remove(t) {
    this._run("Removing media…", async (e) => {
      var r;
      if (t.id !== void 0) {
        const i = this._url(((r = this.field) == null ? void 0 : r.deleteUrl) ?? this.deleteUrl);
        i.pathname = i.pathname.replace(/\/+$/, "") + "/" + encodeURIComponent(t.id), await this._fetch(i, e, { method: "DELETE" });
      }
      e.aborted || (this._setMedia(this._media.filter((i) => i !== t)), this._library = this._library.filter((i) => i.id !== t.id || t.id === void 0));
    });
  }
  _browseLibrary(t = 1) {
    !this._resource || !(this._modelId > 0) || (this._libraryOpen = !0, this._run("Loading media library…", async (e) => {
      var l;
      const r = this._url(((l = this.field) == null ? void 0 : l.libraryUrl) ?? this.libraryUrl);
      r.searchParams.set("resource", this._resource), r.searchParams.set("model_id", String(this._modelId)), this._collection && r.searchParams.set("collection", this._collection), r.searchParams.set("page", String(t));
      const a = await (await this._fetch(r, e)).json();
      if (!Array.isArray(a.data)) throw new Error("The server returned an invalid media library.");
      e.aborted || (this._library = a.data.map(y).filter((h) => h !== null), this._libraryPage = t, this._libraryPageCount = Math.max(1, Math.ceil((a.total ?? this._library.length) / (a.perPage || 50))));
    }));
  }
  _thumbnail(t) {
    var r, i;
    const e = (((r = this.field) == null ? void 0 : r.enableConversions) ?? this.enableConversions) && (((i = this.field) == null ? void 0 : i.conversionThumb) ?? this.conversionThumb) && t.thumbUrl ? t.thumbUrl : t.url;
    try {
      return ["http:", "https:"].includes(new URL(e, this.ownerDocument.baseURI).protocol) ? e : "";
    } catch {
      return "";
    }
  }
  render() {
    var t;
    return d`
            <div class="header">
                <span>Media Picker</span>
                ${this._collection ? d`<span class="collection">${this._collection}</span>` : c}
                ${this._resource && this._modelId > 0 ? d`
                    <button type="button" class="browse-library" ?disabled=${this._disabled}
                        aria-controls="media-library" aria-expanded=${this._libraryOpen}
                        @click=${() => this._libraryOpen ? this._libraryOpen = !1 : this._browseLibrary()}>
                        Browse library
                    </button>
                ` : c}
            </div>
            <button type="button" class=${this._dragover ? "dropzone dragover" : "dropzone"} ?disabled=${this._disabled}
                @click=${() => {
      var e, r;
      return (r = (e = this.shadowRoot) == null ? void 0 : e.querySelector('input[type="file"]')) == null ? void 0 : r.click();
    }}
                @dragover=${(e) => {
      e.preventDefault(), this._dragover = !this._disabled;
    }}
                @dragleave=${() => this._dragover = !1} @drop=${this._onDrop}>
                Drop media here or click to upload
            </button>
            <input type="file" hidden ?multiple=${this._multiple} ?disabled=${this._disabled}
                accept=${((t = this.field) == null ? void 0 : t.accepted) ?? ""} @change=${this._onInput}>
            <div role="status" class="feedback">${this._busy}</div>
            ${this._error ? d`<div role="alert" class="feedback error">${this._error}</div>` : c}
            <div id="media-library" ?hidden=${!this._libraryOpen}>
                ${this._library.length ? d`<div class="library-list">
                    ${this._library.map((e) => d`
                        <button type="button" class="library-item" ?disabled=${this._disabled}
                            @click=${() => this._select(e)}>${e.name}</button>
                    `)}
                </div>` : !this._busy && !this._error ? d`<p>No media in this collection.</p>` : c}
                ${this._libraryPageCount > 1 ? d`
                    <div class="library-navigation">
                        <button type="button" ?disabled=${this._disabled || this._libraryPage <= 1}
                            @click=${() => this._browseLibrary(this._libraryPage - 1)}>Previous</button>
                        <span>Page ${this._libraryPage} of ${this._libraryPageCount}</span>
                        <button type="button" ?disabled=${this._disabled || this._libraryPage >= this._libraryPageCount}
                            @click=${() => this._browseLibrary(this._libraryPage + 1)}>Next</button>
                    </div>
                ` : c}
            </div>
            ${this._media.length ? d`<div class="grid">
                ${this._media.map((e) => {
      var a;
      const r = this._thumbnail(e), i = /\.(png|jpe?g|gif|svg|webp|avif|bmp)$/i.test(e.name) || ((a = e.type) == null ? void 0 : a.startsWith("image/"));
      return d`
                        <div class="item">
                            ${i && r ? d`<img src=${r} alt=${e.name}>` : d`<span class="placeholder">${e.name}</span>`}
                            <button type="button" class="remove" ?disabled=${this._disabled}
                                aria-label=${(e.id === void 0 ? "Remove " : "Delete ") + e.name}
                                @click=${() => this._remove(e)}>✕</button>
                        </div>
                    `;
    })}
            </div>` : c}
        `;
  }
};
s.styles = f`
        :host { display: block; font-family: inherit; }
        .header, .library-navigation { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-block-end: 6px; }
        .collection { padding: 1px 6px; border-radius: 4px; background: var(--fp-border-color, #e2e8f0); font-size: 0.8rem; }
        .dropzone { inline-size: 100%; border: 2px dashed var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); padding: 20px; }
        .dropzone:not(:disabled):hover, .dropzone.dragover { border-color: var(--fp-primary-color, #3b82f6); }
        button { font: inherit; color: inherit; }
        button:not(:disabled) { cursor: pointer; }
        .grid, .library-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 8px; margin-block-start: 12px; }
        .item { position: relative; aspect-ratio: 1; border-radius: 4px; overflow: hidden; border: 1px solid var(--fp-border-color, #e2e8f0); background: var(--fp-card-bg, #fff); }
        .item img { width: 100%; height: 100%; object-fit: cover; }
        .item .placeholder { display: grid; place-items: center; height: 100%; overflow-wrap: anywhere; padding-inline: 4px; font-size: 0.8rem; }
        .remove { position: absolute; inset-block-start: 4px; inset-inline-end: 4px; min-inline-size: 24px; min-block-size: 24px; border-radius: 50%; background: #1e293b; color: #fff; border: none; }
        .feedback { margin-block: 8px; }
        .error { color: var(--fp-error-color, #b91c1c); }
        :focus-visible { outline: 2px solid var(--fp-primary-color, #3b82f6); outline-offset: -2px; }
    `;
o([
  n({ type: String })
], s.prototype, "name", 2);
o([
  n({ type: Array })
], s.prototype, "value", 2);
o([
  n({ type: String })
], s.prototype, "collection", 2);
o([
  n({ type: String })
], s.prototype, "conversionThumb", 2);
o([
  n({ type: String })
], s.prototype, "disk", 2);
o([
  n({ type: String, attribute: "upload-url" })
], s.prototype, "uploadUrl", 2);
o([
  n({ type: String, attribute: "delete-url" })
], s.prototype, "deleteUrl", 2);
o([
  n({ type: String, attribute: "library-url" })
], s.prototype, "libraryUrl", 2);
o([
  n({ type: String })
], s.prototype, "resource", 2);
o([
  n({ type: Number, attribute: "model-id" })
], s.prototype, "modelId", 2);
o([
  n({ type: Boolean })
], s.prototype, "multiple", 2);
o([
  n({ type: Boolean })
], s.prototype, "enableConversions", 2);
o([
  n({ type: Boolean })
], s.prototype, "disabled", 2);
o([
  n({ type: Boolean })
], s.prototype, "required", 2);
o([
  n({ type: Object })
], s.prototype, "field", 2);
o([
  p()
], s.prototype, "_media", 2);
o([
  p()
], s.prototype, "_dragover", 2);
o([
  p()
], s.prototype, "_busy", 2);
o([
  p()
], s.prototype, "_error", 2);
o([
  p()
], s.prototype, "_library", 2);
o([
  p()
], s.prototype, "_libraryOpen", 2);
o([
  p()
], s.prototype, "_libraryPage", 2);
o([
  p()
], s.prototype, "_libraryPageCount", 2);
s = o([
  m("fp-media-picker-field")
], s);
export {
  s as MediaPickerField
};
