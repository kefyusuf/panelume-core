const Mr = {
  "fp-ai-assistant": () => import("./ai-assistant-DFij7-o8.js"),
  "fp-code-editor-field": () => import("./code-editor-field-DInDSSdv.js"),
  "fp-form-builder": () => import("./form-builder-Bw6AdfI4.js"),
  "fp-icon-picker-field": () => import("./icon-picker-field-DoQ_o92A.js"),
  "fp-media-picker-field": () => import("./media-picker-field-vkuC0zM-.js"),
  "fp-repeater": () => import("./repeater-Bw6D74gY.js"),
  "fp-rich-editor": () => import("./rich-editor-CPN-QdmE.js"),
  "fp-theme-editor": () => import("./theme-editor-BAxrqlAJ.js")
}, Wt = /* @__PURE__ */ new Map();
function jr(e) {
  if (customElements.get(e))
    return Promise.resolve();
  const t = Wt.get(e);
  if (t)
    return t;
  const r = Mr[e]().then(() => {
  }).catch((i) => {
    throw Wt.delete(e), i;
  });
  return Wt.set(e, r), r;
}
function mi(e) {
  const r = Object.keys(Mr).join(","), i = (o) => {
    const a = Array.from(o.querySelectorAll(r));
    o instanceof Element && o.matches(r) && a.push(o);
    for (const l of a) {
      const d = l.localName;
      customElements.get(d) || jr(d).catch(() => {
        !l.isConnected || customElements.get(d) || (l.setAttribute("role", "alert"), l.textContent = "This component could not be loaded.");
      });
    }
  };
  i(e), new MutationObserver((o) => {
    for (const a of o)
      for (const l of a.addedNodes)
        l instanceof Element && i(l);
  }).observe(e, { childList: !0, subtree: !0 });
}
function Dt(e) {
  return typeof e == "object" && e !== null && !Array.isArray(e);
}
function Fe(e, t) {
  const r = e[t];
  return typeof r == "string" && r !== "" ? r : null;
}
function gi(e) {
  if (!Dt(e)) return null;
  const t = (r) => {
    if (!Array.isArray(r)) return [];
    const i = [];
    for (const s of r) {
      if (!Dt(s)) continue;
      const o = Fe(s, "type"), a = Fe(s, "element");
      o && a && /^[a-z][a-z0-9._]*-[a-z0-9._-]+$/.test(a) && i.push({ type: o, element: a });
    }
    return i;
  };
  return {
    fieldTypes: t(e.fieldTypes),
    columnTypes: t(e.columnTypes)
  };
}
function bi(e) {
  if (!Dt(e))
    return { ok: !1, error: "Renderer plugin manifest must be an object" };
  const t = Fe(e, "id");
  if (!t) return { ok: !1, error: "Renderer plugin manifest requires id" };
  const r = Fe(e, "name");
  if (!r) return { ok: !1, error: `Renderer plugin [${t}] requires name` };
  const i = Fe(e, "version");
  if (!i) return { ok: !1, error: `Renderer plugin [${t}] requires version` };
  const s = Fe(e, "renderer");
  if (!s) return { ok: !1, error: `Renderer plugin [${t}] requires renderer` };
  const o = Fe(e, "rendererRange");
  if (!o) return { ok: !1, error: `Renderer plugin [${t}] requires rendererRange` };
  const a = gi(e.contributes);
  if (!a) return { ok: !1, error: `Renderer plugin [${t}] requires contributes` };
  if (a.fieldTypes.length === 0 && a.columnTypes.length === 0)
    return { ok: !1, error: `Renderer plugin [${t}] must contribute at least one field or column type` };
  const l = e.assets;
  if (!Array.isArray(l) || l.length === 0)
    return { ok: !1, error: `Renderer plugin [${t}] requires at least one asset` };
  const d = [];
  for (let f = 0; f < l.length; f++) {
    const u = l[f];
    if (!Dt(u))
      return { ok: !1, error: `Renderer plugin [${t}] asset [${f}] must be an object` };
    const _ = Fe(u, "url");
    if (!_)
      return { ok: !1, error: `Renderer plugin [${t}] asset [${f}] is missing url` };
    const y = { url: _ };
    if (u.integrity !== void 0) {
      if (typeof u.integrity != "string") return { ok: !1, error: "Invalid asset integrity metadata" };
      y.integrity = u.integrity;
    }
    d.push(y);
  }
  const h = [];
  if (Array.isArray(e.capabilities))
    for (const f of e.capabilities)
      typeof f == "string" && h.push(f);
  return {
    ok: !0,
    manifest: {
      id: t,
      name: r,
      version: i,
      renderer: s,
      rendererRange: o,
      contributes: a,
      assets: d,
      capabilities: h
    }
  };
}
function qr() {
  return new $i({ litVersion: "3.3.3" });
}
function vi(e, t) {
  const r = t.trim().split(/\s+/), i = e.split(".").map((h) => parseInt(h, 10) || 0), s = i[0] ?? 0, o = i[1] ?? 0, a = i[2] ?? 0, l = (h, f, u) => h * 1e6 + f * 1e3 + u, d = l(s, o, a);
  for (const h of r) {
    const f = /^(>=|<=|>|<|=)?(\d+)\.(\d+)\.(\d+)$/.exec(h);
    if (!f) return !1;
    const u = f[1] ?? "=", _ = l(parseInt(f[2], 10), parseInt(f[3], 10), parseInt(f[4], 10));
    if (u === ">=" && !(d >= _) || u === "<=" && !(d <= _) || u === ">" && !(d > _) || u === "<" && !(d < _) || u === "=" && d !== _) return !1;
  }
  return !0;
}
function _i(e) {
  const t = { sha256: 32, sha384: 48, sha512: 64 };
  return e.trim().split(/\s+/).some((r) => {
    const i = /^(sha256|sha384|sha512)-([A-Za-z0-9+/]+={0,2})$/.exec(r);
    if (!i) return !1;
    try {
      return atob(i[2]).length === t[i[1]];
    } catch {
      return !1;
    }
  });
}
function yi(e) {
  const t = new URL(e, document.baseURI);
  if (!["http:", "https:"].includes(t.protocol) || t.username || t.password)
    throw new Error("Renderer assets require an HTTP(S) URL without credentials.");
  return t;
}
async function xi(e) {
  const t = yi(e.url);
  if (e.integrity === void 0) {
    await import(
      /* @vite-ignore */
      t.href
    );
    return;
  }
  if (!_i(e.integrity)) throw new Error("Invalid module integrity metadata.");
  await new Promise((r, i) => {
    const s = document.createElement("script");
    s.type = "module", s.crossOrigin = "anonymous", s.integrity = e.integrity, s.src = t.href, s.addEventListener("load", () => {
      s.remove(), r();
    }, { once: !0 }), s.addEventListener("error", () => {
      s.remove(), i(new Error("The browser rejected the renderer asset or its integrity metadata."));
    }, { once: !0 }), document.head.append(s);
  });
}
class $i {
  constructor(t) {
    this.options = t, this.manifests = /* @__PURE__ */ new Map(), this.loads = /* @__PURE__ */ new Map(), this.fieldMap = /* @__PURE__ */ new Map(), this.columnMap = /* @__PURE__ */ new Map(), this.failures = /* @__PURE__ */ new Map();
  }
  register(t) {
    var o;
    const r = bi(t);
    if (!r.ok)
      return console.error("[fastpanel] Invalid renderer plugin manifest:", r.error), !1;
    const i = r.manifest, s = this.manifests.get(i.id);
    if (s && JSON.stringify(s) === JSON.stringify(i)) return !0;
    for (const a of ["field", "column"]) {
      const l = a === "field" ? "fieldTypes" : "columnTypes", d = a === "field" ? this.fieldMap : this.columnMap;
      for (const h of (s == null ? void 0 : s.contributes[l]) ?? [])
        ((o = d.get(h.type)) == null ? void 0 : o.manifest) === s && d.delete(h.type), this.failures.delete(a + ":" + h.type);
      for (const h of i.contributes[l])
        d.set(h.type, { element: h.element, manifest: i }), this.failures.delete(a + ":" + h.type);
    }
    return s && this.loads.delete(s.id), this.manifests.set(i.id, i), !0;
  }
  registerAll(t) {
    if (Array.isArray(t))
      for (const r of t) this.register(r);
  }
  fieldElement(t) {
    var r;
    return ((r = this.fieldMap.get(t)) == null ? void 0 : r.element) ?? null;
  }
  columnElement(t) {
    var r;
    return ((r = this.columnMap.get(t)) == null ? void 0 : r.element) ?? null;
  }
  failureFor(t, r) {
    return this.failures.get(this.failureKey(t, r)) ?? null;
  }
  failureKey(t, r) {
    return (r ?? (this.fieldMap.has(t) ? "field" : "column")) + ":" + t;
  }
  async ensureLoaded(t, r, i) {
    this.registerAll(r);
    const s = i ?? (this.fieldMap.has(t) ? "field" : "column"), a = (s === "field" ? this.fieldMap : this.columnMap).get(t), l = (u) => {
      const _ = this.failureKey(t, s);
      return this.failures.has(_) || console.error("[fastpanel]", u), this.failures.set(_, u), { ok: !1, reason: u };
    };
    if (!a) return l("No renderer contribution registered for type [" + t + "].");
    const { element: d, manifest: h } = a;
    if (h.renderer === "lit" && !vi(this.options.litVersion, h.rendererRange))
      return l("Renderer version " + this.options.litVersion + " does not satisfy " + h.rendererRange + " for [" + h.id + "].");
    for (const u of h.capabilities ?? [])
      if (this.options.supportedCapabilities && !this.options.supportedCapabilities.has(u))
        return l("Unknown required capability [" + u + "] for [" + h.id + "].");
    let f = this.loads.get(h.id);
    f || (f = this.loadAssets(h.assets), this.loads.set(h.id, f));
    try {
      return await f, { ok: !0, element: d };
    } catch (u) {
      const _ = u instanceof Error ? u.message : String(u);
      return l("Failed to load asset for [" + h.id + "]: " + _);
    }
  }
  async loadAssets(t) {
    for (const r of t)
      r.integrity === void 0 && this.options.importModule ? await this.options.importModule(r.url) : await xi(r);
  }
}
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const yt = globalThis, ur = (e) => e, It = yt.trustedTypes, fr = It ? It.createPolicy("lit-html", { createHTML: (e) => e }) : void 0, Nr = "$lit$", Ue = `lit$${Math.random().toFixed(9).slice(2)}$`, Br = "?" + Ue, wi = `<${Br}>`, Qe = document, wt = () => Qe.createComment(""), kt = (e) => e === null || typeof e != "object" && typeof e != "function", ar = Array.isArray, ki = (e) => ar(e) || typeof (e == null ? void 0 : e[Symbol.iterator]) == "function", Kt = `[ 	
\f\r]`, vt = /<(?:(!--|\/[^a-zA-Z])|(\/?[a-zA-Z][^>\s]*)|(\/?$))/g, mr = /-->/g, gr = />/g, He = RegExp(`>|${Kt}(?:([^\\s"'>=/]+)(${Kt}*=${Kt}*(?:[^ 	
\f\r"'\`<>=]|("|')|))|$)`, "g"), br = /'/g, vr = /"/g, Vr = /^(?:script|style|textarea|title)$/i, Si = (e) => (t, ...r) => ({ _$litType$: e, strings: t, values: r }), n = Si(1), F = Symbol.for("lit-noChange"), m = Symbol.for("lit-nothing"), _r = /* @__PURE__ */ new WeakMap(), Ge = Qe.createTreeWalker(Qe, 129);
function Hr(e, t) {
  if (!ar(e) || !e.hasOwnProperty("raw")) throw Error("invalid template strings array");
  return fr !== void 0 ? fr.createHTML(t) : t;
}
const Ci = (e, t) => {
  const r = e.length - 1, i = [];
  let s, o = t === 2 ? "<svg>" : t === 3 ? "<math>" : "", a = vt;
  for (let l = 0; l < r; l++) {
    const d = e[l];
    let h, f, u = -1, _ = 0;
    for (; _ < d.length && (a.lastIndex = _, f = a.exec(d), f !== null); ) _ = a.lastIndex, a === vt ? f[1] === "!--" ? a = mr : f[1] !== void 0 ? a = gr : f[2] !== void 0 ? (Vr.test(f[2]) && (s = RegExp("</" + f[2], "g")), a = He) : f[3] !== void 0 && (a = He) : a === He ? f[0] === ">" ? (a = s ?? vt, u = -1) : f[1] === void 0 ? u = -2 : (u = a.lastIndex - f[2].length, h = f[1], a = f[3] === void 0 ? He : f[3] === '"' ? vr : br) : a === vr || a === br ? a = He : a === mr || a === gr ? a = vt : (a = He, s = void 0);
    const y = a === He && e[l + 1].startsWith("/>") ? " " : "";
    o += a === vt ? d + wi : u >= 0 ? (i.push(h), d.slice(0, u) + Nr + d.slice(u) + Ue + y) : d + Ue + (u === -2 ? l : y);
  }
  return [Hr(e, o + (e[r] || "<?>") + (t === 2 ? "</svg>" : t === 3 ? "</math>" : "")), i];
};
let tr = class Wr {
  constructor({ strings: t, _$litType$: r }, i) {
    let s;
    this.parts = [];
    let o = 0, a = 0;
    const l = t.length - 1, d = this.parts, [h, f] = Ci(t, r);
    if (this.el = Wr.createElement(h, i), Ge.currentNode = this.el.content, r === 2 || r === 3) {
      const u = this.el.content.firstChild;
      u.replaceWith(...u.childNodes);
    }
    for (; (s = Ge.nextNode()) !== null && d.length < l; ) {
      if (s.nodeType === 1) {
        if (s.hasAttributes()) for (const u of s.getAttributeNames()) if (u.endsWith(Nr)) {
          const _ = f[a++], y = s.getAttribute(u).split(Ue), S = /([.?@])?(.*)/.exec(_);
          d.push({ type: 1, index: o, name: S[2], strings: y, ctor: S[1] === "." ? Ai : S[1] === "?" ? zi : S[1] === "@" ? Pi : jt }), s.removeAttribute(u);
        } else u.startsWith(Ue) && (d.push({ type: 6, index: o }), s.removeAttribute(u));
        if (Vr.test(s.tagName)) {
          const u = s.textContent.split(Ue), _ = u.length - 1;
          if (_ > 0) {
            s.textContent = It ? It.emptyScript : "";
            for (let y = 0; y < _; y++) s.append(u[y], wt()), Ge.nextNode(), d.push({ type: 2, index: ++o });
            s.append(u[_], wt());
          }
        }
      } else if (s.nodeType === 8) if (s.data === Br) d.push({ type: 2, index: o });
      else {
        let u = -1;
        for (; (u = s.data.indexOf(Ue, u + 1)) !== -1; ) d.push({ type: 7, index: o }), u += Ue.length - 1;
      }
      o++;
    }
  }
  static createElement(t, r) {
    const i = Qe.createElement("template");
    return i.innerHTML = t, i;
  }
};
function lt(e, t, r = e, i) {
  var a, l;
  if (t === F) return t;
  let s = i !== void 0 ? (a = r._$Co) == null ? void 0 : a[i] : r._$Cl;
  const o = kt(t) ? void 0 : t._$litDirective$;
  return (s == null ? void 0 : s.constructor) !== o && ((l = s == null ? void 0 : s._$AO) == null || l.call(s, !1), o === void 0 ? s = void 0 : (s = new o(e), s._$AT(e, r, i)), i !== void 0 ? (r._$Co ?? (r._$Co = []))[i] = s : r._$Cl = s), s !== void 0 && (t = lt(e, s._$AS(e, t.values), s, i)), t;
}
class Ei {
  constructor(t, r) {
    this._$AV = [], this._$AN = void 0, this._$AD = t, this._$AM = r;
  }
  get parentNode() {
    return this._$AM.parentNode;
  }
  get _$AU() {
    return this._$AM._$AU;
  }
  u(t) {
    const { el: { content: r }, parts: i } = this._$AD, s = ((t == null ? void 0 : t.creationScope) ?? Qe).importNode(r, !0);
    Ge.currentNode = s;
    let o = Ge.nextNode(), a = 0, l = 0, d = i[0];
    for (; d !== void 0; ) {
      if (a === d.index) {
        let h;
        d.type === 2 ? h = new ft(o, o.nextSibling, this, t) : d.type === 1 ? h = new d.ctor(o, d.name, d.strings, this, t) : d.type === 6 && (h = new Ri(o, this, t)), this._$AV.push(h), d = i[++l];
      }
      a !== (d == null ? void 0 : d.index) && (o = Ge.nextNode(), a++);
    }
    return Ge.currentNode = Qe, s;
  }
  p(t) {
    let r = 0;
    for (const i of this._$AV) i !== void 0 && (i.strings !== void 0 ? (i._$AI(t, i, r), r += i.strings.length - 2) : i._$AI(t[r])), r++;
  }
}
class ft {
  get _$AU() {
    var t;
    return ((t = this._$AM) == null ? void 0 : t._$AU) ?? this._$Cv;
  }
  constructor(t, r, i, s) {
    this.type = 2, this._$AH = m, this._$AN = void 0, this._$AA = t, this._$AB = r, this._$AM = i, this.options = s, this._$Cv = (s == null ? void 0 : s.isConnected) ?? !0;
  }
  get parentNode() {
    let t = this._$AA.parentNode;
    const r = this._$AM;
    return r !== void 0 && (t == null ? void 0 : t.nodeType) === 11 && (t = r.parentNode), t;
  }
  get startNode() {
    return this._$AA;
  }
  get endNode() {
    return this._$AB;
  }
  _$AI(t, r = this) {
    t = lt(this, t, r), kt(t) ? t === m || t == null || t === "" ? (this._$AH !== m && this._$AR(), this._$AH = m) : t !== this._$AH && t !== F && this._(t) : t._$litType$ !== void 0 ? this.$(t) : t.nodeType !== void 0 ? this.T(t) : ki(t) ? this.k(t) : this._(t);
  }
  O(t) {
    return this._$AA.parentNode.insertBefore(t, this._$AB);
  }
  T(t) {
    this._$AH !== t && (this._$AR(), this._$AH = this.O(t));
  }
  _(t) {
    this._$AH !== m && kt(this._$AH) ? this._$AA.nextSibling.data = t : this.T(Qe.createTextNode(t)), this._$AH = t;
  }
  $(t) {
    var o;
    const { values: r, _$litType$: i } = t, s = typeof i == "number" ? this._$AC(t) : (i.el === void 0 && (i.el = tr.createElement(Hr(i.h, i.h[0]), this.options)), i);
    if (((o = this._$AH) == null ? void 0 : o._$AD) === s) this._$AH.p(r);
    else {
      const a = new Ei(s, this), l = a.u(this.options);
      a.p(r), this.T(l), this._$AH = a;
    }
  }
  _$AC(t) {
    let r = _r.get(t.strings);
    return r === void 0 && _r.set(t.strings, r = new tr(t)), r;
  }
  k(t) {
    ar(this._$AH) || (this._$AH = [], this._$AR());
    const r = this._$AH;
    let i, s = 0;
    for (const o of t) s === r.length ? r.push(i = new ft(this.O(wt()), this.O(wt()), this, this.options)) : i = r[s], i._$AI(o), s++;
    s < r.length && (this._$AR(i && i._$AB.nextSibling, s), r.length = s);
  }
  _$AR(t = this._$AA.nextSibling, r) {
    var i;
    for ((i = this._$AP) == null ? void 0 : i.call(this, !1, !0, r); t !== this._$AB; ) {
      const s = ur(t).nextSibling;
      ur(t).remove(), t = s;
    }
  }
  setConnected(t) {
    var r;
    this._$AM === void 0 && (this._$Cv = t, (r = this._$AP) == null || r.call(this, t));
  }
}
class jt {
  get tagName() {
    return this.element.tagName;
  }
  get _$AU() {
    return this._$AM._$AU;
  }
  constructor(t, r, i, s, o) {
    this.type = 1, this._$AH = m, this._$AN = void 0, this.element = t, this.name = r, this._$AM = s, this.options = o, i.length > 2 || i[0] !== "" || i[1] !== "" ? (this._$AH = Array(i.length - 1).fill(new String()), this.strings = i) : this._$AH = m;
  }
  _$AI(t, r = this, i, s) {
    const o = this.strings;
    let a = !1;
    if (o === void 0) t = lt(this, t, r, 0), a = !kt(t) || t !== this._$AH && t !== F, a && (this._$AH = t);
    else {
      const l = t;
      let d, h;
      for (t = o[0], d = 0; d < o.length - 1; d++) h = lt(this, l[i + d], r, d), h === F && (h = this._$AH[d]), a || (a = !kt(h) || h !== this._$AH[d]), h === m ? t = m : t !== m && (t += (h ?? "") + o[d + 1]), this._$AH[d] = h;
    }
    a && !s && this.j(t);
  }
  j(t) {
    t === m ? this.element.removeAttribute(this.name) : this.element.setAttribute(this.name, t ?? "");
  }
}
class Ai extends jt {
  constructor() {
    super(...arguments), this.type = 3;
  }
  j(t) {
    this.element[this.name] = t === m ? void 0 : t;
  }
}
class zi extends jt {
  constructor() {
    super(...arguments), this.type = 4;
  }
  j(t) {
    this.element.toggleAttribute(this.name, !!t && t !== m);
  }
}
class Pi extends jt {
  constructor(t, r, i, s, o) {
    super(t, r, i, s, o), this.type = 5;
  }
  _$AI(t, r = this) {
    if ((t = lt(this, t, r, 0) ?? m) === F) return;
    const i = this._$AH, s = t === m && i !== m || t.capture !== i.capture || t.once !== i.once || t.passive !== i.passive, o = t !== m && (i === m || s);
    s && this.element.removeEventListener(this.name, this, i), o && this.element.addEventListener(this.name, this, t), this._$AH = t;
  }
  handleEvent(t) {
    var r;
    typeof this._$AH == "function" ? this._$AH.call(((r = this.options) == null ? void 0 : r.host) ?? this.element, t) : this._$AH.handleEvent(t);
  }
}
class Ri {
  constructor(t, r, i) {
    this.element = t, this.type = 6, this._$AN = void 0, this._$AM = r, this.options = i;
  }
  get _$AU() {
    return this._$AM._$AU;
  }
  _$AI(t) {
    lt(this, t);
  }
}
const Oi = { I: ft }, Gt = yt.litHtmlPolyfillSupport;
Gt == null || Gt(tr, ft), (yt.litHtmlVersions ?? (yt.litHtmlVersions = [])).push("3.3.3");
const Ti = (e, t, r) => {
  const i = (r == null ? void 0 : r.renderBefore) ?? t;
  let s = i._$litPart$;
  if (s === void 0) {
    const o = (r == null ? void 0 : r.renderBefore) ?? null;
    i._$litPart$ = s = new ft(t.insertBefore(wt(), o), o, void 0, r ?? {});
  }
  return s._$AI(e), s;
};
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const de = { ATTRIBUTE: 1, CHILD: 2, PROPERTY: 3, BOOLEAN_ATTRIBUTE: 4 }, Xe = (e) => (...t) => ({ _$litDirective$: e, values: t });
let mt = class {
  constructor(t) {
  }
  get _$AU() {
    return this._$AM._$AU;
  }
  _$AT(t, r, i) {
    this._$Ct = t, this._$AM = r, this._$Ci = i;
  }
  _$AS(t, r) {
    return this.update(t, r);
  }
  update(t, r) {
    return this.render(...r);
  }
};
/**
 * @license
 * Copyright 2018 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const Kr = "important", Di = " !" + Kr, P = Xe(class extends mt {
  constructor(e) {
    var t;
    if (super(e), e.type !== de.ATTRIBUTE || e.name !== "style" || ((t = e.strings) == null ? void 0 : t.length) > 2) throw Error("The `styleMap` directive must be used in the `style` attribute and must be the only part in the attribute.");
  }
  render(e) {
    return Object.keys(e).reduce((t, r) => {
      const i = e[r];
      return i == null ? t : t + `${r = r.includes("-") ? r : r.replace(/(?:^(webkit|moz|ms|o)|)(?=[A-Z])/g, "-$&").toLowerCase()}:${i};`;
    }, "");
  }
  update(e, [t]) {
    const { style: r } = e.element;
    if (this.ft === void 0) return this.ft = new Set(Object.keys(t)), this.render(t);
    for (const i of this.ft) t[i] == null && (this.ft.delete(i), i.includes("-") ? r.removeProperty(i) : r[i] = null);
    for (const i in t) {
      const s = t[i];
      if (s != null) {
        this.ft.add(i);
        const o = typeof s == "string" && s.endsWith(Di);
        i.includes("-") || o ? r.setProperty(i, o ? s.slice(0, -11) : s, o ? Kr : "") : r[i] = s;
      }
    }
    return F;
  }
});
/**
 * @license
 * Copyright 2019 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const Tt = globalThis, nr = Tt.ShadowRoot && (Tt.ShadyCSS === void 0 || Tt.ShadyCSS.nativeShadow) && "adoptedStyleSheets" in Document.prototype && "replace" in CSSStyleSheet.prototype, lr = Symbol(), yr = /* @__PURE__ */ new WeakMap();
let Gr = class {
  constructor(t, r, i) {
    if (this._$cssResult$ = !0, i !== lr) throw Error("CSSResult is not constructable. Use `unsafeCSS` or `css` instead.");
    this.cssText = t, this.t = r;
  }
  get styleSheet() {
    let t = this.o;
    const r = this.t;
    if (nr && t === void 0) {
      const i = r !== void 0 && r.length === 1;
      i && (t = yr.get(r)), t === void 0 && ((this.o = t = new CSSStyleSheet()).replaceSync(this.cssText), i && yr.set(r, t));
    }
    return t;
  }
  toString() {
    return this.cssText;
  }
};
const Ii = (e) => new Gr(typeof e == "string" ? e : e + "", void 0, lr), w = (e, ...t) => {
  const r = e.length === 1 ? e[0] : t.reduce((i, s, o) => i + ((a) => {
    if (a._$cssResult$ === !0) return a.cssText;
    if (typeof a == "number") return a;
    throw Error("Value passed to 'css' function must be a 'css' function result: " + a + ". Use 'unsafeCSS' to pass non-literal values, but take care to ensure page security.");
  })(s) + e[o + 1], e[0]);
  return new Gr(r, e, lr);
}, Fi = (e, t) => {
  if (nr) e.adoptedStyleSheets = t.map((r) => r instanceof CSSStyleSheet ? r : r.styleSheet);
  else for (const r of t) {
    const i = document.createElement("style"), s = Tt.litNonce;
    s !== void 0 && i.setAttribute("nonce", s), i.textContent = r.cssText, e.appendChild(i);
  }
}, xr = nr ? (e) => e : (e) => e instanceof CSSStyleSheet ? ((t) => {
  let r = "";
  for (const i of t.cssRules) r += i.cssText;
  return Ii(r);
})(e) : e;
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const { is: Ui, defineProperty: Li, getOwnPropertyDescriptor: Mi, getOwnPropertyNames: ji, getOwnPropertySymbols: qi, getPrototypeOf: Ni } = Object, Le = globalThis, $r = Le.trustedTypes, Bi = $r ? $r.emptyScript : "", Jt = Le.reactiveElementPolyfillSupport, xt = (e, t) => e, Ft = { toAttribute(e, t) {
  switch (t) {
    case Boolean:
      e = e ? Bi : null;
      break;
    case Object:
    case Array:
      e = e == null ? e : JSON.stringify(e);
  }
  return e;
}, fromAttribute(e, t) {
  let r = e;
  switch (t) {
    case Boolean:
      r = e !== null;
      break;
    case Number:
      r = e === null ? null : Number(e);
      break;
    case Object:
    case Array:
      try {
        r = JSON.parse(e);
      } catch {
        r = null;
      }
  }
  return r;
} }, dr = (e, t) => !Ui(e, t), wr = { attribute: !0, type: String, converter: Ft, reflect: !1, useDefault: !1, hasChanged: dr };
Symbol.metadata ?? (Symbol.metadata = Symbol("metadata")), Le.litPropertyMetadata ?? (Le.litPropertyMetadata = /* @__PURE__ */ new WeakMap());
class ot extends HTMLElement {
  static addInitializer(t) {
    this._$Ei(), (this.l ?? (this.l = [])).push(t);
  }
  static get observedAttributes() {
    return this.finalize(), this._$Eh && [...this._$Eh.keys()];
  }
  static createProperty(t, r = wr) {
    if (r.state && (r.attribute = !1), this._$Ei(), this.prototype.hasOwnProperty(t) && ((r = Object.create(r)).wrapped = !0), this.elementProperties.set(t, r), !r.noAccessor) {
      const i = Symbol(), s = this.getPropertyDescriptor(t, i, r);
      s !== void 0 && Li(this.prototype, t, s);
    }
  }
  static getPropertyDescriptor(t, r, i) {
    const { get: s, set: o } = Mi(this.prototype, t) ?? { get() {
      return this[r];
    }, set(a) {
      this[r] = a;
    } };
    return { get: s, set(a) {
      const l = s == null ? void 0 : s.call(this);
      o == null || o.call(this, a), this.requestUpdate(t, l, i);
    }, configurable: !0, enumerable: !0 };
  }
  static getPropertyOptions(t) {
    return this.elementProperties.get(t) ?? wr;
  }
  static _$Ei() {
    if (this.hasOwnProperty(xt("elementProperties"))) return;
    const t = Ni(this);
    t.finalize(), t.l !== void 0 && (this.l = [...t.l]), this.elementProperties = new Map(t.elementProperties);
  }
  static finalize() {
    if (this.hasOwnProperty(xt("finalized"))) return;
    if (this.finalized = !0, this._$Ei(), this.hasOwnProperty(xt("properties"))) {
      const r = this.properties, i = [...ji(r), ...qi(r)];
      for (const s of i) this.createProperty(s, r[s]);
    }
    const t = this[Symbol.metadata];
    if (t !== null) {
      const r = litPropertyMetadata.get(t);
      if (r !== void 0) for (const [i, s] of r) this.elementProperties.set(i, s);
    }
    this._$Eh = /* @__PURE__ */ new Map();
    for (const [r, i] of this.elementProperties) {
      const s = this._$Eu(r, i);
      s !== void 0 && this._$Eh.set(s, r);
    }
    this.elementStyles = this.finalizeStyles(this.styles);
  }
  static finalizeStyles(t) {
    const r = [];
    if (Array.isArray(t)) {
      const i = new Set(t.flat(1 / 0).reverse());
      for (const s of i) r.unshift(xr(s));
    } else t !== void 0 && r.push(xr(t));
    return r;
  }
  static _$Eu(t, r) {
    const i = r.attribute;
    return i === !1 ? void 0 : typeof i == "string" ? i : typeof t == "string" ? t.toLowerCase() : void 0;
  }
  constructor() {
    super(), this._$Ep = void 0, this.isUpdatePending = !1, this.hasUpdated = !1, this._$Em = null, this._$Ev();
  }
  _$Ev() {
    var t;
    this._$ES = new Promise((r) => this.enableUpdating = r), this._$AL = /* @__PURE__ */ new Map(), this._$E_(), this.requestUpdate(), (t = this.constructor.l) == null || t.forEach((r) => r(this));
  }
  addController(t) {
    var r;
    (this._$EO ?? (this._$EO = /* @__PURE__ */ new Set())).add(t), this.renderRoot !== void 0 && this.isConnected && ((r = t.hostConnected) == null || r.call(t));
  }
  removeController(t) {
    var r;
    (r = this._$EO) == null || r.delete(t);
  }
  _$E_() {
    const t = /* @__PURE__ */ new Map(), r = this.constructor.elementProperties;
    for (const i of r.keys()) this.hasOwnProperty(i) && (t.set(i, this[i]), delete this[i]);
    t.size > 0 && (this._$Ep = t);
  }
  createRenderRoot() {
    const t = this.shadowRoot ?? this.attachShadow(this.constructor.shadowRootOptions);
    return Fi(t, this.constructor.elementStyles), t;
  }
  connectedCallback() {
    var t;
    this.renderRoot ?? (this.renderRoot = this.createRenderRoot()), this.enableUpdating(!0), (t = this._$EO) == null || t.forEach((r) => {
      var i;
      return (i = r.hostConnected) == null ? void 0 : i.call(r);
    });
  }
  enableUpdating(t) {
  }
  disconnectedCallback() {
    var t;
    (t = this._$EO) == null || t.forEach((r) => {
      var i;
      return (i = r.hostDisconnected) == null ? void 0 : i.call(r);
    });
  }
  attributeChangedCallback(t, r, i) {
    this._$AK(t, i);
  }
  _$ET(t, r) {
    var o;
    const i = this.constructor.elementProperties.get(t), s = this.constructor._$Eu(t, i);
    if (s !== void 0 && i.reflect === !0) {
      const a = (((o = i.converter) == null ? void 0 : o.toAttribute) !== void 0 ? i.converter : Ft).toAttribute(r, i.type);
      this._$Em = t, a == null ? this.removeAttribute(s) : this.setAttribute(s, a), this._$Em = null;
    }
  }
  _$AK(t, r) {
    var o, a;
    const i = this.constructor, s = i._$Eh.get(t);
    if (s !== void 0 && this._$Em !== s) {
      const l = i.getPropertyOptions(s), d = typeof l.converter == "function" ? { fromAttribute: l.converter } : ((o = l.converter) == null ? void 0 : o.fromAttribute) !== void 0 ? l.converter : Ft;
      this._$Em = s;
      const h = d.fromAttribute(r, l.type);
      this[s] = h ?? ((a = this._$Ej) == null ? void 0 : a.get(s)) ?? h, this._$Em = null;
    }
  }
  requestUpdate(t, r, i, s = !1, o) {
    var a;
    if (t !== void 0) {
      const l = this.constructor;
      if (s === !1 && (o = this[t]), i ?? (i = l.getPropertyOptions(t)), !((i.hasChanged ?? dr)(o, r) || i.useDefault && i.reflect && o === ((a = this._$Ej) == null ? void 0 : a.get(t)) && !this.hasAttribute(l._$Eu(t, i)))) return;
      this.C(t, r, i);
    }
    this.isUpdatePending === !1 && (this._$ES = this._$EP());
  }
  C(t, r, { useDefault: i, reflect: s, wrapped: o }, a) {
    i && !(this._$Ej ?? (this._$Ej = /* @__PURE__ */ new Map())).has(t) && (this._$Ej.set(t, a ?? r ?? this[t]), o !== !0 || a !== void 0) || (this._$AL.has(t) || (this.hasUpdated || i || (r = void 0), this._$AL.set(t, r)), s === !0 && this._$Em !== t && (this._$Eq ?? (this._$Eq = /* @__PURE__ */ new Set())).add(t));
  }
  async _$EP() {
    this.isUpdatePending = !0;
    try {
      await this._$ES;
    } catch (r) {
      Promise.reject(r);
    }
    const t = this.scheduleUpdate();
    return t != null && await t, !this.isUpdatePending;
  }
  scheduleUpdate() {
    return this.performUpdate();
  }
  performUpdate() {
    var i;
    if (!this.isUpdatePending) return;
    if (!this.hasUpdated) {
      if (this.renderRoot ?? (this.renderRoot = this.createRenderRoot()), this._$Ep) {
        for (const [o, a] of this._$Ep) this[o] = a;
        this._$Ep = void 0;
      }
      const s = this.constructor.elementProperties;
      if (s.size > 0) for (const [o, a] of s) {
        const { wrapped: l } = a, d = this[o];
        l !== !0 || this._$AL.has(o) || d === void 0 || this.C(o, void 0, a, d);
      }
    }
    let t = !1;
    const r = this._$AL;
    try {
      t = this.shouldUpdate(r), t ? (this.willUpdate(r), (i = this._$EO) == null || i.forEach((s) => {
        var o;
        return (o = s.hostUpdate) == null ? void 0 : o.call(s);
      }), this.update(r)) : this._$EM();
    } catch (s) {
      throw t = !1, this._$EM(), s;
    }
    t && this._$AE(r);
  }
  willUpdate(t) {
  }
  _$AE(t) {
    var r;
    (r = this._$EO) == null || r.forEach((i) => {
      var s;
      return (s = i.hostUpdated) == null ? void 0 : s.call(i);
    }), this.hasUpdated || (this.hasUpdated = !0, this.firstUpdated(t)), this.updated(t);
  }
  _$EM() {
    this._$AL = /* @__PURE__ */ new Map(), this.isUpdatePending = !1;
  }
  get updateComplete() {
    return this.getUpdateComplete();
  }
  getUpdateComplete() {
    return this._$ES;
  }
  shouldUpdate(t) {
    return !0;
  }
  update(t) {
    this._$Eq && (this._$Eq = this._$Eq.forEach((r) => this._$ET(r, this[r]))), this._$EM();
  }
  updated(t) {
  }
  firstUpdated(t) {
  }
}
ot.elementStyles = [], ot.shadowRootOptions = { mode: "open" }, ot[xt("elementProperties")] = /* @__PURE__ */ new Map(), ot[xt("finalized")] = /* @__PURE__ */ new Map(), Jt == null || Jt({ ReactiveElement: ot }), (Le.reactiveElementVersions ?? (Le.reactiveElementVersions = [])).push("2.1.2");
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const Je = globalThis;
let x = class extends ot {
  constructor() {
    super(...arguments), this.renderOptions = { host: this }, this._$Do = void 0;
  }
  createRenderRoot() {
    var r;
    const t = super.createRenderRoot();
    return (r = this.renderOptions).renderBefore ?? (r.renderBefore = t.firstChild), t;
  }
  update(t) {
    const r = this.render();
    this.hasUpdated || (this.renderOptions.isConnected = this.isConnected), super.update(t), this._$Do = Ti(r, this.renderRoot, this.renderOptions);
  }
  connectedCallback() {
    var t;
    super.connectedCallback(), (t = this._$Do) == null || t.setConnected(!0);
  }
  disconnectedCallback() {
    var t;
    super.disconnectedCallback(), (t = this._$Do) == null || t.setConnected(!1);
  }
  render() {
    return F;
  }
};
var Lr;
x._$litElement$ = !0, x.finalized = !0, (Lr = Je.litElementHydrateSupport) == null || Lr.call(Je, { LitElement: x });
const Qt = Je.litElementPolyfillSupport;
Qt == null || Qt({ LitElement: x });
(Je.litElementVersions ?? (Je.litElementVersions = [])).push("4.2.2");
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const k = (e) => (t, r) => {
  r !== void 0 ? r.addInitializer(() => {
    customElements.define(e, t);
  }) : customElements.define(e, t);
};
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const Vi = { attribute: !0, type: String, converter: Ft, reflect: !1, hasChanged: dr }, Hi = (e = Vi, t, r) => {
  const { kind: i, metadata: s } = r;
  let o = globalThis.litPropertyMetadata.get(s);
  if (o === void 0 && globalThis.litPropertyMetadata.set(s, o = /* @__PURE__ */ new Map()), i === "setter" && ((e = Object.create(e)).wrapped = !0), o.set(r.name, e), i === "accessor") {
    const { name: a } = r;
    return { set(l) {
      const d = t.get.call(this);
      t.set.call(this, l), this.requestUpdate(a, d, e, !0, l);
    }, init(l) {
      return l !== void 0 && this.C(a, void 0, e, l), l;
    } };
  }
  if (i === "setter") {
    const { name: a } = r;
    return function(l) {
      const d = this[a];
      t.call(this, l), this.requestUpdate(a, d, e, !0, l);
    };
  }
  throw Error("Unsupported decorator location: " + i);
};
function p(e) {
  return (t, r) => typeof r == "object" ? Hi(e, t, r) : ((i, s, o) => {
    const a = s.hasOwnProperty(o);
    return s.constructor.createProperty(o, i), a ? Object.getOwnPropertyDescriptor(s, o) : void 0;
  })(e, t, r);
}
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
function c(e) {
  return p({ ...e, state: !0, attribute: !1 });
}
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const Wi = (e, t, r) => (r.configurable = !0, r.enumerable = !0, Reflect.decorate && typeof t != "object" && Object.defineProperty(e, t, r), r);
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
function Jr(e, t) {
  return (r, i, s) => {
    const o = (a) => {
      var l;
      return ((l = a.renderRoot) == null ? void 0 : l.querySelector(e)) ?? null;
    };
    {
      const { get: a, set: l } = typeof i == "object" ? r : s ?? (() => {
        const d = Symbol();
        return { get() {
          return this[d];
        }, set(h) {
          this[d] = h;
        } };
      })();
      return Wi(r, i, { get() {
        let d = a.call(this);
        return d === void 0 && (d = o(this), (d !== null || this.hasUpdated) && l.call(this, d)), d;
      } });
    }
  };
}
function At(e) {
  const t = e.trim().replace(/^\/+|\/+$/g, "");
  return t === "" ? "" : `/${t}`;
}
function Qr(e) {
  return !(e != null && e.prefix) || typeof e.prefix != "string" ? null : At(e.prefix);
}
function Ki() {
  if (typeof document > "u")
    return null;
  const e = document.getElementById("app-shell"), t = Qr(e == null ? void 0 : e.panelConfig);
  if (t !== null)
    return t;
  const r = e == null ? void 0 : e.getAttribute("panel-prefix");
  return typeof r == "string" && r !== "" ? At(r) : null;
}
function Gi() {
  var t;
  if (typeof document > "u")
    return null;
  const e = (t = document.querySelector('meta[name="fastpanel-prefix"]')) == null ? void 0 : t.getAttribute("content");
  return typeof e != "string" || e === "" ? null : At(e);
}
function Ji() {
  if (typeof window > "u")
    return null;
  const e = window.Panelume;
  return Qr(e == null ? void 0 : e.panelConfig) ?? (typeof (e == null ? void 0 : e.prefix) == "string" ? At(e.prefix) : null);
}
function Xr(e) {
  if (typeof e != "string" || e.trim() === "")
    return "/admin";
  const t = At(e);
  return t === "" ? "/" : t;
}
function Ut(e = "/admin") {
  return Ki() ?? Gi() ?? Ji() ?? Xr(e);
}
function T(e, t = "/admin") {
  if (/^(https?:)?\/\//.test(e))
    return e;
  const r = e.startsWith("/") ? e : `/${e}`, i = Ut(t);
  return i !== "/" && (r === i || r.startsWith(`${i}/`)) ? r : r.startsWith("/api/") || r.startsWith("/schema/") || r.startsWith("/panel/") ? i === "/" ? r : `${i}${r}` : r;
}
function Qi(e = "/admin") {
  return T("/panel/config", e);
}
const Xi = /* @__PURE__ */ new Set([
  "FP_AUTHENTICATION_REQUIRED",
  "FP_PANEL_ACCESS_DENIED",
  "FP_OPERATION_FORBIDDEN",
  "FP_VALIDATION_FAILED",
  "FP_UNSUPPORTED_SCHEMA_VERSION",
  "FP_STATE_CONFLICT"
]);
function rr(e) {
  return typeof e == "object" && e !== null && !Array.isArray(e);
}
function We(e) {
  return typeof e == "string" ? e : void 0;
}
function Yi(e) {
  return typeof e == "string" && Xi.has(e) ? e : void 0;
}
function kr(e) {
  if (!rr(e)) return;
  const t = Object.entries(e).filter(
    (r) => Array.isArray(r[1]) && r[1].every((i) => typeof i == "string")
  );
  return t.length > 0 ? Object.fromEntries(t) : void 0;
}
function Zi(e) {
  var r;
  return ((r = e == null ? void 0 : e.split(";", 1)[0]) == null ? void 0 : r.trim().toLowerCase()) === "application/problem+json";
}
class ne {
  constructor(t) {
    this.baseUrl = t ? Xr(t) : null;
  }
  static fromPanelConfig(t) {
    return new ne(t.prefix || "/admin");
  }
  async fetchJson(t, r, i = 15e3) {
    var d, h, f;
    const s = new AbortController(), o = setTimeout(() => s.abort(), i), a = this.buildUrl(t), l = ((d = document.querySelector('meta[name="csrf-token"]')) == null ? void 0 : d.getAttribute("content")) ?? "";
    try {
      const u = await fetch(a, {
        ...r,
        signal: s.signal,
        credentials: "include",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
          "X-Requested-With": "XMLHttpRequest",
          "X-CSRF-TOKEN": l,
          ...r == null ? void 0 : r.headers
        }
      });
      if (!u.ok) {
        const y = await u.json().catch(() => {
        }), S = rr(y) ? y : {}, v = ((f = (h = u.headers) == null ? void 0 : h.get) == null ? void 0 : f.call(h, "content-type")) ?? "";
        return Zi(v) ? { error: this.classifyProblem(u.status, u.statusText, S) } : {
          error: this.classifyError(
            u.status,
            We(S.message) ?? u.statusText,
            kr(S.errors)
          )
        };
      }
      return { data: await u.json() };
    } catch (u) {
      return u instanceof DOMException && u.name === "AbortError" ? { error: { status: 0, message: "Request timed out.", retryable: !0 } } : { error: { status: 0, message: "Network error. Check your connection.", retryable: !0 } };
    } finally {
      clearTimeout(o);
    }
  }
  async get(t) {
    return this.fetchJson(t);
  }
  async post(t, r) {
    return this.fetchJson(t, { method: "POST", body: JSON.stringify(r) });
  }
  async patch(t, r) {
    return this.fetchJson(t, { method: "PATCH", body: JSON.stringify(r) });
  }
  async put(t, r) {
    return this.fetchJson(t, { method: "PUT", body: JSON.stringify(r) });
  }
  async delete(t) {
    return this.fetchJson(t, { method: "DELETE" });
  }
  classifyError(t, r, i) {
    const s = t === 0 || t >= 500 || t === 429;
    return { status: t, message: r, retryable: s, errors: i };
  }
  classifyProblem(t, r, i) {
    const s = We(i.type), o = We(i.title), a = We(i.detail), l = We(i.instance), d = Yi(i.code), h = We(i.request_id), f = kr(i.errors), u = rr(i.current) ? i.current : void 0;
    return {
      status: t,
      ...s === void 0 ? {} : { type: s },
      ...o === void 0 ? {} : { title: o },
      ...a === void 0 ? {} : { detail: a },
      ...l === void 0 ? {} : { instance: l },
      ...d === void 0 ? {} : { code: d },
      ...h === void 0 ? {} : { request_id: h },
      message: We(i.message) ?? a ?? r,
      retryable: d === void 0 && (t >= 500 || t === 429),
      ...f === void 0 ? {} : { errors: f },
      ...u === void 0 ? {} : { current: u }
    };
  }
  buildUrl(t) {
    if (/^(https?:)?\/\//.test(t))
      return t;
    const r = t.startsWith("/") ? t : `/${t}`;
    return this.baseUrl !== null ? r === this.baseUrl || r.startsWith(`${this.baseUrl}/`) ? r : r.startsWith("/api/") || r.startsWith("/schema/") || r.startsWith("/panel/") ? `${this.baseUrl}${r}` : r : T(r);
  }
}
class cr {
  constructor(t, r) {
    this._attempts = 0, this._timer = null, this._config = {
      maxAttempts: (r == null ? void 0 : r.maxAttempts) ?? 5,
      baseDelayMs: (r == null ? void 0 : r.baseDelayMs) ?? 500,
      maxDelayMs: (r == null ? void 0 : r.maxDelayMs) ?? 1e4
    }, t.addController(this);
  }
  get attempts() {
    return this._attempts;
  }
  get hasMoreAttempts() {
    return this._attempts < this._config.maxAttempts;
  }
  get delay() {
    return Math.min(
      this._config.baseDelayMs * Math.pow(2, this._attempts),
      this._config.maxDelayMs
    );
  }
  reset() {
    this._attempts = 0, this._timer && (clearTimeout(this._timer), this._timer = null);
  }
  retry(t) {
    this.hasMoreAttempts && (this._attempts++, this._timer = setTimeout(() => {
      t();
    }, this.delay));
  }
  hostDisconnected() {
    this._timer && clearTimeout(this._timer);
  }
}
const es = {
  "app.name": "Panelume",
  "table.records": "{count} records",
  "table.records.one": "{count} record",
  "table.search": "Search all resources...",
  "table.export_csv": "Export CSV",
  "table.no_records": "No records found",
  "table.no_records_hint": "Try adjusting your search or filters.",
  "table.per_page": "Per page:",
  "table.page_of": "Page {page} of {total}",
  "table.selected": "{count} selected",
  "table.loading": "Loading...",
  "table.error": "Error loading data",
  "table.retry": "Retry",
  "dashboard.widgets": "{count} widgets",
  "dashboard.edit_layout": "Edit Layout",
  "dashboard.done_editing": "Done Editing",
  "dashboard.drag_hint": "Drag widgets to reorder",
  "dashboard.all_hidden": 'All widgets are hidden. Click "Edit Layout" to show them again.',
  "dashboard.loading": "Loading dashboard...",
  "form.loading": "Loading form...",
  "form.select_placeholder": "Select...",
  "form.save": "Save",
  "form.cancel": "Cancel",
  "form.delete": "Delete",
  "form.confirm_delete": "Are you sure you want to delete this record?",
  "form.required": "This field is required",
  "form.validation_error": "Please fix the errors below.",
  "form.file_upload": "Upload file",
  "form.drag_drop": "Drag and drop files here, or click to select",
  "data.loading": "Loading...",
  "data.load_error": "Failed to load data",
  "data.retry": "Retry",
  "schema.load_error": "Failed to load page configuration",
  "schema.load_error_hint": "The schema could not be loaded. Please try again.",
  "theme.light": "☀ Light",
  "theme.dark": "🌙 Dark",
  "plugins.title": "Plugins",
  "plugins.enabled": "Plugin enabled",
  "plugins.disabled": "Plugin disabled",
  "plugins.toggle_error": "Failed to toggle plugin.",
  "nav.back": "Back to {resource}",
  "toast.error": "Error",
  "network.error": "Network error. Check your connection.",
  "request.timeout": "Request timed out.",
  "locale.switcher_label": "Language",
  "locale.en": "English",
  "locale.tr": "Türkçe",
  "locale.de": "Deutsch",
  "locale.fr": "Français",
  "action.create": "Create",
  "action.edit": "Edit",
  "action.delete": "Delete",
  "action.save": "Save",
  "action.cancel": "Cancel",
  "action.confirm": "Confirm",
  "action.search": "Search",
  "action.reset": "Reset",
  "action.clear": "Clear",
  "action.export": "Export",
  "action.import": "Import",
  "action.bulk_delete": "Delete Selected",
  "general.welcome": "Welcome",
  "general.profile": "Profile",
  "general.settings": "Settings",
  "general.language": "Language",
  "general.error": "An error occurred.",
  "general.success": "Operation completed successfully.",
  "general.loading": "Loading...",
  "calendar.title": "Calendar",
  "calendar.create_event": "Create Event",
  "calendar.edit_event": "Edit Event",
  "calendar.delete_event": "Delete Event",
  "calendar.day": "Day",
  "calendar.week": "Week",
  "calendar.month": "Month",
  "permission.title": "Permissions",
  "permission.roles": "Roles",
  "permission.users": "Users",
  "search.placeholder": "Search all resources...",
  "search.no_results": "No results found",
  "search.searching": "Searching...",
  "offline.banner": "Connection lost. Changes will not be saved.",
  "notifications.title": "Notifications",
  "notifications.unread": "Notifications, {count} unread",
  "notifications.mark_all_read": "Mark all as read",
  "notifications.loading": "Loading…",
  "notifications.empty": "No notifications yet",
  "notifications.dismiss": "Dismiss notification",
  "form.options_loading": "Loading options…",
  "form.options_failed": "Options could not be loaded.",
  "form.options_wait": "Dependent options must load before saving this field."
}, ts = {
  "app.name": "Panelume",
  "table.records": "{count} kayıt",
  "table.search": "Tüm kaynaklarda ara...",
  "table.export_csv": "CSV Dışa Aktar",
  "table.no_records": "Kayıt bulunamadı",
  "table.no_records_hint": "Arama veya filtreleri değiştirmeyi deneyin.",
  "table.per_page": "Sayfa başına:",
  "table.page_of": "Sayfa {page} / {total}",
  "table.selected": "{count} seçili",
  "table.loading": "Yükleniyor...",
  "table.error": "Veri yüklenirken hata oluştu",
  "table.retry": "Tekrar Dene",
  "dashboard.widgets": "{count} widget",
  "dashboard.edit_layout": "Düzeni Düzenle",
  "dashboard.done_editing": "Düzenleme Bitti",
  "dashboard.drag_hint": "Widget'ları sürükleyerek sıralayın",
  "dashboard.all_hidden": `Tüm widget'lar gizli. Göstermek için "Düzeni Düzenle"ye tıklayın.`,
  "dashboard.loading": "Dashboard yükleniyor...",
  "form.loading": "Form yükleniyor...",
  "form.select_placeholder": "Seçin...",
  "form.save": "Kaydet",
  "form.cancel": "İptal",
  "form.delete": "Sil",
  "form.confirm_delete": "Bu kaydı silmek istediğinize emin misiniz?",
  "form.required": "Bu alan zorunludur",
  "form.validation_error": "Lütfen aşağıdaki hataları düzeltin.",
  "form.file_upload": "Dosya yükle",
  "form.drag_drop": "Dosyaları buraya sürükleyin veya seçmek için tıklayın",
  "data.loading": "Yükleniyor...",
  "data.load_error": "Veri yüklenemedi",
  "data.retry": "Tekrar Dene",
  "schema.load_error": "Sayfa yapılandırması yüklenemedi",
  "schema.load_error_hint": "Şema yüklenemedi. Lütfen tekrar deneyin.",
  "theme.light": "☀ Açık",
  "theme.dark": "🌙 Koyu",
  "plugins.title": "Eklentiler",
  "plugins.enabled": "Eklenti etkinleştirildi",
  "plugins.disabled": "Eklenti devre dışı bırakıldı",
  "plugins.toggle_error": "Eklenti durumu değiştirilemedi.",
  "nav.back": "{resource} sayfasına dön",
  "toast.error": "Hata",
  "network.error": "Ağ hatası. Bağlantınızı kontrol edin.",
  "request.timeout": "İstek zaman aşımına uğradı.",
  "locale.switcher_label": "Dil",
  "locale.en": "English",
  "locale.tr": "Türkçe",
  "locale.de": "Deutsch",
  "locale.fr": "Français",
  "action.create": "Oluştur",
  "action.edit": "Düzenle",
  "action.delete": "Sil",
  "action.save": "Kaydet",
  "action.cancel": "İptal",
  "action.confirm": "Onayla",
  "action.search": "Ara",
  "action.reset": "Sıfırla",
  "action.clear": "Temizle",
  "action.export": "Dışa Aktar",
  "action.import": "İçe Aktar",
  "action.bulk_delete": "Seçilileri Sil",
  "general.welcome": "Hoş Geldiniz",
  "general.profile": "Profil",
  "general.settings": "Ayarlar",
  "general.language": "Dil",
  "general.error": "Bir hata oluştu.",
  "general.success": "İşlem başarıyla tamamlandı.",
  "general.loading": "Yükleniyor...",
  "calendar.title": "Takvim",
  "calendar.create_event": "Etkinlik Oluştur",
  "calendar.edit_event": "Etkinlik Düzenle",
  "calendar.delete_event": "Etkinlik Sil",
  "calendar.day": "Gün",
  "calendar.week": "Hafta",
  "calendar.month": "Ay",
  "permission.title": "İzinler",
  "permission.roles": "Roller",
  "permission.users": "Kullanıcılar",
  "search.placeholder": "Tüm kaynaklarda ara...",
  "search.no_results": "Sonuç bulunamadı",
  "search.searching": "Aranıyor...",
  "offline.banner": "Bağlantı kesildi. Değişiklikler kaydedilmeyecek.",
  "notifications.title": "Bildirimler",
  "notifications.unread": "Bildirimler, {count} okunmamış",
  "notifications.mark_all_read": "Tümünü Okundu İşaretle",
  "notifications.loading": "Yükleniyor...",
  "notifications.empty": "Henüz bildirim yok",
  "notifications.dismiss": "Bildirimi kapat",
  "form.options_loading": "Seçenekler yükleniyor…",
  "form.options_failed": "Seçenekler yüklenemedi.",
  "form.options_wait": "Kaydetmeden önce bu alanın seçenekleri yüklenmelidir."
}, Yr = "fp-locale", zt = "en", ce = { en: es, tr: ts };
let St = is();
const Sr = ce[zt] ?? {};
let rs = [];
function is() {
  var i, s, o;
  const e = localStorage.getItem(Yr);
  if (e && ce[e]) return e;
  const t = (s = (i = document.querySelector("html")) == null ? void 0 : i.getAttribute("lang")) == null ? void 0 : s.slice(0, 2);
  if (t && ce[t]) return t;
  const r = (o = navigator.language) == null ? void 0 : o.slice(0, 2);
  return r && ce[r] ? r : zt;
}
const ss = /* @__PURE__ */ new Set(["Adlm", "Arab", "Hebr", "Mand", "Nkoo", "Rohg", "Samr", "Syrc", "Thaa"]);
function Cr(e, t) {
  try {
    return new Intl.PluralRules(e.replaceAll("_", "-")).select(t);
  } catch {
    return new Intl.PluralRules(zt).select(t);
  }
}
function os(e) {
  try {
    const t = new Intl.Locale(e.replaceAll("_", "-")).maximize().script;
    return t && ss.has(t) ? "rtl" : "ltr";
  } catch {
    return "ltr";
  }
}
function $(e, t) {
  const r = ce[St] ?? {}, i = t == null ? void 0 : t.count, s = typeof i == "number" && Number.isFinite(i), o = s ? r[e + "." + Cr(St, i)] : void 0, a = s ? Sr[e + "." + Cr(zt, i)] : void 0, l = o ?? r[e] ?? a ?? Sr[e] ?? e;
  return t ? l.replaceAll(/\{([\w-]+)\}|:([\w-]+)/g, (d, h, f) => {
    const u = h ?? f;
    return Object.hasOwn(t, u) ? String(t[u]) : d;
  }) : l;
}
function Zr(e) {
  ce[e] || console.warn(`[i18n] Locale "${e}" has no frontend translations. Falling back.`), St = e, localStorage.setItem(Yr, e);
  const t = document.querySelector("html");
  t == null || t.setAttribute("lang", e), t == null || t.setAttribute("dir", os(e)), rs.forEach((r) => r(e)), document.dispatchEvent(new CustomEvent("locale-changed", {
    detail: { locale: e },
    bubbles: !0
  }));
}
function as() {
  return St;
}
async function ir(e) {
  if (!ce[e])
    try {
      const t = await fetch(T(`/api/translations/${e}`));
      if (!t.ok)
        throw new Error(`HTTP ${t.status}`);
      const r = await t.json();
      ce[e] = r;
    } catch (t) {
      console.warn(`[i18n] Failed to load translations for "${e}" from API:`, t), ce[e] = {};
    }
}
async function ns(e) {
  if (e != null && e.availableLocales) {
    const r = Object.keys(e.availableLocales);
    for (const i of r)
      if (!ce[i] && i !== zt)
        try {
          await ir(i);
        } catch {
        }
  }
  const t = (e == null ? void 0 : e.serverLocale) || St;
  ce[t] || await ir(t), Zr(t);
}
var ls = Object.defineProperty, ds = Object.getOwnPropertyDescriptor, he = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? ds(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && ls(t, r, s), s;
};
const Er = [
  "var(--fp-primary-color, #3b82f6)",
  "var(--fp-success-color, #22c55e)",
  "var(--fp-error-color, #ef4444)",
  "var(--fp-warning-color, #f59e0b)",
  "var(--fp-chart-accent-violet, #8b5cf6)",
  "var(--fp-chart-accent-cyan, #06b6d4)"
];
let Q = class extends x {
  constructor() {
    super(...arguments), this.api = new ne(), this.retry = new cr(this, { maxAttempts: 5, baseDelayMs: 500 }), this.dashboardUrl = "", this.initialWidgets = [], this._state = "initial", this._error = null, this._widgets = [], this._editMode = !1, this._filtersSchema = [], this._filterValues = {}, this._dirtyFilters = !1, this._applyingFilters = !1;
  }
  async connectedCallback() {
    super.connectedCallback(), this.initialWidgets.length > 0 && (this._widgets = this.initialWidgets, this._state = "populated"), await this.load();
  }
  async load() {
    var s, o;
    if (this._state = this._widgets.length > 0 ? "reloading" : "loading", this._error = null, !this.dashboardUrl) {
      this._state = "error", this._error = { status: 0, message: "dashboard-url attribute not set.", retryable: !1 }, this.dispatchEvent(new CustomEvent("error", { detail: { message: this._error.message } }));
      return;
    }
    const t = Object.keys(this._filterValues).some((a) => this._filterValues[a] !== "") ? `${this.dashboardUrl}?filters=${encodeURIComponent(JSON.stringify(this._filterValues))}` : this.dashboardUrl, r = await this.api.fetchJson(t);
    if (r.error) {
      this._state = "error", this._error = r.error, r.error.retryable && (this.retry.reset(), this.retry.retry(() => this.load())), this.dispatchEvent(new CustomEvent("error", { detail: { message: r.error.message } }));
      return;
    }
    this._widgets = ((s = r.data) == null ? void 0 : s.widgets) ?? [], (o = r.data) != null && o.filtersSchema && (this._filtersSchema = r.data.filtersSchema, !this._dirtyFilters && r.data.filters && (this._filterValues = { ...r.data.filters, ...this._filterValues })), this.retry.reset(), this._dirtyFilters = !1, this._applyingFilters = !1;
    const i = this._widgets.filter((a) => a.width > 0);
    this._state = i.length > 0 ? "populated" : "empty", this.dispatchEvent(new CustomEvent("load"));
  }
  _onFilterInput(e, t) {
    this._filterValues = { ...this._filterValues, [e]: t }, this._dirtyFilters = !0;
  }
  async _applyFilters() {
    this._applyingFilters = !0, await this.load();
  }
  _resetFilters() {
    const e = {};
    for (const t of this._filtersSchema)
      t.default != null && t.default !== "" ? e[t.name] = String(t.default) : e[t.name] = "";
    this._filterValues = e, this._dirtyFilters = !0, this._applyFilters();
  }
  _toggleEditMode() {
    this._editMode = !this._editMode;
  }
  // @ts-expect-error - reserved for future use
  _formatTime(e) {
    try {
      const t = new Date(e);
      return isNaN(t.getTime()) ? e : t.toLocaleDateString();
    } catch {
      return e;
    }
  }
  _renderCard(e, t, r) {
    const i = e.width > 1 ? `width-${Math.min(e.width, 4)}` : "";
    return n`
            <div class="widget-card ${i}${r ? ` widget-${r}` : ""}" part="widget">
                <div part="widget-header" class="widget-header">
                    <div part="widget-title" class="widget-label">${e.label}</div>
                </div>
                <div part="widget-body" class="widget-body">
                    ${t}
                </div>
            </div>
        `;
  }
  _renderSkeleton() {
    return n`
            <div class="loading-skeleton">
                <div class="skeleton-row skeleton-title"></div>
                <div class="skeleton-row skeleton-value"></div>
                <div class="skeleton-row skeleton-detail"></div>
            </div>
        `;
  }
  _renderError() {
    var e;
    return n`
            <div part="error" class="error-card">
                <div class="error-title">${$("data.load_error")}</div>
                <div class="error-detail">${((e = this._error) == null ? void 0 : e.message) || $("general.error")}</div>
                <button class="btn-retry" @click=${this.load}>${$("data.retry")}</button>
            </div>
        `;
  }
  _renderEmpty() {
    return n`
            <div part="toolbar" class="toolbar">
                <div part="toolbar-title" class="toolbar-title">${$("dashboard.widgets", { count: 0 })}</div>
                <div part="toolbar-actions" class="toolbar-actions"><slot name="toolbar-actions"></slot>
                    <button part="edit" class="btn-edit" @click=${this._toggleEditMode}>
                        ${this._editMode ? $("dashboard.done_editing") : $("dashboard.edit_layout")}
                    </button>
                </div>
            </div>
            <div class="state-container">
                <div class="hidden-widgets">${$("dashboard.all_hidden")}</div>
            </div>
        `;
  }
  _renderToolbar() {
    return n`
            <div part="toolbar" class="toolbar">
                <div part="toolbar-title" class="toolbar-title">${$("dashboard.widgets", { count: this._widgets.length })}</div>
                <div part="toolbar-actions" class="toolbar-actions"><slot name="toolbar-actions"></slot>
                    <button part="edit" class="btn-edit ${this._editMode ? "active" : ""}" @click=${this._toggleEditMode}>
                        ${this._editMode ? $("dashboard.done_editing") : $("dashboard.edit_layout")}
                    </button>
                </div>
            </div>
            ${this._editMode ? n`<div class="drag-hint">${$("dashboard.drag_hint")}</div>` : ""}
        `;
  }
  _renderStatWidget(e) {
    const t = e.value ?? "—";
    return this._renderCard(e, n`
            <div class="stat-layout">
                ${e.icon ? n`
                    <span class="stat-icon">
                        ${e.icon}
                    </span>
                ` : ""}
                <div>
                    <div class="widget-stat-value">${t}</div>
                    ${e.trend ? n`<div class="widget-stat-trend">${e.trend}</div>` : ""}
                </div>
            </div>
        `);
  }
  _renderRecentRecordsWidget(e) {
    const t = e.records || [];
    return t.length === 0 ? this._renderCard(e, n`<div class="widget-stat-trend empty-records">No records</div>`) : this._renderCard(e, n`
            ${t.map((r) => n`
                <div class="widget-record">
                    <span class="widget-record-name">${r[e.displayField || "name"] ?? "—"}</span>
                    <span class="widget-record-date">${r.created_at ? new Date(String(r.created_at)).toLocaleDateString() : ""}</span>
                </div>
            `)}
        `);
  }
  _renderChartWidget(e) {
    if (!(e.datasets && e.datasets.length > 0 && e.labels && e.labels.length > 0))
      return this._renderCard(e, n`<div class="empty-widget">No data</div>`);
    const r = e.chartType === "line" ? "line" : e.chartType === "pie" ? "pie" : e.chartType === "doughnut" ? "doughnut" : "bar";
    if (r === "pie" || r === "doughnut")
      return this._renderCard(e, this._renderPieDataset(e, r === "doughnut"), "chart");
    const i = Math.max(...e.datasets.flatMap((o) => o.data)), s = Er;
    return this._renderCard(e, n`
            <div class="bar-chart" data-fp-chart=${r}>
                ${e.datasets.map((o, a) => n`
                    <div>
                        <div class="chart-series-label">${o.label}</div>
                        ${r === "line" ? this._renderLineDataset(o, i, o.color || s[a % s.length]) : n`
                        <div class="chart-bars">
                            ${o.data.map((l, d) => n`
                                <div class="chart-category">
                                    <span class="chart-value">${l}</span>
                                    <div class="chart-bar" part="chart-bar" style=${P({ "--fp-chart-bar-height": (i > 0 ? l / i * 40 : 0) + "px", "--fp-chart-series-color": o.color || s[a % s.length] })}></div>
                                </div>
                            `)}
                        </div>
                        ${e.labels ? n`
                            <div class="chart-labels">
                                ${e.labels.map((l) => n`
                                    <div class="chart-label">${l}</div>
                                `)}
                            </div>
                        ` : ""}
                        `}
                        ${r === "line" && e.labels ? n`
                            <div class="chart-labels">
                                ${e.labels.map((l) => n`
                                    <div class="chart-label">${l}</div>
                                `)}
                            </div>
                        ` : ""}
                    </div>
                `)}
            </div>
        `, "chart");
  }
  /** Phase 14 — SVG pie / doughnut (no Chart.js). */
  _renderPieDataset(e, t) {
    const r = e.datasets[0], i = r.data.map((v) => Math.max(0, Number(v) || 0)), s = i.reduce((v, I) => v + I, 0), a = [...r.colors ?? (r.color ? [r.color] : []), ...Er], l = e.labels ?? i.map((v, I) => `#${I + 1}`);
    if (s <= 0)
      return n`<div class="empty-widget">No data</div>`;
    const d = 120, h = d / 2, f = d / 2, u = d / 2 - 2, _ = t ? u * 0.55 : 0;
    let y = -Math.PI / 2;
    const S = [];
    for (let v = 0; v < i.length; v++) {
      const I = i[v];
      if (I <= 0) continue;
      const R = I / s * Math.PI * 2, E = y, W = y + R;
      y = W;
      const A = h + u * Math.cos(E), me = f + u * Math.sin(E), ge = h + u * Math.cos(W), Ie = f + u * Math.sin(W), Ce = R > Math.PI ? 1 : 0;
      let Ee;
      if (t) {
        const Pt = h + _ * Math.cos(E), Rt = f + _ * Math.sin(E), te = h + _ * Math.cos(W), st = f + _ * Math.sin(W);
        Ee = `M ${A} ${me} A ${u} ${u} 0 ${Ce} 1 ${ge} ${Ie} L ${te} ${st} A ${_} ${_} 0 ${Ce} 0 ${Pt} ${Rt} Z`;
      } else R >= Math.PI * 2 - 1e-3 ? Ee = `M ${h - u} ${f} A ${u} ${u} 0 1 1 ${h + u} ${f} A ${u} ${u} 0 1 1 ${h - u} ${f} Z` : Ee = `M ${h} ${f} L ${A} ${me} A ${u} ${u} 0 ${Ce} 1 ${ge} ${Ie} Z`;
      S.push({ d: Ee, color: a[v % a.length], label: l[v] ?? `#${v + 1}`, value: I });
    }
    return n`
            <div class="pie-chart" data-fp-chart=${t ? "doughnut" : "pie"}>
                <svg width=${d} height=${d} viewBox="0 0 ${d} ${d}" role="img" aria-label=${e.label}>
                    ${S.map((v) => n`<path d=${v.d} fill=${v.color} stroke="var(--fp-card-bg, #fff)" stroke-width="1" />`)}
                </svg>
                <div part="chart-legend" class="pie-legend" data-fp-pie-legend>
                    ${S.map((v) => n`
                        <span class="pie-legend-item">
                            <span class="pie-swatch" style=${P({ "--fp-chart-series-color": v.color })}></span>
                            ${v.label} (${v.value})
                        </span>
                    `)}
                </div>
            </div>
        `;
  }
  /** Phase 14 — compact table widget. */
  _renderTableWidget(e) {
    const t = e.columns ?? [], r = e.rows ?? [];
    return t.length === 0 || r.length === 0 ? this._renderCard(e, n`<div class="empty-table">No records</div>`, "table") : this._renderCard(e, n`
            <div class="widget-table-scroll" data-fp-table-widget>
                <table class="widget-table">
                    <thead>
                        <tr>${t.map((i) => n`<th>${i.label || i.name}</th>`)}</tr>
                    </thead>
                    <tbody>
                        ${r.map((i) => n`
                            <tr>
                                ${t.map((s) => n`<td>${i[s.name] ?? "—"}</td>`)}
                            </tr>
                        `)}
                    </tbody>
                </table>
            </div>
        `, "table");
  }
  _renderLineDataset(e, t, r) {
    const o = Math.max(e.data.length, 1), a = e.data.map((l, d) => {
      const h = o === 1 ? 120 : d / (o - 1) * 240, f = t > 0 ? 60 - l / t * 56 - 2 : 58;
      return `${h},${f}`;
    }).join(" ");
    return n`<svg data-fp-line-chart width="100%" height=${60} viewBox="0 0 ${240} ${60}" preserveAspectRatio="none" role="img" aria-label=${e.label}>
            <polyline fill="none" stroke=${r} stroke-width="2" points=${a} />
            ${e.data.map((l, d) => {
      const h = o === 1 ? 120 : d / (o - 1) * 240, f = t > 0 ? 60 - l / t * 56 - 2 : 58;
      return n`<circle cx=${h} cy=${f} r="2.5" fill=${r} />`;
    })}
        </svg>`;
  }
  _renderRecentActionsWidget(e) {
    const t = e.activities || [];
    return t.length === 0 ? this._renderCard(e, n`<div class="empty-widget">No recent activity</div>`) : this._renderCard(e, n`
            <div class="activity-list">
                ${t.map((r) => n`
                    <div class="activity-item">
                        <span class="activity-icon">
                            ${(r.resource || "?").charAt(0).toUpperCase()}
                        </span>
                        <div class="activity-details">
                            <div class="activity-title">${r.label}: ${r.title}</div>
                            <div class="activity-time">${r.time}</div>
                        </div>
                        ${r.url ? n`<a class="activity-link" href=${r.url}>View</a>` : ""}
                    </div>
                `)}
            </div>
        `);
  }
  _renderWidget(e) {
    switch (e.type) {
      case "stat":
        return this._renderStatWidget(e);
      case "recent_records":
        return this._renderRecentRecordsWidget(e);
      case "chart":
        return this._renderChartWidget(e);
      case "table":
        return this._renderTableWidget(e);
      case "recent_actions":
        return this._renderRecentActionsWidget(e);
      default:
        return this._renderCard(e, n`
                    <div class="widget-type">${e.type}</div>
                `);
    }
  }
  /** Phase 14 — shared dashboard filters bar (deferred apply). */
  _renderFiltersBar() {
    return this._filtersSchema.length === 0 ? null : n`
            <div part="filters" class="filters-bar" data-fp-dashboard-filters>
                ${this._filtersSchema.map((e) => {
      const t = this._filterValues[e.name] ?? "";
      return e.type === "daterange" ? n`
                            <div part="filter" class="filter-field">
                                <label>${e.label || e.name}</label>
                                <input type="date"
                                    data-fp-filter=${e.name}
                                    .value=${t}
                                    @input=${(r) => this._onFilterInput(e.name, r.target.value)} />
                            </div>
                        ` : e.type === "select" && e.options ? n`
                            <div part="filter" class="filter-field">
                                <label>${e.label || e.name}</label>
                                <select data-fp-filter=${e.name}
                                    @change=${(r) => this._onFilterInput(e.name, r.target.value)}>
                                    <option value="">—</option>
                                    ${Object.entries(e.options).map(([r, i]) => n`
                                        <option value=${r} ?selected=${t === r}>${i}</option>
                                    `)}
                                </select>
                            </div>
                        ` : n`
                        <div part="filter" class="filter-field">
                            <label>${e.label || e.name}</label>
                            <input type="text"
                                data-fp-filter=${e.name}
                                .value=${t}
                                @input=${(r) => this._onFilterInput(e.name, r.target.value)} />
                        </div>
                    `;
    })}
                <div part="filter-actions" class="filter-actions">
                    <button class="btn-reset" data-fp-filters-reset
                        ?disabled=${!this._dirtyFilters && !Object.values(this._filterValues).some((e) => e !== "")}
                        @click=${this._resetFilters}>${$("general.reset") || "Reset"}</button>
                    <button class="btn-apply" data-fp-filters-apply
                        ?disabled=${!this._dirtyFilters || this._applyingFilters}
                        @click=${this._applyFilters}>${this._applyingFilters ? "…" : $("general.apply") || "Apply"}</button>
                </div>
            </div>
        `;
  }
  _renderWidgets() {
    return n`
            <div class="widget-grid" part="grid">
                ${this._widgets.map((e) => this._renderWidget(e))}
            </div>
        `;
  }
  render() {
    return this._state === "initial" || this._state === "loading" ? this._renderSkeleton() : this._state === "error" ? this._renderError() : this._state === "empty" ? n`${this._renderToolbar()}${this._renderFiltersBar()}${this._renderEmpty()}` : n`
            ${this._renderToolbar()}
            ${this._renderFiltersBar()}
            ${this._renderWidgets()}
        `;
  }
};
Q.styles = w`
        :host {
            display: block;
            font-family: var(--fp-font-family, system-ui, sans-serif);
            color: var(--fp-text-color, #1e293b);
        }
        .toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
            gap: 12px;
        }
        .toolbar-title {
            font-size: 1.25rem;
            font-weight: 600;
        }
        .toolbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-edit {
            padding: 6px 16px;
            background: var(--fp-primary-color, #3b82f6);
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
            white-space: nowrap;
            transition: background 0.15s;
        }
        .btn-edit:hover {
            background: var(--fp-primary-hover, #2563eb);
        }
        .btn-edit.active {
            background: var(--fp-success-color, #22c55e);
        }
        .drag-hint {
            font-size: 0.8rem;
            color: var(--fp-muted-color, #94a3b8);
            font-style: italic;
            margin-bottom: 12px;
        }
        .widget-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
        }
        @media (max-width: 1024px) {
            .widget-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .widget-grid { grid-template-columns: 1fr; }
        }
        .widget-card {
            background: var(--fp-card-bg, #fff);
            border-radius: var(--fp-radius-lg, 8px);
            box-shadow: var(--fp-shadow-sm, 0 1px 3px rgba(0,0,0,0.08));
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .widget-card.width-2 { grid-column: span 2; }
        .widget-card.width-3 { grid-column: span 3; }
        .widget-card.width-4 { grid-column: span 4; }
        .widget-card.widget-chart { grid-row: span 2; }
        .widget-header {
            padding: 12px 16px;
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
        }
        .widget-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--fp-muted-color, #94a3b8);
        }
        .widget-body {
            padding: 16px;
            flex: 1;
        }
        .widget-stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--fp-text-color, #1e293b);
            margin-bottom: 4px;
        }
        .widget-stat-trend {
            font-size: 0.8rem;
            color: var(--fp-muted-color, #94a3b8);
        }
        .widget-record {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
            font-size: 0.85rem;
        }
        .widget-record:last-child { border-bottom: none; }
        .widget-record-name { color: var(--fp-text-color, #1e293b); }
        .widget-record-date { color: var(--fp-muted-color, #94a3b8); font-size: 0.75rem; }
        .state-container {
            padding: 40px;
            text-align: center;
        }
        .loading-skeleton {
            padding: 20px;
        }
        .skeleton-row {
            height: 20px;
            margin-bottom: 16px;
            background: linear-gradient(90deg, var(--fp-skeleton-from, #e2e8f0) 25%, var(--fp-skeleton-to, #f1f5f9) 50%, var(--fp-skeleton-from, #e2e8f0) 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
            border-radius: 4px;
        }
        .skeleton-row:last-child {
            width: 60%;
        }
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .error-card {
            max-width: 480px;
            margin: 20px auto;
            padding: 24px;
            background: var(--fp-card-bg, #fff);
            border-radius: 8px;
            box-shadow: var(--fp-shadow-md, 0 4px 6px rgba(0, 0, 0, 0.07));
            text-align: center;
        }
        .error-title {
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--fp-text-color, #1e293b);
        }
        .error-detail {
            font-size: 0.85rem;
            color: var(--fp-muted-color, #94a3b8);
            margin-bottom: 12px;
        }
        .btn-retry {
            padding: 6px 16px;
            background: var(--fp-primary-color, #3b82f6);
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .btn-retry:hover {
            background: var(--fp-primary-hover, #2563eb);
        }
        /* Phase 14 — dashboard filters */
        .filters-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 12px;
            margin-bottom: 16px;
            padding: 12px 16px;
            background: var(--fp-card-bg, #fff);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius-lg, 8px);
        }
        .filter-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
            min-width: 140px;
        }
        .filter-field label {
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--fp-muted-color, #94a3b8);
        }
        .filter-field input,
        .filter-field select {
            padding: 6px 8px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            font-size: 0.85rem;
            font-family: inherit;
            background: var(--fp-card-bg, #fff);
            color: var(--fp-text-color, #1e293b);
        }
        .filter-actions {
            display: flex;
            gap: 8px;
            margin-left: auto;
        }
        .btn-apply {
            padding: 6px 14px;
            background: var(--fp-primary-color, #3b82f6);
            color: #fff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
        }
        .btn-apply:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-reset {
            padding: 6px 12px;
            background: transparent;
            color: var(--fp-muted-color, #64748b);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
        }
        .widget-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }
        .widget-table th {
            text-align: left;
            padding: 4px 6px;
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--fp-muted-color, #94a3b8);
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
        }
        .widget-table td {
            padding: 6px;
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
            color: var(--fp-text-color, #1e293b);
        }
        .pie-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
            font-size: 0.7rem;
            color: var(--fp-muted-color, #64748b);
        }
        .pie-legend-item {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .pie-swatch {
            width: 10px;
            height: 10px;
            border-radius: 2px;
            flex-shrink: 0;
        }

        .skeleton-title {
            width: 40%;
            height: 14px;
            margin-bottom: 12px;
        }

        .skeleton-value {
            width: 60%;
            height: 28px;
            margin-bottom: 8px;
        }

        .skeleton-detail {
            width: 30%;
            height: 14px;
        }

        .hidden-widgets {
            font-size: 0.9rem;
            color: var(--fp-muted-color,#94a3b8);
        }

        .stat-layout {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .stat-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            background: var(--fp-primary-color,#3b82f6);
            color: var(--fp-text-inverse,#fff);
            font-size: 1.2rem;
        }

        .empty-records {
            text-align: center;
            padding: 12px;
        }

        .empty-widget {
            text-align: center;
            color: var(--fp-muted-color,#94a3b8);
            padding: 20px;
        }

        .bar-chart {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .chart-series-label {
            font-size: 0.75rem;
            color: var(--fp-muted-color,#94a3b8);
            margin-bottom: 4px;
        }

        .chart-bars {
            display: flex;
            align-items: end;
            gap: 4px;
            height: 60px;
        }

        .chart-category {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
        }

        .chart-value {
            font-size: 0.65rem;
            color: var(--fp-muted-color,#94a3b8);
        }

        .chart-labels {
            display: flex;
            gap: 4px;
            margin-top: 4px;
        }

        .chart-label {
            flex: 1;
            text-align: center;
            font-size: 0.6rem;
            color: var(--fp-muted-color,#94a3b8);
        }

        .pie-chart {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .empty-table {
            text-align: center;
            color: var(--fp-muted-color,#94a3b8);
            padding: 16px;
        }

        .widget-table-scroll {
            overflow-x: auto;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
        }

        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
        }

        .activity-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: var(--fp-primary-color,#3b82f6);
            color: var(--fp-text-inverse,#fff);
            font-size: 0.7rem;
            flex-shrink: 0;
        }

        .activity-details {
            flex: 1;
            min-width: 0;
        }

        .activity-title {
            font-size: 0.85rem;
            color: var(--fp-text-color,#1e293b);
        }

        .activity-time {
            font-size: 0.7rem;
            color: var(--fp-muted-color,#94a3b8);
        }

        .activity-link {
            font-size: 0.7rem;
            color: var(--fp-primary-color,#3b82f6);
            text-decoration: none;
            flex-shrink: 0;
        }

        .widget-type {
            color: var(--fp-muted-color,#94a3b8);
            font-size: 0.85rem;
        }
        .chart-bar { width: 100%; height: var(--fp-chart-bar-height); background: var(--fp-chart-series-color); border-radius: 3px 3px 0 0; transition: height 0.3s; min-height: 4px; }
        .pie-swatch { background: var(--fp-chart-series-color); }
    `;
he([
  p({ type: String, attribute: "dashboard-url" })
], Q.prototype, "dashboardUrl", 2);
he([
  p({
    attribute: "initial-widgets",
    converter: {
      fromAttribute: (e) => {
        if (!e) return [];
        try {
          return JSON.parse(e);
        } catch {
          return [];
        }
      }
    }
  })
], Q.prototype, "initialWidgets", 2);
he([
  c()
], Q.prototype, "_state", 2);
he([
  c()
], Q.prototype, "_error", 2);
he([
  c()
], Q.prototype, "_widgets", 2);
he([
  c()
], Q.prototype, "_editMode", 2);
he([
  c()
], Q.prototype, "_filtersSchema", 2);
he([
  c()
], Q.prototype, "_filterValues", 2);
he([
  c()
], Q.prototype, "_dirtyFilters", 2);
he([
  c()
], Q.prototype, "_applyingFilters", 2);
Q = he([
  k("fp-dashboard")
], Q);
function ei(e) {
  const t = e.trim();
  if (t.includes("\\") || Array.from(t).some((r) => r.charCodeAt(0) < 32 || r.charCodeAt(0) === 127))
    return null;
  if (t.startsWith("/"))
    return t.startsWith("//") ? null : t;
  if (!/^(https?:\/\/|mailto:)/i.test(t))
    return null;
  try {
    return new URL(t), t;
  } catch {
    return null;
  }
}
var cs = Object.defineProperty, ps = Object.getOwnPropertyDescriptor, qe = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? ps(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && cs(t, r, s), s;
};
let be = class extends x {
  constructor() {
    super(...arguments), this.api = new ne(), this.retry = new cr(this, { maxAttempts: 5, baseDelayMs: 500 }), this.schemaUrl = "", this.dataUrl = "", this.columns = 0, this._state = "initial", this._error = null, this._schema = null, this._data = {};
  }
  async connectedCallback() {
    super.connectedCallback(), await this.load();
  }
  async load() {
    var i;
    if (this._state = "loading", this._error = null, !this.schemaUrl || !this.dataUrl) {
      this._state = "error", this._error = { status: 0, message: "Component attributes missing: schema-url or data-url not set.", retryable: !1 }, this.dispatchEvent(new CustomEvent("error", { detail: { message: this._error.message } }));
      return;
    }
    const e = await this.api.get(this.schemaUrl);
    if (e.error) {
      this._state = "error", this._error = e.error, e.error.retryable && (this.retry.reset(), this.retry.retry(() => this.load())), this.dispatchEvent(new CustomEvent("error", { detail: { message: e.error.message } }));
      return;
    }
    this._schema = e.data, !this.columns && this._schema.gridColumns && (this.columns = this._schema.gridColumns);
    const t = await this.api.get(this.dataUrl);
    if (t.error) {
      this._state = "error", this._error = t.error, t.error.retryable && this.retry.retry(() => this.load()), this.dispatchEvent(new CustomEvent("error", { detail: { message: t.error.message } }));
      return;
    }
    this._data = ((i = t.data) == null ? void 0 : i.data) ?? {}, this.retry.reset();
    const r = this._schema.entries.some((s) => {
      const o = this._data[s.name];
      return o != null && o !== "";
    });
    this._state = r ? "populated" : "empty", this.dispatchEvent(new CustomEvent("load"));
  }
  _renderSkeleton() {
    return n`
            <div class="loading-skeleton">
                ${Array(4).fill(0).map(() => n`<div class="skeleton-row"></div>`)}
            </div>
        `;
  }
  _renderError() {
    var e;
    return n`
            <div class="error-card">
                <div class="error-title">Failed to load</div>
                <div class="error-detail">${((e = this._error) == null ? void 0 : e.message) || "An error occurred."}</div>
                <button class="btn-retry" @click=${this.load}>Retry</button>
            </div>
        `;
  }
  _renderEmpty() {
    return n`
            <div class="state-container">
                <div class="empty-marker">-</div>
                <div class="empty-title" part="empty-title">No data available</div>
            </div>
        `;
  }
  _renderEntry(e) {
    if (e.type === "separator")
      return this._renderSeparator(e);
    const t = this._data[e.name], r = t != null && t !== "";
    if (!r && e.placeholder)
      return this._renderEntryRow(e, n`<span class="placeholder">${e.placeholder}</span>`);
    if (!r)
      return this._renderEntryRow(e, n`<span class="placeholder">—</span>`);
    switch (e.type) {
      case "icon":
        return this._renderEntryRow(e, this._renderIconValue(e, t));
      case "image":
        return this._renderEntryRow(e, this._renderImageValue(e, t));
      case "date":
        return this._renderEntryRow(e, this._formatDate(e, t));
      case "url":
        return this._renderEntryRow(e, this._renderUrlValue(e, t));
      case "email":
        return this._renderEntryRow(e, this._renderEmailValue(e, t));
      case "boolean":
        return this._renderEntryRow(e, this._renderBooleanValue(e, t));
      case "color":
        return this._renderEntryRow(e, this._renderColorValue(e, t));
      case "html":
        return this._renderEntryRow(e, this._renderHtmlValue(e, t));
      default:
        return this._renderEntryRow(e, this._renderTextValue(e, t));
    }
  }
  _renderEntryRow(e, t) {
    return n`
            <div class="entry" part="entry" style=${P({ "--fp-entry-span": e.columnSpan })}>
                <div class="entry-label" part="entry-label">${e.label}</div>
                <div class="entry-value" part="entry-value">${t}</div>
                ${e.description ? n`
                    <div class="entry-description" part="entry-description">${e.description}</div>
                ` : ""}
            </div>
        `;
  }
  _renderTextValue(e, t) {
    var o;
    const r = String(t ?? "");
    if (e.badge) {
      const a = (o = e.colors) == null ? void 0 : o[r];
      return n`<span class="badge" part="badge" ?data-colored=${!!a} style=${P({ "--fp-entry-color": a })}>${r}</span>`;
    }
    const i = [];
    e.prefix && i.push(n`<span class="prefix">${e.prefix}</span>`);
    const s = e.numeric ? this._formatNumber(r) : r;
    return i.push(n`<span>${s}</span>`), e.suffix && i.push(n`<span class="suffix">${e.suffix}</span>`), e.copyable && i.push(n`<button class="copy-btn" @click=${() => this._copyToClipboard(r)} title="Copy to clipboard">Copy</button>`), n`<span class="prefix-suffix">${i}</span>`;
  }
  _renderIconValue(e, t) {
    if (e.boolean) {
      const r = t === !0 || t === "1" || t === 1 || t === "true", i = r ? e.iconTrue || "check-circle" : e.iconFalse || "x-circle";
      return n`<span class="entry-icon ${r ? "boolean-true" : "boolean-false"}">${i}</span>`;
    }
    if (e.icons) {
      const r = e.icons[String(t)] || "";
      return n`<span class="entry-icon">${r}</span>`;
    }
    return n`<span class="entry-icon">${String(t)}</span>`;
  }
  _renderImageValue(e, t) {
    const r = String(t || e.defaultImageUrl || "");
    if (!r)
      return n`<span class="placeholder">No image</span>`;
    const i = e.imageSize || e.imageWidth || 64, s = e.imageSize || e.imageHeight || 64, o = [
      "entry-image",
      e.circular ? "circular" : ""
    ].filter(Boolean).join(" "), a = { "--fp-entry-image-width": i + "px", "--fp-entry-image-height": s + "px" };
    if (e.stacked) {
      const l = e.stackedRing ?? 3;
      return n`<div class="image-stack"><img class="entry-image stacked" part="image" style=${P({ ...a, "--fp-entry-image-ring": l + "px" })} src=${r} alt=${e.label}></div>`;
    }
    return n`<img class=${o} part="image" style=${P(a)} src=${r} alt=${e.label}>`;
  }
  _renderUrlValue(e, t) {
    const r = ei(e.url || String(t || "")), i = e.labelAttribute && typeof t == "object" && t !== null ? String(t[e.labelAttribute] ?? t) : String(t || "");
    if (!r)
      return i ? n`<span>${i}</span>` : n`<span class="placeholder">—</span>`;
    const s = e.openInNewTab ? "_blank" : "_self", o = e.openInNewTab ? "noopener noreferrer" : "";
    return n`<a href=${r} target=${s} rel=${o}
            class="entry-link" part="link">${i}</a>`;
  }
  _renderEmailValue(e, t) {
    const r = String(t || "");
    if (!r) return n`<span class="placeholder">—</span>`;
    const i = e.displayLabel || r;
    return e.mailto ? n`<a href=${"mailto:" + r}
            class="entry-link" part="link">${i}</a>` : n`<span>${i}</span>`;
  }
  _renderBooleanValue(e, t) {
    var d;
    const r = t === !0 || t === 1 || t === "1" || t === "true", i = e.trueIcon || "✓", s = e.falseIcon || "✗";
    if (e.switch) {
      const h = ((d = e.colors) == null ? void 0 : d.on) || "var(--fp-primary-color,#3b82f6)";
      return n`<span class="entry-switch" part="switch" ?data-on=${r} style=${P({ "--fp-entry-color": h })}>
                <span class="entry-switch-knob"></span>
            </span>`;
    }
    const o = r ? i : s, a = String(t), l = e.colors && (e.colors[a] || e.colors[r ? "1" : "0"]) || "inherit";
    return n`<span class="entry-icon" part="icon" style=${P({ "--fp-entry-color": l })}>${o}</span>`;
  }
  _renderColorValue(e, t) {
    const r = String(t || "") || e.defaultColor || "";
    if (!r) return n`<span class="placeholder">—</span>`;
    const i = n`<span class="entry-swatch" part="swatch" style=${P({ "--fp-entry-color": r })}></span>`;
    return e.showLabel ? n`${i}<span>${r}</span>` : i;
  }
  _renderSeparator(e) {
    return e.labeled ? n`<div class="entry entry-separator" part="entry separator">
                <hr>
                <div class="separator-label">${e.label}</div>
            </div>` : n`<div class="entry entry-separator" part="entry separator">
            <hr>
        </div>`;
  }
  _renderHtmlValue(e, t) {
    const r = String(t || "");
    return r ? n`<div class="html-entry" part="html">${r}</div>` : n`<span class="placeholder">—</span>`;
  }
  _formatDate(e, t) {
    if (!t) return n`<span class="placeholder">—</span>`;
    try {
      const r = new Date(String(t));
      if (isNaN(r.getTime())) return n`<span>${String(t)}</span>`;
      const i = e.dateFormat || "YYYY-MM-DD HH:mm:ss", s = this._formatDateStr(r, i);
      return n`<span>${s}</span>`;
    } catch {
      return n`<span>${String(t)}</span>`;
    }
  }
  _formatNumber(e) {
    const t = parseFloat(e);
    return isNaN(t) ? e : t.toLocaleString();
  }
  _formatDateStr(e, t) {
    const r = {
      YYYY: String(e.getFullYear()),
      MM: String(e.getMonth() + 1).padStart(2, "0"),
      DD: String(e.getDate()).padStart(2, "0"),
      HH: String(e.getHours()).padStart(2, "0"),
      mm: String(e.getMinutes()).padStart(2, "0"),
      ss: String(e.getSeconds()).padStart(2, "0")
    };
    let i = t;
    for (const [s, o] of Object.entries(r))
      i = i.replace(s, o);
    return i;
  }
  async _copyToClipboard(e) {
    try {
      await navigator.clipboard.writeText(e);
    } catch {
      const t = document.createElement("textarea");
      t.value = e, document.body.appendChild(t), t.select(), document.execCommand("copy"), document.body.removeChild(t);
    }
  }
  render() {
    if (this._state === "initial" || this._state === "loading") return this._renderSkeleton();
    if (this._state === "error") return this._renderError();
    if (this._state === "empty" || !this._schema || !this._schema.entries.length) return this._renderEmpty();
    const e = this.columns > 1 ? `cols-${this.columns}` : "";
    return n`
            <div class="grid ${e}" part="grid">
                ${this._schema.entries.map((t) => this._renderEntry(t))}
            </div>
        `;
  }
};
be.styles = w`
        :host {
            display: block;
            font-family: var(--fp-font-family, system-ui, sans-serif);
            color: var(--fp-text-color, #1e293b);
        }
        .grid {
            display: grid;
            gap: 16px;
        }
        .grid.cols-2 { grid-template-columns: 1fr 1fr; }
        .grid.cols-3 { grid-template-columns: 1fr 1fr 1fr; }
        .grid.cols-4 { grid-template-columns: 1fr 1fr 1fr 1fr; }
        .entry {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .entry-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--fp-muted-color, #94a3b8);
        }
        .entry-value {
            font-size: 0.875rem;
            color: var(--fp-text-color, #1e293b);
            word-break: break-word;
        }
        .entry-value.prefix-suffix {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .entry-value .prefix { color: var(--fp-muted-color, #94a3b8); }
        .entry-value .suffix { color: var(--fp-muted-color, #94a3b8); }
        .entry-description {
            font-size: 0.75rem;
            color: var(--fp-muted-color, #94a3b8);
            margin-top: 0;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 10px;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            background: var(--fp-badge-bg, #e2e8f0);
            color: var(--fp-badge-color, #475569);
        }
        .copy-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: none;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 4px;
            cursor: pointer;
            padding: 1px 6px;
            font-size: 0.7rem;
            color: var(--fp-muted-color, #94a3b8);
            margin-left: 6px;
            transition: color 0.15s, border-color 0.15s;
        }
        .copy-btn:hover {
            color: var(--fp-primary-color, #3b82f6);
            border-color: var(--fp-primary-color, #3b82f6);
        }
        .entry-icon {
            display: inline-flex;
            align-items: center;
            font-size: 1.2rem;
        }
        .entry-icon.boolean-true { color: var(--fp-success-color, #22c55e); }
        .entry-icon.boolean-false { color: var(--fp-error-color, #ef4444); }
        .entry-image {
            border-radius: 4px;
            object-fit: cover;
        }
        .entry-image.circular {
            border-radius: 50%;
        }
        .entry-image.stacked {
            border: none;
            margin-left: -8px;
            box-shadow: 0 0 0 var(--fp-stacked-ring, 3px) var(--fp-card-bg, #fff);
        }
        .entry-image.stacked:first-child { margin-left: 0; }
        .placeholder {
            color: var(--fp-muted-color, #94a3b8);
            font-style: italic;
        }
        .state-container {
            padding: 40px;
            text-align: center;
        }
        .loading-skeleton { padding: 20px; }
        .skeleton-row {
            height: 20px;
            margin-bottom: 16px;
            background: linear-gradient(90deg, var(--fp-skeleton-from, #e2e8f0) 25%, var(--fp-skeleton-to, #f1f5f9) 50%, var(--fp-skeleton-from, #e2e8f0) 75%);
            background-size: 200% 100%;
            animation: shimmer 1.5s infinite;
            border-radius: 4px;
        }
        .skeleton-row:last-child { width: 60%; }
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        .error-card {
            max-width: 480px;
            margin: 20px auto;
            padding: 24px;
            background: var(--fp-card-bg, #fff);
            border-radius: 8px;
            box-shadow: var(--fp-shadow-md, 0 4px 6px rgba(0,0,0,0.07));
            text-align: center;
        }
        .error-title {
            font-weight: 600;
            margin-bottom: 4px;
            color: var(--fp-text-color, #1e293b);
        }
        .error-detail {
            font-size: 0.85rem;
            color: var(--fp-muted-color, #94a3b8);
            margin-bottom: 12px;
        }
        .btn-retry {
            padding: 6px 16px;
            background: var(--fp-primary-color, #3b82f6);
            color: var(--fp-text-inverse, #fff);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.85rem;
        }
        .btn-retry:hover {
            background: var(--fp-primary-hover, #2563eb);
        }
        .empty-marker { font-size: 2rem; margin-block-end: 8px; color: var(--fp-muted-color, #94a3b8); }
        .empty-title { font-weight: 600; margin-block-end: 4px; }
        .entry { grid-column: span var(--fp-entry-span, 1); }
        .entry-link { color: var(--fp-primary-color, #3b82f6); text-decoration: underline; }
        .badge[data-colored] { color: var(--fp-entry-color); background: color-mix(in srgb, var(--fp-entry-color), transparent 90%); }
        .entry-image { width: var(--fp-entry-image-width); height: var(--fp-entry-image-height); }
        .image-stack { display: flex; }
        .entry-image.stacked { box-shadow: 0 0 0 var(--fp-entry-image-ring) var(--fp-card-bg, #fff); }
        .entry-switch { display: inline-block; width: 36px; height: 20px; border-radius: 10px; position: relative; background: var(--fp-border-color, #e2e8f0); }
        .entry-switch[data-on] { background: var(--fp-entry-color, var(--fp-primary-color, #3b82f6)); }
        .entry-switch-knob { display: block; width: 16px; height: 16px; border-radius: 50%; background: var(--fp-text-inverse, #fff); position: absolute; inset-block-start: 2px; inset-inline-start: 2px; }
        .entry-switch[data-on] .entry-switch-knob { inset-inline-start: auto; inset-inline-end: 2px; }
        .entry-icon { color: var(--fp-entry-color, inherit); }
        .entry-swatch { display: inline-block; width: 20px; height: 20px; border-radius: 4px; background: var(--fp-entry-color); border: 1px solid var(--fp-border-color, #e2e8f0); vertical-align: middle; margin-inline-end: 6px; }
        .entry-separator { grid-column: 1 / -1; }
        .entry-separator hr { border: none; border-block-start: 1px solid var(--fp-border-color, #e2e8f0); margin: 8px 0; }
        .separator-label { font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: var(--fp-muted-color, #94a3b8); }
        .html-entry { line-height: 1.6; font-size: 0.875rem; }
    `;
qe([
  p({ type: String, attribute: "schema-url" })
], be.prototype, "schemaUrl", 2);
qe([
  p({ type: String, attribute: "data-url" })
], be.prototype, "dataUrl", 2);
qe([
  p({ type: Number })
], be.prototype, "columns", 2);
qe([
  c()
], be.prototype, "_state", 2);
qe([
  c()
], be.prototype, "_error", 2);
qe([
  c()
], be.prototype, "_schema", 2);
qe([
  c()
], be.prototype, "_data", 2);
be = qe([
  k("fp-infolist")
], be);
/**
 * @license
 * Copyright 2020 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const { I: hs } = Oi, Ar = (e) => e, us = (e) => e === null || typeof e != "object" && typeof e != "function", ti = (e) => e.strings === void 0, zr = () => document.createComment(""), _t = (e, t, r) => {
  var o;
  const i = e._$AA.parentNode, s = t === void 0 ? e._$AB : t._$AA;
  if (r === void 0) {
    const a = i.insertBefore(zr(), s), l = i.insertBefore(zr(), s);
    r = new hs(a, l, e, e.options);
  } else {
    const a = r._$AB.nextSibling, l = r._$AM, d = l !== e;
    if (d) {
      let h;
      (o = r._$AQ) == null || o.call(r, e), r._$AM = e, r._$AP !== void 0 && (h = e._$AU) !== l._$AU && r._$AP(h);
    }
    if (a !== s || d) {
      let h = r._$AA;
      for (; h !== a; ) {
        const f = Ar(h).nextSibling;
        Ar(i).insertBefore(h, s), h = f;
      }
    }
  }
  return r;
}, Ke = (e, t, r = e) => (e._$AI(t, r), e), fs = {}, ri = (e, t = fs) => e._$AH = t, ms = (e) => e._$AH, Xt = (e) => {
  e._$AR(), e._$AA.remove();
};
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const $t = (e, t) => {
  var i;
  const r = e._$AN;
  if (r === void 0) return !1;
  for (const s of r) (i = s._$AO) == null || i.call(s, t, !1), $t(s, t);
  return !0;
}, Lt = (e) => {
  let t, r;
  do {
    if ((t = e._$AM) === void 0) break;
    r = t._$AN, r.delete(e), e = t;
  } while ((r == null ? void 0 : r.size) === 0);
}, ii = (e) => {
  for (let t; t = e._$AM; e = t) {
    let r = t._$AN;
    if (r === void 0) t._$AN = r = /* @__PURE__ */ new Set();
    else if (r.has(e)) break;
    r.add(e), vs(t);
  }
};
function gs(e) {
  this._$AN !== void 0 ? (Lt(this), this._$AM = e, ii(this)) : this._$AM = e;
}
function bs(e, t = !1, r = 0) {
  const i = this._$AH, s = this._$AN;
  if (s !== void 0 && s.size !== 0) if (t) if (Array.isArray(i)) for (let o = r; o < i.length; o++) $t(i[o], !1), Lt(i[o]);
  else i != null && ($t(i, !1), Lt(i));
  else $t(this, e);
}
const vs = (e) => {
  e.type == de.CHILD && (e._$AP ?? (e._$AP = bs), e._$AQ ?? (e._$AQ = gs));
};
class si extends mt {
  constructor() {
    super(...arguments), this._$AN = void 0;
  }
  _$AT(t, r, i) {
    super._$AT(t, r, i), ii(this), this.isConnected = t._$AU;
  }
  _$AO(t, r = !0) {
    var i, s;
    t !== this.isConnected && (this.isConnected = t, t ? (i = this.reconnected) == null || i.call(this) : (s = this.disconnected) == null || s.call(this)), r && ($t(this, t), Lt(this));
  }
  setValue(t) {
    if (ti(this._$Ct)) this._$Ct._$AI(t, this);
    else {
      const r = [...this._$Ct._$AH];
      r[this._$Ci] = t, this._$Ct._$AI(r, this, 0);
    }
  }
  disconnected() {
  }
  reconnected() {
  }
}
const _s = new ne();
function oi(e, t) {
  if (!e) return;
  const r = "/api/" + encodeURIComponent(e);
  return typeof t == "number" || typeof t == "string" && t !== "" ? r + "/" + encodeURIComponent(t) + "/form/options" : r + "/form-options";
}
class ys extends si {
  constructor() {
    super(...arguments), this.generation = 0;
  }
  render(...t) {
    this.args = t;
    const [r, i, s, o, a] = t, l = JSON.stringify([r, i, s]);
    if (l === this.key) return this.state ? a(this.state) : F;
    this.key = l, this.state = { options: o, pending: !0 };
    const d = ++this.generation;
    return _s.post(r, { field: i, values: s }).then((h) => {
      var f, u;
      d === this.generation && (this.state = (f = h.data) != null && f.options ? { options: h.data.options } : { options: o, retry: () => this.reload() }, this.setValue((u = this.args) == null ? void 0 : u[4](this.state)));
    }), a(this.state);
  }
  reload() {
    this.key = void 0, this.args && this.isConnected && this.setValue(this.render(...this.args));
  }
  reconnected() {
    this.reload();
  }
  disconnected() {
    this.generation++, this.key = void 0;
  }
}
const xs = Xe(ys);
function Ct(e, t) {
  if ("all" in e) return e.all.every((a) => Ct(a, t));
  if ("any" in e) return e.any.some((a) => Ct(a, t));
  const { field: r, operator: i, value: s } = e, o = Object.hasOwn(t, r) ? t[r] : void 0;
  switch (i) {
    case "=":
    case "==":
    // 'equals'/'not_equals' are the word aliases used by the PHP
    // Field::visibleIf vocabulary and the tracked v1 fixtures.
    // falls through
    case "equals":
      return o == s;
    case "!=":
    // falls through
    case "not_equals":
      return o != s;
    case ">":
      return Number(o) > Number(s);
    case ">=":
      return Number(o) >= Number(s);
    case "<":
      return Number(o) < Number(s);
    case "<=":
      return Number(o) <= Number(s);
    case "in":
      return Array.isArray(s) && s.includes(o);
    case "not_in":
      return Array.isArray(s) && !s.includes(o);
    case "empty":
      return !o || o === "";
    case "not_empty":
      return !!o && o !== "";
    default:
      return !0;
  }
}
function ai(e, t) {
  return !e.visibleIf || Ct(e.visibleIf, t);
}
function pr(e, t) {
  return !!(e.disabled || e.disabledIf && Ct(e.disabledIf, t));
}
function $s(e, t) {
  return !e.disabledIf && !e.requiredIf ? e : {
    ...e,
    disabled: pr(e, t),
    required: !!(e.required || e.requiredIf && Ct(e.requiredIf, t))
  };
}
function* at(e, t, r = !1) {
  for (const i of e) {
    if (!r && !ai(i, t)) continue;
    const s = i, o = r || !s.hidden && s.visibleWhen !== !1;
    switch (s.type) {
      case "section":
      case "fieldset":
        o && (yield* at(s.fields ?? [], t, r));
        break;
      case "tabs":
        if (!o) break;
        for (const a of s.tabs ?? [])
          (r || a.visibleWhen !== !1) && (yield* at(a.fields ?? [], t, r));
        break;
      default:
        yield i;
    }
  }
}
/**
 * @license
 * Copyright 2021 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
let ws = class {
  constructor(t) {
    this.G = t;
  }
  disconnect() {
    this.G = void 0;
  }
  reconnect(t) {
    this.G = t;
  }
  deref() {
    return this.G;
  }
};
class ks {
  constructor() {
    this.Y = void 0, this.Z = void 0;
  }
  get() {
    return this.Y;
  }
  pause() {
    this.Y ?? (this.Y = new Promise((t) => this.Z = t));
  }
  resume() {
    var t;
    (t = this.Z) == null || t.call(this), this.Y = this.Z = void 0;
  }
}
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const Pr = (e) => !us(e) && typeof e.then == "function", Rr = 1073741823;
let Ss = class extends si {
  constructor() {
    super(...arguments), this._$Cwt = Rr, this._$Cbt = [], this._$CK = new ws(this), this._$CX = new ks();
  }
  render(...t) {
    return t.find((r) => !Pr(r)) ?? F;
  }
  update(t, r) {
    const i = this._$Cbt;
    let s = i.length;
    this._$Cbt = r;
    const o = this._$CK, a = this._$CX;
    this.isConnected || this.disconnected();
    for (let l = 0; l < r.length && !(l > this._$Cwt); l++) {
      const d = r[l];
      if (!Pr(d)) return this._$Cwt = l, d;
      l < s && d === i[l] || (this._$Cwt = Rr, s = 0, Promise.resolve(d).then(async (h) => {
        for (; a.get(); ) await a.get();
        const f = o.deref();
        if (f !== void 0) {
          const u = f._$Cbt.indexOf(d);
          u > -1 && u < f._$Cwt && (f._$Cwt = u, f.setValue(h));
        }
      }));
    }
    return F;
  }
  disconnected() {
    this._$CK.disconnect(), this._$CX.pause();
  }
  reconnected() {
    this._$CK.reconnect(this), this._$CX.resume();
  }
};
const sr = Xe(Ss);
/**
 * @license
 * Copyright 2020 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const ni = Symbol.for(""), Cs = (e) => {
  if ((e == null ? void 0 : e.r) === ni) return e == null ? void 0 : e._$litStatic$;
}, li = (e) => ({ _$litStatic$: e, r: ni }), Or = /* @__PURE__ */ new Map(), Es = (e) => (t, ...r) => {
  const i = r.length;
  let s, o;
  const a = [], l = [];
  let d, h = 0, f = !1;
  for (; h < i; ) {
    for (d = t[h]; h < i && (o = r[h], (s = Cs(o)) !== void 0); ) d += s + t[++h], f = !0;
    h !== i && l.push(o), a.push(d), h++;
  }
  if (h === i && a.push(t[i]), f) {
    const u = a.join("$$lit$$");
    (t = Or.get(u)) === void 0 && (a.raw = a, Or.set(u, t = a)), r = l;
  }
  return e(t, ...r);
}, di = Es(n);
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
let or = class extends mt {
  constructor(t) {
    if (super(t), this.it = m, t.type !== de.CHILD) throw Error(this.constructor.directiveName + "() can only be used in child bindings");
  }
  render(t) {
    if (t === m || t == null) return this._t = void 0, this.it = t;
    if (t === F) return t;
    if (typeof t != "string") throw Error(this.constructor.directiveName + "() called with a non-string value");
    if (t === this.it) return this._t;
    this.it = t;
    const r = [t];
    return r.raw = r, this._t = { _$litType$: this.constructor.resultType, strings: r, values: [] };
  }
};
or.directiveName = "unsafeHTML", or.resultType = 1;
const As = Xe(or);
/**
 * @license
 * Copyright 2018 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const q = Xe(class extends mt {
  constructor(e) {
    var t;
    if (super(e), e.type !== de.ATTRIBUTE || e.name !== "class" || ((t = e.strings) == null ? void 0 : t.length) > 2) throw Error("`classMap()` can only be used in the `class` attribute and must be the only part in the attribute.");
  }
  render(e) {
    return " " + Object.keys(e).filter((t) => e[t]).join(" ") + " ";
  }
  update(e, [t]) {
    var i, s;
    if (this.st === void 0) {
      this.st = /* @__PURE__ */ new Set(), e.strings !== void 0 && (this.nt = new Set(e.strings.join(" ").split(/\s/).filter((o) => o !== "")));
      for (const o in t) t[o] && !((i = this.nt) != null && i.has(o)) && this.st.add(o);
      return this.render(t);
    }
    const r = e.element.classList;
    for (const o of this.st) o in t || (r.remove(o), this.st.delete(o));
    for (const o in t) {
      const a = !!t[o];
      a === this.st.has(o) || (s = this.nt) != null && s.has(o) || (a ? (r.add(o), this.st.add(o)) : (r.remove(o), this.st.delete(o)));
    }
    return F;
  }
});
/**
 * @license
 * Copyright 2020 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const Mt = Xe(class extends mt {
  constructor(e) {
    if (super(e), e.type !== de.PROPERTY && e.type !== de.ATTRIBUTE && e.type !== de.BOOLEAN_ATTRIBUTE) throw Error("The `live` directive is not allowed on child or event bindings");
    if (!ti(e)) throw Error("`live` bindings can only contain a single expression");
  }
  render(e) {
    return e;
  }
  update(e, [t]) {
    if (t === F || t === m) return t;
    const r = e.element, i = e.name;
    if (e.type === de.PROPERTY) {
      if (t === r[i]) return F;
    } else if (e.type === de.BOOLEAN_ATTRIBUTE) {
      if (!!t === r.hasAttribute(i)) return F;
    } else if (e.type === de.ATTRIBUTE && r.getAttribute(i) === t + "") return F;
    return ri(e), t;
  }
});
/**
 * @license
 * Copyright 2018 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const C = (e) => e ?? m;
var zs = Object.defineProperty, Ps = Object.getOwnPropertyDescriptor, Ne = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Ps(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && zs(t, r, s), s;
};
function Rs(e) {
  return Array.isArray(e) ? e.filter((t) => typeof t == "string" || typeof t == "number") : typeof e == "string" && e !== "" ? e.split(",").map((t) => t.trim()).filter((t) => t !== "") : [];
}
let ve = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.field = null, this.value = [], this.disabled = !1, this.required = !1, this._options = [], this._loadFailed = !1;
  }
  connectedCallback() {
    super.connectedCallback(), this._loadOptions();
  }
  getValue() {
    return [...this.value];
  }
  async _loadOptions() {
    var t;
    const e = (t = this.field) == null ? void 0 : t.asyncSearchUrl;
    if (e)
      try {
        const r = await fetch(e, { headers: { Accept: "application/json" } });
        if (!r.ok) throw new Error(`HTTP ${r.status}`);
        const i = await r.json();
        this._options = (i.data ?? []).filter((s) => typeof (s == null ? void 0 : s.id) == "string" || typeof (s == null ? void 0 : s.id) == "number").map((s) => ({ id: s.id, label: String(s.label ?? s.id) }));
      } catch {
        this._loadFailed = !0;
      }
  }
  _labelFor(e) {
    var t;
    return ((t = this._options.find((r) => String(r.id) === String(e))) == null ? void 0 : t.label) ?? String(e);
  }
  _add(e) {
    if (e === "" || this.value.some((r) => String(r) === e)) return;
    const t = this._options.find((r) => String(r.id) === e);
    this.value = [...this.value, t ? t.id : /^-?\d+$/.test(e) ? Number(e) : e], this._emit();
  }
  _remove(e) {
    this.value = this.value.filter((t) => String(t) !== String(e)), this._emit();
  }
  _emit() {
    const e = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: e })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: e }));
  }
  render() {
    return n`
            <div class="container">
                ${this.value.length === 0 ? n`<span class="empty">Nothing selected</span>` : m}
                ${this.value.map((e) => n`
                    <span class="chip">
                        ${this._labelFor(e)}
                        <button type="button" class="chip-remove" ?disabled=${this.disabled}
                            @click=${() => this._remove(e)} title="Remove">×</button>
                    </span>
                `)}
                ${this._renderPicker()}
            </div>
        `;
  }
  _renderPicker() {
    var e;
    if (this.disabled) return n`${m}`;
    if (this._options.length > 0) {
      const t = this._options.filter((r) => !this.value.some((i) => String(i) === String(r.id)));
      return t.length === 0 ? n`${m}` : n`
                <select class="picker" @change=${(r) => {
        const i = r.target, s = i.value;
        i.value = "", this._add(s);
      }}>
                    <option value="">Add…</option>
                    ${t.map((r) => n`<option value=${String(r.id)}>${r.label}</option>`)}
                </select>
            `;
    }
    return (e = this.field) != null && e.options && Object.keys(this.field.options).length > 0 ? n`
                <select class="picker" multiple size=${Math.min(5, Object.keys(this.field.options).length)}
                    @change=${(t) => {
      const r = t.target;
      this.value = Array.from(r.selectedOptions).map((i) => /^-?\d+$/.test(i.value) ? Number(i.value) : i.value), this._emit();
    }}>
                    ${Object.entries(this.field.options).map(([t, r]) => n`
                        <option value=${t} ?selected=${this.value.some((i) => String(i) === t)}>${r}</option>
                    `)}
                </select>
            ` : n`
            <span class="empty">${this._loadFailed ? "Related options could not be loaded." : "Loading options…"}</span>
        `;
  }
};
ve.styles = w`
        :host { display: block; font-family: inherit; }
        .container { display: flex; flex-wrap: wrap; gap: 4px; padding: 6px 8px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); background: var(--fp-card-bg, #fff); min-height: 38px; align-items: center; box-sizing: border-box; }
        .container:focus-within { border-color: var(--fp-primary-color, #3b82f6); }
        .chip { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; background: var(--fp-primary-color, #3b82f6); color: #fff; border-radius: 4px; font-size: 0.8rem; }
        .chip-remove { cursor: pointer; background: none; border: none; color: inherit; opacity: 0.7; padding: 0 2px; font-size: 1rem; line-height: 1; }
        .chip-remove:hover { opacity: 1; }
        .picker { flex: 1; min-width: 120px; border: none; outline: none; padding: 2px 4px; font-size: 0.875rem; font-family: inherit; background: transparent; color: var(--fp-text-color, #1e293b); }
        .empty { font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); }
    `;
Ne([
  p({ type: String })
], ve.prototype, "name", 2);
Ne([
  p({ type: Object })
], ve.prototype, "field", 2);
Ne([
  p({ type: Array })
], ve.prototype, "value", 2);
Ne([
  p({ type: Boolean })
], ve.prototype, "disabled", 2);
Ne([
  p({ type: Boolean })
], ve.prototype, "required", 2);
Ne([
  c()
], ve.prototype, "_options", 2);
Ne([
  c()
], ve.prototype, "_loadFailed", 2);
ve = Ne([
  k("fp-belongs-to-many-select-field")
], ve);
var Os = Object.defineProperty, Ts = Object.getOwnPropertyDescriptor, qt = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Ts(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Os(t, r, s), s;
};
let dt = class extends x {
  constructor() {
    super(...arguments), this.pluginId = "", this.reason = "", this.fieldType = "";
  }
  render() {
    return n`
            <strong>Renderer plugin unavailable</strong>
            <div>${this.pluginId || "unknown plugin"}${this.fieldType ? ` · type=${this.fieldType}` : ""}</div>
            <div>${this.reason}</div>
        `;
  }
};
dt.styles = w`
        :host {
            display: block;
            border: 1px dashed #f59e0b;
            background: #fffbeb;
            color: #92400e;
            border-radius: 6px;
            padding: 10px 12px;
            font-size: 0.8rem;
            font-family: inherit;
        }
        strong { display: block; margin-bottom: 4px; }
    `;
qt([
  p({ type: String })
], dt.prototype, "pluginId", 2);
qt([
  p({ type: String })
], dt.prototype, "reason", 2);
qt([
  p({ type: String })
], dt.prototype, "fieldType", 2);
dt = qt([
  k("fp-plugin-diagnostic")
], dt);
const ci = w`
    [part~="input"] {
        box-sizing: border-box;
        width: 100%;
        padding: var(--fp-field-padding, 8px 12px);
        border: 1px solid var(--fp-border-color, #e2e8f0);
        border-radius: var(--fp-radius, 6px);
        font: inherit;
        font-size: var(--fp-font-size-base, 0.875rem);
        background: var(--fp-card-bg, #fff);
        color: var(--fp-text-color, #1e293b);
    }
    textarea[part~="input"] { resize: vertical; }
    [part~="currency-input"] { padding-inline-start: 28px; }
`, Ds = /* @__PURE__ */ new Map([
  ["builder", "fp-form-builder"],
  ["code", "fp-code-editor-field"],
  ["icon", "fp-icon-picker-field"],
  ["media", "fp-media-picker-field"],
  ["repeater", "fp-repeater"],
  ["rich_editor", "fp-rich-editor"]
]), Is = /* @__PURE__ */ new Set([
  "file",
  "color",
  "tags",
  "key_value",
  "repeater",
  "builder",
  "rich_editor",
  "translatable",
  "toggle",
  "checkbox",
  "radio",
  "slider",
  "timezone",
  "icon",
  "country",
  "markdown",
  "code",
  "daterange",
  "multifile",
  "belongs_to_many_select",
  "spatie_tags",
  "media"
]), Fs = /* @__PURE__ */ new Set(["hidden", "placeholder", "view"]);
function pi(e) {
  var I;
  const t = $s(e.field, e.values), r = e.errors[t.name], i = !!(r != null && r.length), s = e.values[t.name] ?? "", o = "fp-field-" + encodeURIComponent(t.name), a = o + "-label", l = o + "-hint", d = o + "-error", h = [t.hint ? l : "", i ? d : ""].filter(Boolean).join(" "), f = e.rendererPlugins, u = f == null ? void 0 : f.fieldElement(t.type), _ = !!u || Is.has(t.type), y = n`<span class=${q({ required: t.required ?? !1 })}>${t.label}</span>`, S = Fs.has(t.type) ? m : _ ? n`<span class="field-label" part="label" id=${a}>${y}</span>` : n`<label part="label" for=${o}>${y}</label>`;
  let v;
  if (f && u) {
    const R = (A) => n`<fp-plugin-diagnostic
            .pluginId=${t.type}
            .fieldType=${t.type}
            .reason=${A}></fp-plugin-diagnostic>`, E = () => {
      if (!customElements.get(u))
        return R("The asset did not register " + u + ".");
      const A = li(u);
      return di`<${A}
                name=${t.name}
                .value=${s}
                .field=${t}
                data-field=${t.name}
                ?disabled=${!!(t.disabled || e.readonly)}
                ?required=${t.required ?? !1}
                @input=${e.onInput}
                @value-change=${e.onCustomInput}></${A}>`;
    }, W = f.failureFor(t.type, "field");
    v = W ? R(W) : sr(
      f.ensureLoaded(t.type, void 0, "field").then((A) => A.ok ? E() : R(A.reason)),
      R("Loading renderer contribution…")
    );
  } else {
    switch (t.type) {
      case "select":
      case "belongs_to_select": {
        const E = ({ options: A, pending: me, retry: ge }) => {
          var Ie;
          return n`
                    <select part="input select" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)}
                        aria-describedby=${C(h || void 0)}
                        name=${t.name}
                        class=${q({ error: i })}
                        ?disabled=${!!(t.disabled || e.readonly || me || ge)}
                        ?required=${t.required ?? !1}
                        ?data-dependent-options=${!!(e.dependentOptionsUrl && ((Ie = t.dependsOn) != null && Ie.length))}
                        ?data-options-unavailable=${!!(!t.disabled && !e.readonly && (me || ge))}
                        aria-busy=${C(me ? "true" : void 0)}
                        @input=${e.onInput}>
                        <option value="" .selected=${Mt(!Object.hasOwn(A, String(s)))}>Select...</option>
                        ${Object.entries(A).map(([Ce, Ee]) => n`<option value=${Ce} .selected=${Mt(String(s) === Ce)}>${Ee}</option>`)}
                    </select>
                    ${me ? n`<span part="hint" role="status">${$("form.options_loading")}</span>` : m}
                    ${ge ? n`<div><span part="error" role="alert">${$("form.options_failed")}</span> <button class="option-retry" type="button" @click=${ge}>${$("data.retry")}</button></div>` : m}
                `;
        }, W = t.options ?? {};
        v = e.dependentOptionsUrl && ((I = t.dependsOn) != null && I.length) ? xs(e.dependentOptionsUrl, t.name, Object.fromEntries(
          t.dependsOn.map((A) => [A, Object.hasOwn(e.values, A) ? e.values[A] : null])
        ), W, E) : E({ options: W });
        break;
      }
      case "number":
        v = n`
                    <input part="input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} type="number" name=${t.name} .value=${s}
                        class=${q({ error: i })}
                        ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                        ?readonly=${t.readonly ?? !1}
                        placeholder=${t.placeholder ?? ""}
                        min=${t.min ?? ""} max=${t.max ?? ""} step=${t.step ?? ""}
                        minlength=${t.minLength ?? ""} maxlength=${t.maxLength ?? ""} pattern=${t.pattern ?? ""}
                        @input=${e.onInput}/>
                `;
        break;
      case "date":
        v = n`
                    <input part="input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} type="date" name=${t.name} .value=${s}
                        class=${q({ error: i })}
                        ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                        ?readonly=${t.readonly ?? !1}
                        placeholder=${t.placeholder ?? ""}
                        minlength=${t.minLength ?? ""} maxlength=${t.maxLength ?? ""} pattern=${t.pattern ?? ""}
                        @input=${e.onInput}/>
                `;
        break;
      case "textarea":
        v = n`
                    <textarea part="input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} name=${t.name} rows=${t.rows ?? 4}
                        class=${q({ error: i })}
                        ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                        ?readonly=${t.readonly ?? !1}
                        placeholder=${t.placeholder ?? ""}
                        maxlength=${t.maxLength ?? ""}
                        @input=${e.onInput}>${s}</textarea>
                `;
        break;
      case "file":
        v = n`<fp-file-upload upload-url=${t.uploadUrl ?? T("/api/upload")}
                    delete-url=${t.deleteUrl ?? T("/api/media/")}
                    ?multiple=${t.multiple ?? !1} accepted=${t.accepted ?? ""}
                    max-size-kb=${t.maxSizeKb ?? 0}
                    resource=${t.resource ?? ""} model-id=${t.modelId ?? 0}
                    collection=${t.mediaCollection ?? ""}
                    .existingMedia=${t.existingMedia ?? []}></fp-file-upload>`;
        break;
      // NEW FIELD TYPES:
      case "hidden":
        v = n`
                    <input type="hidden" name=${t.name} .value=${s} />
                `;
        break;
      case "password": {
        v = n`
                    <div class="password-wrapper">
                        <input part="input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} type="password" name=${t.name} .value=${s}
                            class=${q({ error: i })}
                            ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                            ?readonly=${t.readonly ?? !1}
                            placeholder=${t.placeholder ?? ""}
                            minlength=${t.minLength ?? ""} maxlength=${t.maxLength ?? ""} pattern=${t.pattern ?? ""}
                            @input=${e.onInput}
/>
                        ${t.showToggle !== !1 ? n`
                            <button type="button" class="password-toggle" @click=${(E) => Us(e, E)}
                                data-target=${o} title="Toggle password visibility">
                                &#128065;
                            </button>
                        ` : m}
                    </div>
                `;
        break;
      }
      case "placeholder":
        v = n`
                    <div class="placeholder ${t.variant ?? "info"}">
                        ${t.content ?? ""}
                    </div>
                `;
        break;
      case "time":
        v = n`
                    <input part="input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} type="time" name=${t.name} .value=${s}
                        class=${q({ error: i })}
                        ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                        ?readonly=${t.readonly ?? !1}
                        placeholder=${t.placeholder ?? ""}
                        minlength=${t.minLength ?? ""} maxlength=${t.maxLength ?? ""} pattern=${t.pattern ?? ""}
                        @input=${e.onInput}/>
                `;
        break;
      case "slug":
        v = n`
                    <div class="slug-wrapper">
                        <input part="input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} type="text" name=${t.name} .value=${s}
                            class=${q({ error: i })}
                            ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                            ?readonly=${t.readonly ?? !1}
                            placeholder=${t.placeholder ?? ""}
                            minlength=${t.minLength ?? ""} maxlength=${t.maxLength ?? ""} pattern=${t.pattern ?? ""}
                            @input=${e.onInput}
                            data-slug="true"/>
                        ${t.source ? n`
                            <button type="button" class="slug-auto-btn" @click=${(E) => Ls(e, E)}
                                data-source=${t.source} data-target=${t.name}
                                title="Generate slug from ${t.source}">
                                Auto
                            </button>
                        ` : m}
                    </div>
                `;
        break;
      case "currency": {
        const E = Ms(t.currency ?? "USD");
        v = n`
                    <div class="currency-wrapper">
                        <span class="currency-prefix">${E}</span>
                        <input part="input currency-input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} type="number" name=${t.name} .value=${s}
                            class=${q({ error: i })}
                            ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                            ?readonly=${t.readonly ?? !1}
                            placeholder=${t.placeholder ?? ""}
                            min=${t.min ?? ""} max=${t.max ?? ""} step=${t.step ?? "0.01"}
                            minlength=${t.minLength ?? ""} maxlength=${t.maxLength ?? ""} pattern=${t.pattern ?? ""}
                            @input=${e.onInput}/>
                    </div>
                `;
        break;
      }
      case "datetime":
        v = n`
                    <input part="input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} type=${t.withTime !== !1 ? "datetime-local" : "date"}
                        name=${t.name} .value=${s}
                        class=${q({ error: i })}
                        ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                        ?readonly=${t.readonly ?? !1}
                        placeholder=${t.placeholder ?? ""}
                        min=${t.min ?? ""} max=${t.max ?? ""}
                        minlength=${t.minLength ?? ""} maxlength=${t.maxLength ?? ""} pattern=${t.pattern ?? ""}
                        @input=${e.onInput}/>
                `;
        break;
      case "color":
        v = n`
                    <fp-color-picker
                        name=${t.name}
                        .value=${s}
                        .swatches=${t.swatches ?? []}
                        data-field=${t.name}
                        @input=${e.onCustomInput}>
                    </fp-color-picker>
                `;
        break;
      case "tags":
        v = n`
                    <fp-tags-input
                        name=${t.name}
                        .value=${e.values[t.name] ?? []}
                        .suggestions=${t.suggestions ?? []}
                        maxTags=${t.maxTags ?? 0}
                        ?allowDuplicates=${t.allowDuplicates ?? !1}
                        data-field=${t.name}
                        @input=${e.onCustomInput}>
                    </fp-tags-input>
                `;
        break;
      case "key_value":
        v = n`
                    <fp-key-value
                        name=${t.name}
                        .value=${e.values[t.name] ?? {}}
                        keyLabel=${t.keyLabel ?? "Key"}
                        valueLabel=${t.valueLabel ?? "Value"}
                        addLabel=${t.addLabel ?? "Add Row"}
                        data-field=${t.name}
                        @input=${e.onCustomInput}>
                    </fp-key-value>
                `;
        break;
      case "repeater":
        v = n`
                    <fp-repeater
                        .rendererPlugins=${e.rendererPlugins}
                        name=${t.name}
                        .value=${e.values[t.name] ?? []}
                        .subFields=${t.subFields ?? []}
                        minItems=${t.minItems ?? 0}
                        maxItems=${t.maxItems ?? 0}
                        addLabel=${t.addLabel ?? "Add Item"}
                        data-field=${t.name}
                        @input=${e.onCustomInput}>
                    </fp-repeater>
                `;
        break;
      case "builder":
        v = n`
                    <fp-form-builder
                        .rendererPlugins=${e.rendererPlugins}
                        name=${t.name}
                        .value=${e.values[t.name] ?? []}
                        .blocks=${t.blocks ?? []}
                        .subFields=${t.subFields ?? []}
                        minItems=${t.minItems ?? 0}
                        maxItems=${t.maxItems ?? 0}
                        blockPickerLabel=${t.blockPickerLabel ?? "Add Block"}
                        data-field=${t.name}
                        @input=${e.onCustomInput}>
                    </fp-form-builder>
                `;
        break;
      case "rich_editor":
        v = n`
                    <fp-rich-editor
                        name=${t.name}
                        .value=${s}
                        .toolbar=${t.toolbar ?? ["bold", "italic", "underline", "heading", "list", "link", "image"]}
                        minHeight=${t.minHeight ?? 300}
                        maxHeight=${t.maxHeight ?? 0}
                        data-field=${t.name}
                        @input=${e.onCustomInput}>
                    </fp-rich-editor>
                `;
        break;
      // Phase 1.3 — 13 new field types
      case "translatable":
        v = n`
                    <fp-translatable-field
                        .schema=${{
          type: "translatable",
          locales: t.locales ?? ["en"],
          field: t
        }}
                        .value=${e.values[t.name] ?? {}}
                        data-field=${t.name}
                        @input=${e.onCustomInput}>
                    </fp-translatable-field>
                `;
        break;
      case "toggle":
        v = n`
                    <fp-toggle-field
                        name=${t.name}
                        .value=${s}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-toggle-field>
                `;
        break;
      case "checkbox":
        v = n`
                    <fp-checkbox-field
                        name=${t.name}
                        .value=${e.values[t.name] ?? []}
                        .options=${t.options ?? {}}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-checkbox-field>
                `;
        break;
      case "radio":
        v = n`
                    <fp-radio-field
                        name=${t.name}
                        .value=${s}
                        .options=${t.options ?? {}}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-radio-field>
                `;
        break;
      case "slider":
        v = n`
                    <fp-slider-field
                        name=${t.name}
                        .value=${s}
                        .min=${t.min ?? 0}
                        .max=${t.max ?? 100}
                        .step=${t.step ?? 1}
                        .showValue=${t.showValue ?? !0}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-slider-field>
                `;
        break;
      case "timezone":
        v = n`
                    <fp-timezone-field
                        name=${t.name}
                        .value=${s}
                        ?searchable=${t.searchable ?? !0}
                        ?allTimezones=${t.allTimezones ?? !1}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-timezone-field>
                `;
        break;
      case "icon":
        v = n`
                    <fp-icon-picker-field
                        name=${t.name}
                        .value=${s}
                        .set=${t.set ?? "heroicons"}
                        ?searchable=${t.searchable ?? !0}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-icon-picker-field>
                `;
        break;
      case "country":
        v = n`
                    <fp-country-select-field
                        name=${t.name}
                        .value=${s}
                        .flagMode=${t.flagMode ?? "emoji"}
                        ?searchable=${t.searchable ?? !0}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-country-select-field>
                `;
        break;
      case "markdown":
        v = n`
                    <fp-markdown-editor-field
                        name=${t.name}
                        .value=${s}
                        .toolbar=${t.toolbar ?? ["bold", "italic", "heading", "list", "link", "code"]}
                        .maxLength=${t.maxLength ?? 0}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-markdown-editor-field>
                `;
        break;
      case "code":
        v = n`
                    <fp-code-editor-field
                        name=${t.name}
                        .value=${s}
                        .language=${t.language ?? "plaintext"}
                        .theme=${t.theme ?? "light"}
                        .minLines=${t.minLines ?? 5}
                        .maxLines=${t.maxLines ?? 30}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-code-editor-field>
                `;
        break;
      case "daterange":
        v = n`
                    <fp-date-range-picker-field
                        name=${t.name}
                        .value=${e.values[t.name] ?? { start: "", end: "" }}
                        .presets=${t.presets ?? []}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-date-range-picker-field>
                `;
        break;
      case "multifile":
        v = n`
                    <fp-multi-file-upload-field
                        name=${t.name}
                        .value=${e.values[t.name] ?? []}
                        .uploadUrl=${t.uploadUrl ?? T("/api/upload")}
                        .deleteUrl=${t.deleteUrl ?? T("/api/media/")}
                        .accepted=${t.accepted ?? ""}
                        .maxSizeKb=${t.maxSizeKb ?? 0}
                        ?sortable=${t.sortable ?? !1}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-multi-file-upload-field>
                `;
        break;
      case "view":
        v = n`<div class="fp-view-field">${As(t.html ?? "")}</div>`;
        break;
      case "belongs_to_many_select":
        v = n`
                    <fp-belongs-to-many-select-field
                        name=${t.name}
                        .value=${Rs(e.values[t.name])}
                        .field=${t}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        data-field=${t.name}
                        @input=${e.onInput}
                        @value-change=${e.onCustomInput}>
                    </fp-belongs-to-many-select-field>
                `;
        break;
      case "spatie_tags":
        v = n`
                    <fp-spatie-tags-input-field
                        name=${t.name}
                        .value=${e.values[t.name] ?? []}
                        .suggestions=${t.suggestions ?? []}
                        .maxTags=${t.maxTags ?? 0}
                        .tagType=${t.tagType ?? ""}
                        ?allowDuplicates=${t.allowDuplicates ?? !1}
                        ?disabled=${!!(t.disabled || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-spatie-tags-input-field>
                `;
        break;
      case "media":
        v = n`
                    <fp-media-picker-field
                        name=${t.name}
                        .value=${e.values[t.name] ?? []}
                        .collection=${t.collection ?? t.mediaCollection ?? ""}
                        .conversionThumb=${t.conversionThumb ?? ""}
                        .uploadUrl=${t.uploadUrl ?? T("/api/upload")}
                        .deleteUrl=${t.deleteUrl ?? T("/api/media/")}
                        .libraryUrl=${t.libraryUrl ?? T("/api/media")}
                        ?multiple=${t.multiple ?? !0}
                        ?enableConversions=${t.enableConversions ?? !0}
                        ?disabled=${!!(t.disabled || t.readonly || e.readonly)}
                        ?required=${t.required ?? !1}
                        .field=${t}
                        data-field=${t.name}
                        @value-change=${e.onCustomInput}>
                    </fp-media-picker-field>
                `;
        break;
      default:
        v = n`
                    <input part="input" ?data-conditional-required=${!!t.requiredIf} id=${o} aria-invalid=${C(i ? "true" : void 0)} aria-describedby=${C(h || void 0)} type=${t.email ? "email" : "text"} name=${t.name} .value=${s}
                        class=${q({ error: i })}
                        ?required=${t.required ?? !1} ?disabled=${!!(t.disabled || e.readonly)}
                        ?readonly=${t.readonly ?? !1}
                        placeholder=${t.placeholder ?? ""}
                        minlength=${t.minLength ?? ""} maxlength=${t.maxLength ?? ""} pattern=${t.pattern ?? ""}
                        @input=${e.onInput}/>
                `;
    }
    const R = Ds.get(t.type);
    if (R && !customElements.get(R)) {
      const E = v;
      v = sr(
        jr(R).then(() => E, () => n`<span role="alert">This field could not be loaded.</span>`),
        n`<span role="status">Loading field…</span>`
      );
    }
  }
  return n`
        <div class="field" part="field"
            role=${C(_ ? "group" : void 0)}
            aria-labelledby=${C(_ ? a : void 0)}
            aria-describedby=${C(_ && h ? h : void 0)}
            aria-invalid=${C(_ && i ? "true" : void 0)}>
            ${S}
            ${v}
            ${t.hint ? n`<div class="hint" part="hint" id=${l}>${t.hint}</div>` : m}
            ${i ? n`<div class="error-text" part="error" id=${d}>${r[0]}</div>` : m}
        </div>
    `;
}
function Us(e, t) {
  var o;
  const i = t.currentTarget.getAttribute("data-target");
  if (!i) return;
  const s = (o = e.shadowRoot) == null ? void 0 : o.getElementById(i);
  s && (s.type = s.type === "password" ? "text" : "password");
}
function Ls(e, t) {
  var d;
  const r = t.currentTarget, i = r.getAttribute("data-source"), s = r.getAttribute("data-target");
  if (!i || !s) return;
  const a = String(e.values[i] ?? "").toLowerCase().trim().replace(/[^\w\s-]/g, "").replace(/[\s_]+/g, "-").replace(/-+/g, "-").replace(/^-|-$/g, ""), l = (d = e.shadowRoot) == null ? void 0 : d.querySelector(`[name="${s}"]`);
  l && (l.value = a, e.onInput(new Event("input", { bubbles: !0 })));
}
function Ms(e) {
  return {
    USD: "$",
    EUR: "€",
    GBP: "£",
    JPY: "¥",
    TRY: "₺",
    BRL: "R$",
    CAD: "C$",
    AUD: "A$",
    CHF: "Fr",
    CNY: "¥",
    INR: "₹",
    KRW: "₩",
    RUB: "₽",
    SEK: "kr",
    NOK: "kr",
    DKK: "kr",
    PLN: "zł",
    MXN: "MX$",
    SGD: "S$",
    HKD: "HK$"
  }[e.toUpperCase()] || e;
}
class js {
  constructor() {
    this.listeners = [];
  }
  onNotify(t) {
    return this.listeners.push(t), () => {
      this.listeners = this.listeners.filter((r) => r !== t);
    };
  }
  success(t, r, i) {
    this._emit("success", t, r, i);
  }
  error(t, r, i) {
    this._emit("error", t, r, i);
  }
  warning(t, r, i) {
    this._emit("warning", t, r, i);
  }
  info(t, r, i) {
    this._emit("info", t, r, i);
  }
  _emit(t, r, i, s) {
    this.listeners.forEach((o) => o(t, r, i, s));
  }
}
const O = new js();
var qs = Object.defineProperty, Ns = Object.getOwnPropertyDescriptor, De = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Ns(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && qs(t, r, s), s;
};
const Bs = {
  heading: "We couldn’t complete this request.",
  body: "Try again later or contact your administrator."
}, Vs = {
  FP_AUTHENTICATION_REQUIRED: {
    heading: "Your session has ended.",
    body: "Sign in again to continue."
  },
  FP_PANEL_ACCESS_DENIED: {
    heading: "You don’t have access to this panel.",
    body: "Contact your administrator if you think you should have access."
  },
  FP_OPERATION_FORBIDDEN: {
    heading: "You can’t perform this action.",
    body: "You don’t have permission to complete this action."
  }
};
let pe = class extends x {
  constructor() {
    super(...arguments), this.error = { status: 0, message: "", retryable: !1 }, this.variant = "full-page", this.signInAvailable = !0, this.copyStatus = "", this.navigationFeedback = "", this.isOpeningSignIn = !1, this.hasFocused = !1, this.hasNavigated = !1;
  }
  firstUpdated() {
    this.focusStateOnce();
  }
  focusStateOnce() {
    var e, t, r;
    this.hasFocused || (this.variant === "full-page" ? (e = this.renderRoot.querySelector("[data-access-heading]")) == null || e.focus() : (t = this.focusTarget) != null && t.isConnected || (r = this.renderRoot.querySelector('[role="alert"]')) == null || r.focus(), this.hasFocused = !0);
  }
  get copy() {
    return this.error.code === "FP_AUTHENTICATION_REQUIRED" && !this.signInAvailable ? {
      heading: "Sign-in is unavailable.",
      body: "Contact your administrator for access."
    } : this.error.code && Vs[this.error.code] || Bs;
  }
  async navigateToServerEntryPoint() {
    if (this.hasNavigated || this.isOpeningSignIn) return;
    this.isOpeningSignIn = !0, this.navigationFeedback = "";
    const e = `${window.location.pathname || "/"}${window.location.search}`;
    try {
      const t = new CustomEvent("fp-access-navigate", {
        bubbles: !0,
        composed: !0,
        cancelable: !0,
        detail: { target: e }
      });
      this.dispatchEvent(t) && (this.navigationHandler ? await this.navigationHandler(e) : window.location.assign(e)), this.hasNavigated = !0;
    } catch {
      this.hasNavigated = !1, this.isOpeningSignIn = !1, this.navigationFeedback = "Sign-in could not be opened. Try again or contact your administrator.";
    }
  }
  async copyReference() {
    const e = this.error.request_id;
    if (e)
      try {
        await navigator.clipboard.writeText(e), this.copyStatus = "Reference copied.";
      } catch {
        this.copyStatus = "Reference could not be copied.";
      }
  }
  renderSupportReference() {
    return this.error.request_id ? n`
            <div class="support-reference" data-support-reference>
                <span>Support reference: <span class="reference-value" data-reference>${this.error.request_id}</span></span>
                <div class="actions">
                    <button class="secondary" type="button" data-action="copy-reference" @click=${this.copyReference}>
                        Copy reference
                    </button>
                </div>
                <p class="copy-status" role="status" aria-live="polite">${this.copyStatus}</p>
            </div>
        ` : m;
  }
  renderContent(e) {
    const t = this.copy;
    return n`
            <h1 id=${e} data-access-heading tabindex="-1">${t.heading}</h1>
            <p>${t.body}</p>
            ${this.error.code === "FP_AUTHENTICATION_REQUIRED" && this.signInAvailable ? n`
                    <div class="actions">
                        <button
                            type="button"
                            data-action="sign-in"
                            ?disabled=${this.isOpeningSignIn}
                            aria-busy=${String(this.isOpeningSignIn)}
                            @click=${this.navigateToServerEntryPoint}
                        >
                            ${this.isOpeningSignIn ? "Opening sign in…" : "Go to sign in"}
                        </button>
                    </div>
                ` : m}
            ${this.error.code === "FP_AUTHENTICATION_REQUIRED" && this.signInAvailable ? n`
                    <p data-navigation-feedback role="status" aria-live="polite">${this.navigationFeedback}</p>
                ` : m}
            ${this.renderSupportReference()}
        `;
  }
  render() {
    const e = "fp-access-state-heading";
    if (this.variant === "inline") {
      const t = this.copy;
      return n`
                <section class="state-card inline" role="alert" tabindex="-1" aria-labelledby=${e}>
                    <h2 id=${e} data-access-heading>${t.heading}</h2>
                    <p>${t.body}</p>
                </section>
                ${this.error.request_id ? n`<div class="inline-support">${this.renderSupportReference()}</div>` : m}
            `;
    }
    return n`
            <main class="full-page" aria-labelledby=${e}>
                <section class="state-card">
                    ${this.renderContent(e)}
                    <div class="sr-only" aria-live="assertive">${this.copy.heading} ${this.copy.body}</div>
                </section>
            </main>
        `;
  }
};
pe.styles = w`
        :host {
            display: block;
            box-sizing: border-box;
            max-inline-size: 100%;
            min-inline-size: 0;
            --fp-access-card-padding: 24px;
            --fp-access-action-gap: 8px;
            --fp-access-body-font-size: 0.875rem;
            color: var(--fp-text-color, #1e293b);
            font-family: var(--fp-font-family, system-ui, sans-serif);
        }

        :host([variant='full-page']) {
            min-block-size: 100vh;
            background: var(--fp-page-bg, #f1f5f9);
        }

        .full-page {
            box-sizing: border-box;
            display: grid;
            min-block-size: 100vh;
            padding: var(--fp-spacing-lg, 24px);
            place-items: center;
        }

        .state-card {
            box-sizing: border-box;
            inline-size: min(100%, 560px);
            max-inline-size: 100%;
            min-inline-size: 0;
            padding: var(--fp-access-card-padding);
            overflow: hidden;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-inline-start: 4px solid var(--fp-error-color, #ef4444);
            border-radius: var(--fp-radius-lg, 8px);
            background: var(--fp-card-bg, #fff);
            box-shadow: var(--fp-shadow-md, 0 4px 6px rgba(0, 0, 0, 0.07));
        }

        .inline {
            margin-block-end: var(--fp-spacing-md, 16px);
            box-shadow: var(--fp-shadow-sm, 0 1px 2px rgba(0, 0, 0, 0.05));
        }

        h1,
        h2 {
            margin: 0;
            color: var(--fp-text-color, #1e293b);
            font-size: var(--fp-font-size-xl, 1.25rem);
            font-weight: 600;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        p {
            margin: var(--fp-spacing-sm, 8px) 0 0;
            color: var(--fp-muted-color, #64748b);
            font-size: var(--fp-access-body-font-size);
            line-height: 1.55;
            overflow-wrap: anywhere;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: var(--fp-access-action-gap);
            margin-block-start: var(--fp-spacing-md, 16px);
        }

        button {
            box-sizing: border-box;
            min-block-size: 44px;
            min-inline-size: 44px;
            padding: var(--fp-spacing-sm, 8px) var(--fp-spacing-md, 16px);
            border: 1px solid var(--fp-primary-color, #3b82f6);
            border-radius: var(--fp-radius, 6px);
            background: var(--fp-primary-color, #3b82f6);
            color: var(--fp-text-inverse, #fff);
            cursor: pointer;
            font: inherit;
            font-weight: 600;
        }

        button.secondary {
            background: transparent;
            color: var(--fp-primary-color, #3b82f6);
        }

        button:focus-visible,
        [tabindex='-1']:focus-visible {
            outline: 3px solid var(--fp-primary-color, #3b82f6);
            outline-offset: 3px;
        }

        .support-reference {
            max-inline-size: 100%;
            min-inline-size: 0;
            margin-block-start: var(--fp-spacing-lg, 24px);
            padding-block-start: var(--fp-spacing-sm, 8px);
            border-block-start: 1px solid var(--fp-border-color, #e2e8f0);
            color: var(--fp-muted-color, #64748b);
            font-size: var(--fp-font-size-sm, 0.8rem);
        }

        .inline-support {
            inline-size: min(100%, 560px);
            box-sizing: border-box;
            padding: var(--fp-spacing-sm, 8px) var(--fp-spacing-md, 16px);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-block-start: 0;
            border-radius: 0 0 var(--fp-radius-lg, 8px) var(--fp-radius-lg, 8px);
            background: var(--fp-card-bg, #fff);
        }

        .reference-value {
            display: block;
            max-inline-size: 100%;
            min-inline-size: 0;
            margin-block-start: var(--fp-spacing-xs, 4px);
            overflow-wrap: anywhere;
            user-select: text;
            color: var(--fp-text-color, #1e293b);
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
        }

        .copy-status {
            min-block-size: 1.25em;
        }

        .sr-only {
            position: absolute;
            inline-size: 1px;
            block-size: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        :host([density='compact']) {
            --fp-access-card-padding: 16px;
            --fp-access-action-gap: 4px;
            --fp-access-body-font-size: 0.8rem;
        }

        :host([density='relaxed']) {
            --fp-access-card-padding: 32px;
            --fp-access-action-gap: 12px;
            --fp-access-body-font-size: 1rem;
        }

        @media (max-width: 320px) {
            .full-page {
                padding: var(--fp-spacing-sm, 8px);
            }

            .state-card {
                padding: var(--fp-spacing-md, 16px);
            }

            .actions,
            button {
                inline-size: 100%;
            }
        }
    `;
De([
  p({ attribute: !1 })
], pe.prototype, "error", 2);
De([
  p({ reflect: !0 })
], pe.prototype, "variant", 2);
De([
  p({ type: Boolean, attribute: "sign-in-available" })
], pe.prototype, "signInAvailable", 2);
De([
  p({ attribute: !1 })
], pe.prototype, "focusTarget", 2);
De([
  p({ attribute: !1 })
], pe.prototype, "navigationHandler", 2);
De([
  c()
], pe.prototype, "copyStatus", 2);
De([
  c()
], pe.prototype, "navigationFeedback", 2);
De([
  c()
], pe.prototype, "isOpeningSignIn", 2);
pe = De([
  k("fp-access-state")
], pe);
async function Tr(e, t, r, i, s, o = "create") {
  var u;
  const a = new FormData();
  a.append("file", r), Object.keys(i).length > 0 && a.append("mapping", JSON.stringify(i)), a.append("options", JSON.stringify({ delimiter: s, mode: o }));
  const l = t === "preview" ? "import/preview" : "import", d = ((u = document.querySelector('meta[name="csrf-token"]')) == null ? void 0 : u.getAttribute("content")) ?? "", h = await fetch(`/admin/api/${e}/${l}`, {
    method: "POST",
    headers: {
      "X-CSRF-TOKEN": d,
      "X-Requested-With": "XMLHttpRequest",
      Accept: "application/json"
    },
    body: a,
    credentials: "include"
  }), f = await h.json().catch(() => null);
  if (!h.ok) {
    const _ = f == null ? void 0 : f.errors;
    throw new Error(
      _ ? Object.values(_).flat().join(", ") : `Import request failed (${h.status}).`
    );
  }
  return f ?? {};
}
class hi {
  constructor(t = T("/api/sse/notifications"), r) {
    this.canReconnect = r, this.eventSource = null, this.reconnectAttempts = 0, this.maxReconnectDelay = 1e4, this.listeners = /* @__PURE__ */ new Map(), this.fallbackInterval = null, this.destroyed = !1, this.reconnectTimer = null, this.connectionTimer = null, this.url = t;
  }
  connect() {
    this.eventSource && this.eventSource.readyState !== EventSource.CLOSED || (this.destroyed = !1, this.clearReconnectTimer(), this.reconnectAttempts = 0, this.initEventSource());
  }
  disconnect() {
    this.destroyed = !0, this.closeEventSource(), this.clearFallback(), this.clearReconnectTimer();
  }
  on(t, r) {
    const i = t;
    return this.listeners.has(i) || this.listeners.set(i, /* @__PURE__ */ new Set()), this.listeners.get(i).add(r), () => {
      var s;
      (s = this.listeners.get(i)) == null || s.delete(r);
    };
  }
  initEventSource() {
    this.closeEventSource();
    const t = new EventSource(this.url);
    this.eventSource = t, this.connectionTimer = setTimeout(() => {
      this.destroyed || this.eventSource !== t || (this.connectionTimer = null, t.readyState === EventSource.CONNECTING && (this.reconnectAttempts++, this.initEventSource()));
    }, 1e4), t.addEventListener("open", () => {
      this.eventSource === t && this.clearConnectionTimer();
    }), t.addEventListener("notification.new", (r) => {
      this.dispatch("notification.new", JSON.parse(r.data));
    }), t.addEventListener("job.progress", (r) => {
      this.dispatch("job.progress", JSON.parse(r.data));
    }), t.addEventListener("job.completed", (r) => {
      this.dispatch("job.completed", JSON.parse(r.data));
    }), t.addEventListener("job.failed", (r) => {
      this.dispatch("job.failed", JSON.parse(r.data));
    }), t.addEventListener("heartbeat", () => {
      this.eventSource === t && (this.reconnectAttempts = 0);
    }), t.addEventListener("close", (r) => {
      var s;
      if (this.eventSource !== t) return;
      let i = !1;
      try {
        i = ((s = JSON.parse(r.data)) == null ? void 0 : s.reason) === "timeout";
      } catch {
      }
      if (!i) {
        this.disconnect();
        return;
      }
      this.closeEventSource(), this.reconnectAttempts = 0, this.scheduleReconnect();
    }), t.onerror = () => {
      if (this.eventSource !== t) return;
      const r = t.readyState === EventSource.CLOSED;
      this.closeEventSource(), this.scheduleReconnect(r);
    };
  }
  dispatch(t, r) {
    const i = this.listeners.get(t);
    if (i) {
      const o = { type: t, data: r };
      i.forEach((a) => a(o));
    }
    const s = this.listeners.get("*");
    if (s) {
      const o = { type: t, data: r };
      s.forEach((a) => a(o));
    }
  }
  scheduleReconnect(t = !1) {
    if (this.destroyed || this.reconnectTimer !== null) return;
    const r = Math.min(
      1e3 * Math.pow(2, this.reconnectAttempts),
      this.maxReconnectDelay
    );
    this.reconnectAttempts++;
    const i = setTimeout(async () => {
      let s = !0;
      try {
        t && this.canReconnect && (s = await this.canReconnect());
      } catch {
      }
      this.destroyed || this.reconnectTimer !== i || (this.reconnectTimer = null, s && this.initEventSource());
    }, r);
    this.reconnectTimer = i;
  }
  clearReconnectTimer() {
    this.reconnectTimer !== null && (clearTimeout(this.reconnectTimer), this.reconnectTimer = null);
  }
  enableFallback(t, r = 3e3) {
    this.fallbackInterval = setInterval(async () => {
      try {
        const s = await (await fetch(t)).json();
        Array.isArray(s) && s.forEach((o) => this.dispatch(o.type, o.data));
      } catch {
      }
    }, r);
  }
  clearFallback() {
    this.fallbackInterval !== null && (clearInterval(this.fallbackInterval), this.fallbackInterval = null);
  }
  closeEventSource() {
    this.clearConnectionTimer();
    const t = this.eventSource;
    this.eventSource = null, t == null || t.close();
  }
  clearConnectionTimer() {
    this.connectionTimer !== null && (clearTimeout(this.connectionTimer), this.connectionTimer = null);
  }
}
class Hs {
  constructor(t) {
    this.api = new ne(), this.jobStatusId = null, this.currentJob = null, t.addController(this);
  }
  hostDisconnected() {
    this.stop();
  }
  watch(t, r) {
    this.stop(), this.jobStatusId = t, this.onJobUpdate = r.onUpdate, this.onJobFinished = r.onFinished;
    try {
      this.sse = new hi("/api/sse/notifications");
      const i = ["job.progress", "job.completed", "job.failed"];
      for (const s of i)
        this.sse.on(s, () => this.refresh());
      this.sse.connect();
    } catch {
    }
    this.refresh();
  }
  stop() {
    var t;
    (t = this.sse) == null || t.disconnect(), this.sse = void 0, this.jobStatusId = null;
  }
  /** Re-fetch the tracked job; called on every SSE job event. */
  async refresh() {
    var s, o;
    const t = this.jobStatusId;
    if (!t) return;
    const r = await this.api.get(`/api/jobs/${t}`);
    if (r.error || !r.data) return;
    const i = r.data;
    this.currentJob = i, i.status === "completed" || i.status === "failed" ? ((s = this.onJobFinished) == null || s.call(this, i), this.stop()) : (o = this.onJobUpdate) == null || o.call(this, i);
  }
}
var Ws = Object.defineProperty, Ks = Object.getOwnPropertyDescriptor, Nt = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Ks(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Ws(t, r, s), s;
};
function Yt(e) {
  var r;
  let t = e.activeElement;
  for (; (r = t == null ? void 0 : t.shadowRoot) != null && r.activeElement; ) t = t.shadowRoot.activeElement;
  return t;
}
function Gs(e) {
  const t = (i) => Array.from(i.children).flatMap((s) => s instanceof HTMLSlotElement ? s.assignedElements({ flatten: !0 }).flatMap(r) : r(s)), r = (i) => !(i instanceof HTMLElement) || !i.getClientRects().length || getComputedStyle(i).visibility === "hidden" || i.inert ? [] : [...i.tabIndex >= 0 && !i.matches(":disabled") ? [i] : [], ...t(i.shadowRoot ?? i)];
  return t(e);
}
let ct = class extends x {
  constructor() {
    super(...arguments), this.open = !1, this.heading = "", this.placement = "center", this._opener = null;
  }
  connectedCallback() {
    super.connectedCallback(), this.requestUpdate();
  }
  disconnectedCallback() {
    var e;
    super.disconnectedCallback(), this._hideDialog((e = this.shadowRoot) == null ? void 0 : e.querySelector("dialog"));
  }
  updated() {
    var t;
    const e = (t = this.shadowRoot) == null ? void 0 : t.querySelector("dialog");
    if (!(!e || !this.isConnected))
      if (this.open && !e.open) {
        const r = Yt(this.ownerDocument);
        this._opener = r instanceof HTMLElement ? r : null, typeof e.showModal == "function" ? e.showModal() : e.open = !0;
      } else !this.open && e.open && this._hideDialog(e);
  }
  openModal() {
    this.open = !0;
  }
  close() {
    var e;
    this.open && (this.open = !1, this._hideDialog((e = this.shadowRoot) == null ? void 0 : e.querySelector("dialog")), this.dispatchEvent(new CustomEvent("close")));
  }
  _hideDialog(e) {
    e != null && e.open && (typeof e.close == "function" ? e.close() : e.open = !1);
    const t = this._opener;
    this._opener = null, t != null && t.isConnected && Yt(this.ownerDocument) === this.ownerDocument.body && t.focus();
  }
  _onKeydown(e) {
    var l;
    if (e.key !== "Tab" || e.defaultPrevented) return;
    const t = (l = this.shadowRoot) == null ? void 0 : l.querySelector("dialog");
    if (!t || !this.open) return;
    const r = Gs(t);
    if (!r.length) return;
    const i = Yt(this.ownerDocument), s = r.findIndex((d) => d === i);
    if (!(e.shiftKey ? s === 0 : s === r.length - 1)) return;
    const a = e.shiftKey ? r.length - 1 : 0;
    e.preventDefault(), r[a].focus();
  }
  _onCancel(e) {
    e.preventDefault(), this.close();
  }
  _onDialogPointer(e) {
    const t = e.currentTarget;
    if (e.target !== t) return;
    const { left: r, top: i, right: s, bottom: o } = t.getBoundingClientRect();
    (e.clientX < r || e.clientX > s || e.clientY < i || e.clientY > o) && this.close();
  }
  render() {
    return n`
            <dialog part="dialog" aria-modal="true" aria-labelledby="fp-modal-title"
                @cancel=${this._onCancel} @keydown=${this._onKeydown} @click=${this._onDialogPointer}>
                <div part="header" class="header">
                    <h2 part="title" class="title" id="fp-modal-title"><slot name="heading">${this.heading}</slot></h2>
                    <button type="button" part="close" class="close-btn" @click=${this.close} aria-label="Close">&times;</button>
                </div>
                <div part="body" class="body">
                    <slot></slot>
                </div>
                <div part="footer" class="footer">
                    <button type="button" part="cancel" class="btn-secondary" @click=${this.close}>
                        ${this.getAttribute("cancel-text") || "Cancel"}
                    </button>
                    <slot name="actions"></slot>
                </div>
            </dialog>
        `;
  }
};
ct.styles = w`
        dialog {
            position: fixed;
            inset: 0;
            margin: auto;
            inline-size: min(600px, calc(100% - 32px));
            max-block-size: 85dvh;
            padding: 0;
            border: 0;
            border-radius: var(--fp-radius-lg, 8px);
            background: var(--fp-modal-bg, #fff);
            color: var(--fp-text-color, #1e293b);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
        }
        dialog::backdrop { background: rgba(0, 0, 0, 0.4); }
        :host([placement="end"]) dialog {
            inset-inline-start: auto;
            margin: 0;
            max-block-size: none;
            block-size: 100%;
            border-start-end-radius: 0;
            border-end-end-radius: 0;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 20px;
            border-block-end: 1px solid var(--fp-border-color, #e2e8f0);
        }
        .title {
            font-size: 1.125rem;
            font-weight: 600;
            margin: 0;
        }
        .close-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.25rem;
            color: var(--fp-text-color, #1e293b);
            padding: 8px;
            line-height: 1;
        }
        .body { padding: 20px; }
        .footer {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 8px;
            padding: 16px 20px;
            border-block-start: 1px solid var(--fp-border-color, #e2e8f0);
        }
        .btn-secondary {
            padding: 8px 12px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            background: var(--fp-card-bg, #fff);
            color: var(--fp-text-color, #1e293b);
            cursor: pointer;
        }
        :focus-visible {
            outline: 2px solid var(--fp-primary-color, #3b82f6);
            outline-offset: 2px;
        }
    `;
Nt([
  p({ type: Boolean, reflect: !0 })
], ct.prototype, "open", 2);
Nt([
  p({ type: String })
], ct.prototype, "heading", 2);
Nt([
  p({ type: String, reflect: !0 })
], ct.prototype, "placement", 2);
ct = Nt([
  k("fp-modal")
], ct);
var Js = Object.defineProperty, Qs = Object.getOwnPropertyDescriptor, V = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Qs(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Js(t, r, s), s;
};
let U = class extends x {
  constructor() {
    super(...arguments), this.open = !1, this.resourceSlug = "", this.importModes = ["create"], this._step = "upload", this._preview = null, this._mapping = {}, this._file = null, this._delimiter = ",", this._mode = "create", this._importModes = ["create"], this._job = null, this._outcome = null, this._error = "", this._submitting = !1, this.watcher = new Hs(this);
  }
  willUpdate(e) {
    (e.has("importModes") || e.has("open")) && (this._importModes = this.importModes.length > 0 ? this.importModes : ["create"], this._importModes.includes(this._mode) || (this._mode = this._importModes[0] ?? "create"));
  }
  _close() {
    this.open = !1, this.watcher.stop(), this.dispatchEvent(new CustomEvent("fp-import-closed", { bubbles: !0, composed: !0 }));
  }
  _onFileChange(e) {
    const t = e.target.files;
    this._file = t && t.length > 0 ? t[0] : null;
  }
  _onMapChange(e, t) {
    const r = { ...this._mapping };
    t ? r[e] = t : delete r[e], this._mapping = r;
  }
  async _runPreview(e) {
    const t = this._file;
    if (t) {
      this._error = "";
      try {
        const r = await Tr(this.resourceSlug, "preview", t, this._mapping, this._delimiter, this._mode);
        this._preview = r, this._mapping = { ...r.mapping ?? {} }, this._step = e;
      } catch (r) {
        this._error = (r == null ? void 0 : r.message) ?? "Preview failed.";
      }
    }
  }
  async _start() {
    const e = this._file;
    if (e) {
      this._error = "", this._submitting = !0;
      try {
        const t = await Tr(this.resourceSlug, "start", e, this._mapping, this._delimiter, this._mode);
        this._job = { id: String(t.jobId), status: "pending", progress: 0 }, this._step = "running", this.watcher.watch(String(t.jobId), {
          onUpdate: () => {
            this._job = this.watcher.currentJob;
          },
          onFinished: () => this._finishFromWatcher()
        });
      } catch (t) {
        this._error = (t == null ? void 0 : t.message) ?? "Import failed to start.";
      } finally {
        this._submitting = !1;
      }
    }
  }
  _finishFromWatcher() {
    const e = this.watcher.currentJob;
    e && this._finish(e);
  }
  _finish(e) {
    this._job = e;
    const t = String(e.message ?? ""), r = /Imported (\d+) created, (\d+) updated(?:, (\d+) failed)?/.exec(t), i = /Imported (\d+) rows?(?:, (\d+) failed)?/.exec(t);
    this._outcome = {
      created: r ? Number(r[1]) : i ? Number(i[1]) : 0,
      failed: r ? r[3] ? Number(r[3]) : 0 : i && i[2] ? Number(i[2]) : 0
    }, this._step = "done", this.dispatchEvent(new CustomEvent("fp-import-completed", { bubbles: !0, composed: !0 }));
  }
  render() {
    return this.open ? n`
            <fp-modal .open=${this.open} heading="Import CSV" data-fp-import-modal @close=${this._close}>
                ${this._error ? n`<div class="error-banner" role="alert">${this._error}</div>` : ""}
                ${this._step === "upload" ? this._renderUpload() : ""}
                ${this._preview !== null && (this._step === "mapping" || this._step === "preview") ? this._renderMapping() : ""}
                ${this._step === "running" ? this._renderRunning() : ""}
                ${this._step === "done" ? this._renderDone() : ""}
            </fp-modal>
        ` : m;
  }
  _renderUpload() {
    return n`
            <div>
                <label style="display:block;font-size:0.85rem;margin-bottom:6px;">CSV file</label>
                <input type="file" accept=".csv,text/csv" data-fp-import-file @change=${this._onFileChange}>
                ${this._importModes.length > 1 ? n`
                    <label style="display:block;font-size:0.85rem;margin:10px 0 6px;">Mode</label>
                    <select data-fp-import-mode .value=${this._mode}
                        @change=${(e) => {
      this._mode = e.target.value;
    }}>
                        ${this._importModes.map((e) => n`
                            <option value=${e} ?selected=${this._mode === e}>
                                ${e === "create" ? "Create new rows" : e === "update" ? "Update existing only" : "Upsert (create or update)"}
                            </option>
                        `)}
                    </select>
                ` : ""}
                <label style="display:block;font-size:0.85rem;margin:10px 0 6px;">Delimiter</label>
                <select data-fp-import-delimiter .value=${this._delimiter}
                    @change=${(e) => {
      this._delimiter = e.target.value;
    }}>
                    <option value=",">Comma (,)</option>
                    <option value=";">Semicolon (;)</option>
                </select>
                <div class="actions">
                    <button class="btn" data-fp-import-preview-btn @click=${() => this._runPreview("mapping")}
                        ?disabled=${!this._file || this._submitting}>
                        Preview
                    </button>
                </div>
            </div>
        `;
  }
  _renderMapping() {
    const e = this._preview;
    return n`
            <div data-fp-import-mapping>
                <p class="muted" style="margin:0 0 10px;">
                    ${e.total_rows} rows · ${e.valid_rows} valid · ${e.errors.length} with errors
                </p>
                <table>
                    <thead>
                        <tr><th>CSV column</th><th>Resource field</th></tr>
                    </thead>
                    <tbody>
                        ${e.columns.map((t) => n`
                            <tr>
                                <td>${t}</td>
                                <td>
                                    <select data-fp-import-map-column=${t} .value=${this._mapping[t] ?? ""}
                                        @change=${(r) => this._onMapChange(t, r.target.value)}>
                                        <option value="">— skip —</option>
                                        ${e.fields.map((r) => n`
                                            <option value=${r} ?selected=${this._mapping[t] === r}>${r}</option>
                                        `)}
                                    </select>
                                </td>
                            </tr>
                        `)}
                    </tbody>
                </table>
                ${this._step === "preview" && e.errors.length > 0 ? this._renderErrors(e) : ""}
                <div class="actions">
                    ${this._step === "preview" ? n`
                        <button class="btn" data-fp-import-start @click=${this._start} ?disabled=${this._submitting}>
                            Start import
                        </button>
                    ` : n`
                        <button class="btn" data-fp-import-validate @click=${() => this._runPreview("preview")}>
                            Validate rows
                        </button>
                    `}
                </div>
            </div>
        `;
  }
  _renderErrors(e) {
    return n`
            <div class="errors" data-fp-import-errors>
                ${e.errors.map((t) => n`
                    <div style="font-size:0.78rem;margin-bottom:6px;">
                        <strong>Row ${t.row}</strong>
                        ${Object.entries(t.errors).map(([r, i]) => n`
                            <div class="row-error">${r}: ${i.join(", ")}</div>
                        `)}
                    </div>
                `)}
            </div>
        `;
  }
  _renderRunning() {
    var t;
    const e = Number(((t = this._job) == null ? void 0 : t.progress) ?? 0);
    return n`
            <div data-fp-import-progress>
                <div style="font-size:0.85rem;margin-bottom:8px;">Import in progress… ${e}%</div>
                <div class="bar"><div class="bar-fill" style="width:${e}%;"></div></div>
            </div>
        `;
  }
  _renderDone() {
    var t;
    const e = this._outcome;
    return n`
            <div>
                <div style="font-size:0.9rem;">
                    ${(e == null ? void 0 : e.created) ?? 0} records imported${e && e.failed > 0 ? `, ${e.failed} failed` : ""}.
                </div>
                ${(t = this._job) != null && t.output_url && e && e.failed > 0 ? n`
                    <a class="failed" data-fp-import-failed href=${String(this._job.output_url)}>
                        Download failed rows (${e.failed})
                    </a>
                ` : ""}
                <div class="actions">
                    <button class="btn" @click=${this._close}>Close</button>
                </div>
            </div>
        `;
  }
};
U.styles = w`
        :host { display: block; font-family: var(--fp-font-family, system-ui, sans-serif); color: var(--fp-text-color, #1e293b); }
        .muted { color: var(--fp-muted-color, #64748b); font-size: 0.82rem; }
        .error-banner { padding: 10px 14px; margin-bottom: 14px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #991b1b; font-size: 0.82rem; }
        .bar { height: 10px; border-radius: 5px; background: var(--fp-border-color, #e2e8f0); overflow: hidden; }
        .bar-fill { height: 100%; background: var(--fp-primary-color, #3b82f6); border-radius: 5px; transition: width 0.3s; }
        .errors { max-height: 160px; overflow-y: auto; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; padding: 6px 10px; margin-top: 10px; }
        .row-error { color: var(--fp-error-color, #ef4444); font-size: 0.78rem; }
        table { width: 100%; font-size: 0.82rem; border-collapse: collapse; }
        th { text-align: left; padding: 4px 6px; }
        td { padding: 4px 6px; }
        select, input[type="file"] { font-size: 0.85rem; font-family: inherit; color: var(--fp-text-color, #1e293b); }
        select { padding: 2px 4px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; background: var(--fp-card-bg, #fff); }
        .actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 14px; }
        .btn { padding: 8px 18px; background: var(--fp-primary-color, #3b82f6); color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 500; }
        .btn:hover { background: var(--fp-primary-hover, #2563eb); }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        a.failed { display: inline-block; margin-top: 10px; font-size: 0.85rem; color: var(--fp-primary-color, #3b82f6); }
    `;
V([
  p({ type: Boolean })
], U.prototype, "open", 2);
V([
  p({ type: String, attribute: "resource-slug" })
], U.prototype, "resourceSlug", 2);
V([
  p({
    attribute: "import-modes",
    converter: {
      fromAttribute: (e) => {
        if (!e) return ["create"];
        try {
          const t = JSON.parse(e);
          return Array.isArray(t) && t.length > 0 ? t.map(String) : ["create"];
        } catch {
          return ["create"];
        }
      }
    }
  })
], U.prototype, "importModes", 2);
V([
  c()
], U.prototype, "_step", 2);
V([
  c()
], U.prototype, "_preview", 2);
V([
  c()
], U.prototype, "_mapping", 2);
V([
  c()
], U.prototype, "_file", 2);
V([
  c()
], U.prototype, "_delimiter", 2);
V([
  c()
], U.prototype, "_mode", 2);
V([
  c()
], U.prototype, "_importModes", 2);
V([
  c()
], U.prototype, "_job", 2);
V([
  c()
], U.prototype, "_outcome", 2);
V([
  c()
], U.prototype, "_error", 2);
V([
  c()
], U.prototype, "_submitting", 2);
U = V([
  k("fp-import-dialog")
], U);
var Xs = Object.defineProperty, Ys = Object.getOwnPropertyDescriptor, b = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Ys(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Xs(t, r, s), s;
};
const Dr = "fp:columns:", Zs = 300;
let g = class extends x {
  constructor() {
    super(...arguments), this.api = new ne(), this._schemaRendererPlugins = qr(), this.retry = new cr(this, { maxAttempts: 5, baseDelayMs: 500 }), this.schemaUrl = "", this.dataUrl = "", this.initialData = null, this.relationConfig = null, this.parentId = 0, this.parentResource = "", this.formUrl = "", this.resourceLabel = "Record", this.resourceSlug = "", this.canEdit = !1, this.canDelete = !1, this._state = "initial", this._error = null, this._operationError = null, this._columns = [], this._data = [], this._total = 0, this._page = 1, this._perPage = 15, this._sortField = "", this._sortDir = "asc", this._selected = /* @__PURE__ */ new Set(), this._searchQuery = "", this._cursorMode = !1, this._nextCursor = null, this._prevCursor = null, this._currentCursor = null, this._cursorDirection = "next", this._columnVisibility = {}, this._columnOrder = [], this._columnWidths = {}, this._showColumnsMenu = !1, this._resizing = null, this._showFilters = !1, this._columnFilters = {}, this._filterDebounceTimers = {}, this._searchDebounceTimer = null, this._draggedColumn = null, this._inlineEditing = null, this._inlineValue = "", this._inlineError = null, this._inlineSaving = !1, this._expandedRows = /* @__PURE__ */ new Set(), this._expandedData = {}, this._groupBy = null, this._collapsedGroups = /* @__PURE__ */ new Set(), this._groupsOnly = !1, this._summaries = null, this._summaryScope = "page", this.canImport = !1, this._importEnabled = !1, this._importModes = ["create"], this._showImportModal = !1, this._importDirty = !1, this._showCreateModal = !1, this._showEditModal = !1, this._showDeleteConfirm = !1, this._editingRecord = null, this._deletingRecord = null, this._modalFormData = {}, this._modalErrors = {}, this._modalGeneralError = "", this._modalSubmitting = !1, this._stickyHeader = !0, this._actions = [], this._bulkActionSchemas = [], this._showActionConfirm = !1, this._pendingAction = null, this._actionLoading = !1, this._prepareLoading = !1, this._prepareError = "", this._prepareConfirm = null, this._prepareState = null, this._prepareReady = !1, this._actionConflict = null, this._inFlightActionId = null, this._resourceStates = {}, this._relationFormSchema = [], this._currentResource = "";
  }
  get _renderers() {
    return this.rendererPlugins ?? this._schemaRendererPlugins;
  }
  async connectedCallback() {
    super.connectedCallback(), this._currentResource = this._extractResource(), this._loadColumnState(), this._onActionConfirmKeydown = (e) => {
      e.key === "Escape" && this._showActionConfirm && (e.preventDefault(), this._cancelAction());
    }, document.addEventListener("keydown", this._onActionConfirmKeydown), this.initialData ? (this._data = this.initialData, this._state = this.initialData.length === 0 ? "empty" : "populated", await this.loadSchema()) : await this.load();
  }
  disconnectedCallback() {
    super.disconnectedCallback(), this._onActionConfirmKeydown && (document.removeEventListener("keydown", this._onActionConfirmKeydown), this._onActionConfirmKeydown = void 0);
  }
  _extractResource() {
    if (this.resourceSlug) return this.resourceSlug;
    const t = (this.schemaUrl || this.dataUrl).match(/(?:schema|api)\/([^/?]+)/);
    return t ? t[1] : "";
  }
  _loadColumnState() {
    const e = this._currentResource;
    if (e)
      try {
        const t = localStorage.getItem(`${Dr}${e}`);
        if (t) {
          const r = JSON.parse(t);
          r.visibility && (this._columnVisibility = r.visibility), r.order && (this._columnOrder = r.order), r.widths && (this._columnWidths = r.widths), r.filters && (this._columnFilters = r.filters);
        }
      } catch {
      }
  }
  _saveColumnState() {
    const e = this._currentResource;
    if (!e) return;
    this._beginAccessControlledOperation();
    const t = {
      visibility: this._columnVisibility,
      order: this._columnOrder,
      widths: this._columnWidths,
      filters: this._columnFilters
    };
    try {
      localStorage.setItem(`${Dr}${e}`, JSON.stringify(t));
    } catch {
    }
    this.api.post("/api/preferences/columns", {
      resource: this._getResourceSlug(),
      columns: Object.entries(this._columnVisibility).map(([r, i]) => ({ name: r, visible: i })),
      widths: this._columnWidths
    }).then((r) => {
      r.error && this._handleAccessError(r.error);
    }).catch(() => {
    });
  }
  async loadSchema() {
    var t, r, i, s, o, a, l;
    if (!this.schemaUrl) return;
    const e = await this.api.get(this.schemaUrl);
    if (e.error) {
      this._handleAccessError(e.error);
      return;
    }
    !e.error && ((t = e.data) != null && t.columns) && (this._schemaRendererPlugins.registerAll(e.data.rendererPlugins), this._columns = e.data.columns, this._initColumnState(), ((r = e.data.query) == null ? void 0 : r.stickyHeader) !== void 0 && (this._stickyHeader = e.data.query.stickyHeader), (i = e.data.query) != null && i.groupBy && (this._groupBy = e.data.query.groupBy), this._groupsOnly = ((s = e.data.query) == null ? void 0 : s.groupsOnly) === !0, this._applyGroupsOnly(), this._importEnabled = ((o = e.data.import) == null ? void 0 : o.enabled) === !0 || this.canImport, this._importModes = Array.isArray((a = e.data.import) == null ? void 0 : a.modes) && e.data.import.modes.length > 0 ? e.data.import.modes.map(String) : ["create"], (l = e.data.query) != null && l.expandableRelation && (this.__expandableRelation = e.data.query.expandableRelation));
  }
  _initColumnState() {
    for (const e of this._columns)
      e.toggleable && this._columnVisibility[e.name] === void 0 ? this._columnVisibility[e.name] = !e.hiddenByDefault : this._columnVisibility[e.name] === void 0 && (this._columnVisibility[e.name] = !0);
    this._columnOrder.length === 0 && (this._columnOrder = this._columns.map((e) => e.name));
  }
  _getResourceSlug() {
    if (this.resourceSlug) return this.resourceSlug;
    const e = this.dataUrl.match(/\/api\/([^/?]+)/);
    return e ? e[1] : this._currentResource;
  }
  /** Phase 13 — nested-aware API base for record/action/soft-delete URLs. */
  _apiBase() {
    const e = this._getResourceSlug();
    return this.parentResource && this.parentId ? `/api/${this.parentResource}/${this.parentId}/${e}` : `/api/${e}`;
  }
  _isTrashed(e) {
    return (e == null ? void 0 : e.deleted_at) != null && e.deleted_at !== "";
  }
  async load() {
    var l, d, h, f, u, _, y, S, v, I, R, E, W, A, me, ge, Ie, Ce, Ee, Pt, Rt;
    if (this._state = this._data.length > 0 ? "reloading" : "loading", this._error = null, !this.schemaUrl || !this.dataUrl) {
      console.error("Panelume: schemaUrl or dataUrl is empty", { schemaUrl: this.schemaUrl, dataUrl: this.dataUrl }), this._state = "schemaError", this._error = { status: 0, message: "Component attributes missing: schema-url or data-url not set.", retryable: !1 };
      return;
    }
    const e = await this.api.get(this.schemaUrl);
    if (e.error) {
      if (this._handleAccessError(e.error)) return;
      this._state = "schemaError", this._error = e.error, e.error.retryable && (this.retry.reset(), this.retry.retry(() => this.load()));
      return;
    }
    this._schemaRendererPlugins.registerAll((l = e.data) == null ? void 0 : l.rendererPlugins), this._columns = ((d = e.data) == null ? void 0 : d.columns) || [], this._initColumnState();
    const t = ((f = (h = e.data) == null ? void 0 : h.query) == null ? void 0 : f.pagination) || "page";
    if (this._cursorMode = t === "cursor", ((_ = (u = e.data) == null ? void 0 : u.query) == null ? void 0 : _.stickyHeader) !== void 0 && (this._stickyHeader = e.data.query.stickyHeader), (S = (y = e.data) == null ? void 0 : y.query) != null && S.groupBy && (this._groupBy = e.data.query.groupBy), this._groupsOnly = ((I = (v = e.data) == null ? void 0 : v.query) == null ? void 0 : I.groupsOnly) === !0, this._applyGroupsOnly(), this._importEnabled = ((E = (R = e.data) == null ? void 0 : R.import) == null ? void 0 : E.enabled) === !0 || this.canImport, this._importModes = Array.isArray((A = (W = e.data) == null ? void 0 : W.import) == null ? void 0 : A.modes) && e.data.import.modes.length > 0 ? e.data.import.modes.map(String) : ["create"], (ge = (me = e.data) == null ? void 0 : me.query) != null && ge.expandableRelation && (this.__expandableRelation = e.data.query.expandableRelation), this._actions = ((Ie = e.data) == null ? void 0 : Ie.actions) || [], this._bulkActionSchemas = (((Ce = e.data) == null ? void 0 : Ce.actions) || []).filter((te) => te.bulk), this._resourceStates = ((Ee = e.data) == null ? void 0 : Ee.states) || {}, (Pt = this.relationConfig) != null && Pt.formSchema && (this._relationFormSchema = this.relationConfig.formSchema), !this.relationConfig && this.formUrl) {
      const te = await this.api.get(this.formUrl);
      if (te.error) {
        if (this._handleAccessError(te.error)) return;
      } else
        this._relationFormSchema = ((Rt = te.data) == null ? void 0 : Rt.fields) ?? [];
    }
    const r = { per_page: String(this._perPage) };
    this._cursorMode ? this._currentCursor && this._cursorDirection && (r.cursor = this._currentCursor, r.direction = this._cursorDirection) : r.page = String(this._page);
    const i = this._sortField ? this._sortDir === "desc" ? `-${this._sortField}` : this._sortField : "";
    i && (r.sort = i), this._searchQuery && (r.search = this._searchQuery);
    const s = Object.entries(this._columnFilters).filter(([te, st]) => st !== "" && st !== null);
    if (s.length > 0)
      for (const [te, st] of s)
        r[`filter[${te}]`] = st;
    this._hasSummaries() && (r.summary = this._summaryScope);
    const o = await this.api.get(`${this.dataUrl}?${new URLSearchParams(r)}`);
    if (o.error) {
      if (this._handleAccessError(o.error)) return;
      this._state = "error", this._error = o.error, o.error.retryable && this.retry.retry(() => this.load());
      return;
    }
    const a = o.data;
    this._summaries = (a == null ? void 0 : a.summaries) ?? null, this._cursorMode ? (this._data = (a == null ? void 0 : a.data) || [], this._nextCursor = (a == null ? void 0 : a.next_cursor) || null, this._prevCursor = (a == null ? void 0 : a.prev_cursor) || null, this._perPage = (a == null ? void 0 : a.perPage) || 15) : (this._data = (a == null ? void 0 : a.data) || [], this._total = (a == null ? void 0 : a.total) || 0, this._page = (a == null ? void 0 : a.currentPage) || 1, this._perPage = (a == null ? void 0 : a.perPage) || 15), this._state = this._data.length === 0 ? "empty" : "populated", this.retry.reset(), this._columnOrder.length === 0 && (this._columnOrder = this._columns.map((te) => te.name));
  }
  // ---- Helper: visible and ordered columns ----
  _getVisibleColumns() {
    let e = this._columns;
    if (this._columnOrder.length > 0) {
      const t = /* @__PURE__ */ new Map();
      this._columnOrder.forEach((r, i) => t.set(r, i)), e = [...this._columns].sort((r, i) => {
        const s = t.get(r.name) ?? 999, o = t.get(i.name) ?? 999;
        return s - o;
      });
    }
    return e.filter((t) => t.toggleable ? this._columnVisibility[t.name] !== !1 : !0);
  }
  // ---- Cursor Pagination ----
  _goNext() {
    this._nextCursor && (this._currentCursor = this._nextCursor, this._cursorDirection = "next", this.load());
  }
  _goPrev() {
    this._prevCursor && (this._currentCursor = this._prevCursor, this._cursorDirection = "prev", this.load());
  }
  // ---- Page-based Pagination ----
  _goToPage(e) {
    this._page = e, this._currentCursor = null, this.load();
  }
  _setPerPage(e) {
    this._perPage = e, this._page = 1, this._currentCursor = null, this.load();
  }
  _totalPages() {
    return Math.ceil(this._total / this._perPage) || 1;
  }
  _sortBy(e) {
    this._sortField === e ? this._sortDir = this._sortDir === "asc" ? "desc" : "asc" : (this._sortField = e, this._sortDir = "asc"), this._currentCursor = null, this.load();
  }
  // ---- Row Selection ----
  _toggleSelect(e) {
    const t = new Set(this._selected);
    t.has(e) ? t.delete(e) : t.add(e), this._selected = t;
  }
  _toggleSelectAll() {
    this._selected = this._selected.size === this._data.length ? /* @__PURE__ */ new Set() : new Set(this._data.map((e) => e.id).filter(Boolean));
  }
  async _bulkDelete() {
    const e = Array.from(this._selected);
    e.length !== 0 && (this._beginAccessControlledOperation(), this._pendingAction = {
      action: { name: "delete", label: "Delete", danger: !0, requiresConfirmation: !0, confirm: `Delete ${e.length} selected record(s)? This action cannot be undone.`, bulk: !0 },
      rows: this._data.filter((t) => this._selected.has(t.id)),
      callback: async () => {
        const t = await this.api.post(`${this._apiBase()}/bulk-delete`, { ids: e });
        t.error && this._handleAccessError(t.error) || (t.data ? (this._selected = /* @__PURE__ */ new Set(), O.success(`Deleted ${t.data.deleted} record(s)`), this.load()) : O.error("Failed to delete records"));
      }
    }, this._showActionConfirm = !0);
  }
  // ---- Column Toggle ----
  _toggleColumnVisibility(e) {
    this._columnVisibility = {
      ...this._columnVisibility,
      [e]: !this._columnVisibility[e]
    }, this._saveColumnState();
  }
  _toggleColumnsMenu(e) {
    if (e.stopPropagation(), this._showColumnsMenu = !this._showColumnsMenu, this._showColumnsMenu) {
      const t = (r) => {
        r.target.closest(".columns-dropdown") || (this._showColumnsMenu = !1, document.removeEventListener("click", t));
      };
      setTimeout(() => document.addEventListener("click", t), 0);
    }
  }
  // ---- Drag and Drop Column Reorder ----
  _onDragStart(e, t) {
    this._draggedColumn = t, e.dataTransfer && (e.dataTransfer.effectAllowed = "move", e.dataTransfer.setData("text/plain", t));
  }
  _onDragOver(e) {
    e.preventDefault(), e.dataTransfer && (e.dataTransfer.dropEffect = "move");
  }
  _onDrop(e, t) {
    if (e.preventDefault(), !this._draggedColumn || this._draggedColumn === t) return;
    const r = [...this._columnOrder], i = r.indexOf(this._draggedColumn), s = r.indexOf(t);
    i === -1 || s === -1 || (r.splice(i, 1), r.splice(s, 0, this._draggedColumn), this._columnOrder = r, this._draggedColumn = null, this._saveColumnState(), this.requestUpdate());
  }
  _onDragEnd() {
    this._draggedColumn = null;
  }
  // ---- Column Resize ----
  _startResize(e, t) {
    e.preventDefault();
    const r = e.target.closest("th");
    if (!r) return;
    const i = r.offsetWidth, s = getComputedStyle(r).direction === "rtl" ? -1 : 1;
    this._resizing = { column: t, startX: e.clientX, startWidth: i };
    const o = (l) => {
      if (!this._resizing) return;
      const d = s * (l.clientX - this._resizing.startX), h = Math.max(40, this._resizing.startWidth + d);
      this._columnWidths = { ...this._columnWidths, [t]: h }, this.requestUpdate();
    }, a = () => {
      this._resizing = null, this._saveColumnState(), document.removeEventListener("mousemove", o), document.removeEventListener("mouseup", a);
    };
    document.addEventListener("mousemove", o), document.addEventListener("mouseup", a);
  }
  // ---- Inline Editing ----
  _startInlineEdit(e, t) {
    const r = e.id;
    r !== void 0 && (this._inlineEditing = { rowId: r, field: t }, this._inlineValue = String(e[t] ?? ""), this._inlineError = null, this._inlineSaving = !1);
  }
  _cancelInlineEdit() {
    this._inlineEditing = null, this._inlineValue = "", this._inlineError = null, this._inlineSaving = !1;
  }
  async _saveInlineEdit() {
    if (!this._inlineEditing) return;
    this._beginAccessControlledOperation();
    const { rowId: e, field: t } = this._inlineEditing;
    this._inlineSaving = !0, this._inlineError = null;
    const r = await this.api.patch(
      `${this._apiBase()}/${e}/field`,
      { field: t, value: this._inlineValue }
    );
    if (r.error) {
      if (this._inlineSaving = !1, this._handleAccessError(r.error)) return;
      if (r.error.errors) {
        const s = r.error.errors[t];
        this._inlineError = s ? s.join(", ") : r.error.message;
      } else
        this._inlineError = r.error.message || "Save failed.";
      return;
    }
    const i = this._data.find((s) => s.id === e);
    i && (i[t] = this._inlineValue), this._data = [...this._data], this._inlineEditing = null, this._inlineSaving = !1, O.success("Saved");
  }
  _onInlineKeydown(e) {
    e.key === "Enter" ? (e.preventDefault(), this._saveInlineEdit()) : e.key === "Escape" && this._cancelInlineEdit();
  }
  // ---- Expandable Rows ----
  async _toggleExpand(e) {
    var t;
    if (this._beginAccessControlledOperation(), this._expandedRows.has(e)) {
      const r = new Set(this._expandedRows);
      r.delete(e), this._expandedRows = r;
      const i = { ...this._expandedData };
      delete i[e], setTimeout(() => {
        this._expandedData = i;
      }, 300);
    } else {
      const r = new Set(this._expandedRows);
      r.add(e), this._expandedRows = r;
      const i = this.__expandableRelation;
      if (i) {
        const s = this._getResourceSlug(), o = await this.api.get(
          `/api/${s}/${e}/related/${i}?per_page=5`
        );
        o.error ? this._handleAccessError(o.error) : this._expandedData = {
          ...this._expandedData,
          [e]: ((t = o.data) == null ? void 0 : t.data) || []
        };
      }
    }
  }
  _isExpanded(e) {
    return this._expandedRows.has(e);
  }
  // ---- CRUD Modal Methods ----
  get _canCreate() {
    return this.relationConfig ? !!this.relationConfig.creatable : !!this.formUrl;
  }
  /** A server-rendered table skips the form schema request on first paint. */
  _needsFormSchema() {
    return this.relationConfig ? (this._relationFormSchema = this.relationConfig.formSchema ?? [], !1) : this._relationFormSchema.length === 0 && !!this.formUrl;
  }
  /** @returns false when an access problem was reported and the form must stay closed. */
  async _loadFormSchema() {
    var t;
    this._beginAccessControlledOperation();
    const e = await this.api.get(this.formUrl);
    return e.error ? this._handleAccessError(e.error) ? !1 : (this._modalGeneralError = e.error.message || "Failed to load the form.", !0) : (this._relationFormSchema = ((t = e.data) == null ? void 0 : t.fields) ?? [], !0);
  }
  async _openCreateModal() {
    this._modalFormData = {}, this._modalErrors = {}, this._modalGeneralError = "", !(this._needsFormSchema() && !await this._loadFormSchema()) && (this._showCreateModal = !0);
  }
  _closeCreateModal() {
    this._showCreateModal = !1;
  }
  async _openEditModal(e) {
    this._modalErrors = {}, this._modalGeneralError = "", !(this._needsFormSchema() && !await this._loadFormSchema()) && (this._editingRecord = e, this._modalFormData = { ...e }, this._showEditModal = !0);
  }
  _closeEditModal() {
    this._showEditModal = !1, this._editingRecord = null;
  }
  _confirmDelete(e) {
    this._deletingRecord = e, this._showDeleteConfirm = !0;
  }
  _cancelDelete() {
    this._showDeleteConfirm = !1, this._deletingRecord = null;
  }
  _confirmDetach(e) {
    this._deletingRecord = e, this._showDeleteConfirm = !0;
  }
  _onModalInput(e) {
    const t = e.target;
    this._modalFormData = { ...this._modalFormData, [t.name]: t.value };
    const r = { ...this._modalErrors };
    delete r[t.name], this._modalErrors = r;
  }
  get _rowEditEnabled() {
    var e;
    return !!((e = this.relationConfig) != null && e.editable || !this.relationConfig && this.canEdit);
  }
  get _rowDeleteEnabled() {
    var e;
    return !!((e = this.relationConfig) != null && e.deletable || !this.relationConfig && this.canDelete);
  }
  _buildCrudEndpoint() {
    if (!this.relationConfig)
      return this.dataUrl;
    if (!this.parentId) return "";
    let e = this.dataUrl;
    const t = e.match(/\/api\/(.+?)\/(\d+)\/related\/(.+)/);
    return t ? `/api/${t[1]}/${this.parentId}/relations/${t[3]}` : e.includes("/relations/") ? e : "";
  }
  async _submitCreate() {
    const e = this._buildCrudEndpoint();
    if (!e) return;
    const t = this._writableModalData();
    if (!t) return;
    this._beginAccessControlledOperation(), this._modalSubmitting = !0, this._modalGeneralError = "";
    const r = await this.api.post(e, t);
    if (r.error) {
      if (this._modalSubmitting = !1, this._handleAccessError(r.error)) return;
      r.error.errors && (this._modalErrors = r.error.errors), this._modalGeneralError = r.error.message || "Failed to create record.";
      return;
    }
    this._modalSubmitting = !1, this._closeCreateModal(), O.success("Record created successfully"), this.load();
  }
  async _submitEdit() {
    if (!this._editingRecord) return;
    const e = this._buildCrudEndpoint();
    if (!e) return;
    const t = this._writableModalData();
    if (!t) return;
    this._beginAccessControlledOperation(), this._modalSubmitting = !0, this._modalGeneralError = "";
    const r = this._editingRecord.id, i = await this.api.patch(`${e}/${r}`, t);
    if (i.error) {
      if (this._modalSubmitting = !1, this._handleAccessError(i.error)) return;
      i.error.errors && (this._modalErrors = i.error.errors), this._modalGeneralError = i.error.message || "Failed to update record.", this._focusFirstModalError();
      return;
    }
    this._modalSubmitting = !1, this._closeEditModal(), O.success("Record updated successfully"), this.load();
  }
  async _confirmDeleteAction() {
    if (!this._deletingRecord) return;
    const e = this._buildCrudEndpoint();
    if (!e) return;
    this._beginAccessControlledOperation();
    const t = this._deletingRecord.id, r = await this.api.delete(`${e}/${t}`);
    if (r.error) {
      if (this._cancelDelete(), this._handleAccessError(r.error)) return;
      O.error(r.error.message || "Operation failed");
      return;
    }
    this._cancelDelete(), O.success("Record deleted"), this.load();
  }
  _renderModalForm() {
    if (!this._relationFormSchema.length)
      return this._modalGeneralError ? n`<div role="alert" part="form-error" class="general-error">${this._modalGeneralError}</div>` : n`<p class="missing-form">No form fields configured.</p>`;
    const e = this._lockedFieldsForCurrentRow();
    return n`
            <div part="form" class="modal-form">
                ${this._modalGeneralError ? n`<div role="alert" part="form-error" class="general-error">${this._modalGeneralError}</div>` : ""}
                ${Array.from(at(this._relationFormSchema, this._modalFormData), (t) => this._renderModalField(t, e))}
            </div>
        `;
  }
  /** @returns Set of field names locked by lockAfter for the editing row's state. */
  _lockedFieldsForCurrentRow() {
    var r;
    const e = /* @__PURE__ */ new Set(), t = this._editingRecord || this._modalFormData;
    if (!t) return e;
    for (const [i, s] of Object.entries(this._resourceStates || {})) {
      const o = String(t[i] ?? ""), a = ((r = s == null ? void 0 : s.lockAfter) == null ? void 0 : r[o]) ?? [];
      for (const l of a) e.add(l);
    }
    return e;
  }
  _lockedFieldHint(e) {
    return `Locked while the order is ${e}.`;
  }
  _stripLockedFields(e) {
    const t = { ...e };
    for (const r of this._lockedFieldsForCurrentRow()) delete t[r];
    return t;
  }
  _writableModalData() {
    var s;
    const e = this._stripLockedFields(this._modalFormData), t = new Set(at(this._relationFormSchema, this._modalFormData));
    for (const o of at(this._relationFormSchema, this._modalFormData, !0))
      (!t.has(o) || pr(o, this._modalFormData)) && delete e[o.name];
    const r = Array.from(((s = this.shadowRoot) == null ? void 0 : s.querySelectorAll("fp-modal")) ?? []).find((o) => o.open), i = (r == null ? void 0 : r.querySelectorAll(
      "[data-dependent-options], [data-conditional-required]"
    )) ?? [];
    for (const o of i) {
      if (o.hasAttribute("data-options-unavailable") && (o.required || Object.hasOwn(e, o.name)))
        return this._modalGeneralError = $("form.options_wait"), null;
      if (!o.reportValidity()) return null;
      o.hasAttribute("data-dependent-options") && !o.disabled && Object.hasOwn(e, o.name) && (e[o.name] = o.value);
    }
    return e;
  }
  _focusFirstModalError() {
    var i, s, o;
    const e = Object.keys(this._modalErrors);
    if (!e.length) return;
    const t = e[0], r = ((i = this.shadowRoot) == null ? void 0 : i.querySelector(`[name="${t}"], [data-field="${t}"]`)) ?? ((s = this.shadowRoot) == null ? void 0 : s.querySelector("input, select, textarea"));
    (o = r == null ? void 0 : r.focus) == null || o.call(r);
  }
  _renderModalField(e, t = /* @__PURE__ */ new Set()) {
    var h, f, u;
    const r = this._modalFormData[e.name] ?? "", i = this._modalErrors[e.name], s = i && i.length > 0, o = t.has(e.name), a = String(((h = this._editingRecord) == null ? void 0 : h.status) ?? ((f = this._modalFormData) == null ? void 0 : f.status) ?? "");
    if (o)
      return n`
                <div class="field locked-field" data-locked-field=${e.name}>
                    <label><span class="support-label locked-field-label">
                        ${this._lockedFieldHint(a)}
                    </span></label>
                    <input class="modal-input locked-input" type="text" name=${e.name} data-field=${e.name}
                        .value=${r} disabled aria-disabled="true" />
                </div>
            `;
    const l = (u = this._editingRecord) == null ? void 0 : u.id, d = e.type === "media" && typeof l == "number" ? { ...e, resource: e.resource ?? this._getResourceSlug(), modelId: e.modelId ?? l } : e;
    return pi({
      field: d,
      dependentOptionsUrl: this.relationConfig || this.parentResource ? void 0 : oi(this._getResourceSlug(), l),
      value: r,
      values: this._modalFormData,
      errors: this._modalErrors,
      hasError: s,
      readonly: !1,
      shadowRoot: this.shadowRoot,
      rendererPlugins: this._renderers,
      onInput: (_) => this._onModalInput(_),
      onCustomInput: (_) => this._onModalInput(_)
    });
  }
  // ---- Render Methods ----
  _renderSkeleton() {
    return n`<div class="loading-skeleton">${Array(5).fill(0).map(() => n`<div class="skeleton-row"></div>`)}</div>`;
  }
  _renderSchemaError() {
    var e;
    return this._isFullPageAccessProblem(this._error) ? n`<fp-access-state variant="full-page" .error=${this._error}></fp-access-state>` : n`
            <div class="schema-error-card">
                <div class="error-icon">!</div>
                <div class="error-title">Failed to load page configuration</div>
                <div class="error-detail">${((e = this._error) == null ? void 0 : e.message) || "The schema could not be loaded. Please try again."}</div>
                <button class="btn-retry" @click=${this.load}>Retry</button>
            </div>
        `;
  }
  _renderError() {
    var e;
    return this._isFullPageAccessProblem(this._error) ? n`<fp-access-state variant="full-page" .error=${this._error}></fp-access-state>` : n`
            <div class="state-container">
                <div class="error-icon">!</div>
                <div class="error-title">Failed to load data</div>
                <div class="error-detail">${((e = this._error) == null ? void 0 : e.message) || "An error occurred."}</div>
                <button class="btn-retry" @click=${this.load}>Retry</button>
            </div>
        `;
  }
  _renderEmpty() {
    return n`
            <div class="state-container">
                <div class="empty-icon">-</div>
                <div class="error-title">No records found</div>
                <div class="error-detail">Try adjusting your search or filters.</div>
                ${this._canCreate ? n`
                    <button part="create" class="btn-create" @click=${this._openCreateModal}>+ Create</button>
                ` : m}
            </div>
        `;
  }
  // ---- Per-Column Filter ----
  _toggleFilterRow() {
    this._showFilters = !this._showFilters;
  }
  _onColumnFilterInput(e, t) {
    this._filterDebounceTimers[e] && clearTimeout(this._filterDebounceTimers[e]), this._filterDebounceTimers[e] = setTimeout(() => {
      this._columnFilters = { ...this._columnFilters, [e]: t }, this._saveColumnState(), this._currentCursor = null, this._page = 1, this.load();
    }, Zs);
  }
  _clearColumnFilter(e) {
    const t = { ...this._columnFilters };
    delete t[e], this._columnFilters = t, this._saveColumnState(), this._currentCursor = null, this._page = 1, this.load();
  }
  // ---- Grouping ----
  _getGroupedData() {
    if (!this._groupBy) return [];
    const e = /* @__PURE__ */ new Map();
    for (const t of this._data) {
      const r = String(t[this._groupBy] ?? "(empty)");
      e.has(r) || e.set(r, []), e.get(r).push(t);
    }
    return Array.from(e.entries()).map(([t, r]) => ({ key: t, rows: r }));
  }
  _toggleGroup(e) {
    const t = new Set(this._collapsedGroups);
    t.has(e) ? t.delete(e) : t.add(e), this._collapsedGroups = t;
  }
  // ---- Summaries (Phase 10) ----
  _hasSummaries() {
    return this._columns.some((e) => Array.isArray(e.summaries) && e.summaries.length > 0);
  }
  _setSummaryScope(e) {
    this._summaryScope !== e && (this._summaryScope = e, this.load());
  }
  _formatSummaryValue(e, t) {
    if (e == null) return "—";
    const r = Number(e);
    if (!Number.isFinite(r)) return String(e);
    const i = r.toLocaleString(void 0, { maximumFractionDigits: 2 });
    return t && t.startsWith("money:") ? `${t.slice(6)} ${i}` : i;
  }
  _renderSummaryEntry(e) {
    return n`<span class="summary-entry" data-fp-summary-value=${e.type}>
            <span class="summary-entry-label">${e.label}</span>${this._formatSummaryValue(e.value, e.format)}
        </span>`;
  }
  _renderSummaryFooter(e, t, r, i) {
    const s = this._summaries;
    return !s || !e.some((o) => (s[o.name] ?? []).length > 0) ? m : n`
            <tfoot data-fp-summary>
                <tr>
                    ${r ? n`<td></td>` : ""}
                    ${t ? n`<td></td>` : ""}
                    ${e.map((o) => n`
                        <td class="summary-cell" ?data-sticky=${o.sticky}>
                            ${(s[o.name] ?? []).map((a) => this._renderSummaryEntry(a))}
                        </td>
                    `)}
                    ${i ? n`<td></td>` : ""}
                </tr>
            </tfoot>
        `;
  }
  // ---- Grouping depth (Phase 10) ----
  _groupableColumns() {
    return this._columns.filter((e) => !e.name.includes(".") && ["text", "badge", "boolean", "date"].includes(e.type ?? "text"));
  }
  /** Presentation-level default: groupsOnly without a schema group picks the first groupable column. */
  _applyGroupsOnly() {
    if (this._groupsOnly && !this._groupBy) {
      const e = this._groupableColumns();
      e.length > 0 && (this._groupBy = e[0].name);
    }
  }
  _onGroupByChange(e) {
    this._groupBy = e || null, this._collapsedGroups = /* @__PURE__ */ new Set();
  }
  /** Consecutive runs of columns sharing a columnGroup label; null when no column is grouped. */
  _columnGroupRuns(e) {
    if (!e.some((r) => r.columnGroup)) return null;
    const t = [];
    for (const r of e) {
      const i = t[t.length - 1];
      r.columnGroup && i && i.label === r.columnGroup ? i.columns.push(r) : t.push({ label: r.columnGroup ?? null, columns: [r] });
    }
    return t;
  }
  _clientAggregateText(e, t, r, i) {
    if (e === "count") return String(t.length);
    const s = t.map((o) => Number(o[r])).filter((o) => Number.isFinite(o));
    if (s.length === 0) return "—";
    switch (e) {
      case "sum":
        return this._formatSummaryValue(s.reduce((o, a) => o + a, 0), i);
      case "average":
        return this._formatSummaryValue(s.reduce((o, a) => o + a, 0) / s.length, i);
      case "range":
        return `${this._formatSummaryValue(Math.min(...s), i)}–${this._formatSummaryValue(Math.max(...s), i)}`;
      default:
        return "—";
    }
  }
  render() {
    return this._state === "initial" || this._state === "loading" ? this._renderSkeleton() : this._state === "schemaError" ? this._renderSchemaError() : this._state === "error" ? this._renderError() : n`
            ${this._operationError ? n`
                <fp-access-state
                    variant="inline"
                    .error=${this._operationError}
                    .focusTarget=${this._operationTrigger}
                ></fp-access-state>
            ` : m}
            ${this._renderActionConflict()}
            ${this._state === "empty" ? this._renderEmpty() : this._renderTable()}
            ${this._state === "reloading" ? this._renderSkeleton() : m}
            ${this._renderCreateModal()}
            ${this._renderEditModal()}
            ${this._renderDeleteConfirm()}
            ${this._renderActionConfirm()}
            ${this._importEnabled ? n`
                <fp-import-dialog
                    .open=${this._showImportModal}
                    resource-slug=${this._getResourceSlug()}
                    import-modes=${JSON.stringify(this._importModes)}
                    @fp-import-completed=${() => {
      this._importDirty = !0;
    }}
                    @fp-import-closed=${() => {
      this._showImportModal = !1, this._importDirty && (this._importDirty = !1, this.load());
    }}
                ></fp-import-dialog>
            ` : ""}
        `;
  }
  _renderTable() {
    const e = this._data.length > 0 && "id" in this._data[0], t = [10, 15, 25, 50, 100], r = this.relationConfig ? !!(this.relationConfig.creatable || this.relationConfig.editable || this.relationConfig.deletable || this.relationConfig.detachable) : !!(this.canEdit || this.canDelete), i = this._getVisibleColumns(), o = !!this.__expandableRelation, a = !!this._groupBy, l = a ? this._getGroupedData() : null;
    return n`
            <div part="toolbar" class="toolbar">
                <div part="toolbar-start" class="toolbar-left">
                    <div class="search-wrapper search-controls">
                        <input class="table-search" part="search" type="search"
                            .value=${this._searchQuery}
                            @input=${(d) => {
      const h = d.target.value;
      this._searchDebounceTimer && clearTimeout(this._searchDebounceTimer), this._searchDebounceTimer = setTimeout(() => {
        this._searchQuery = h, this._page = 1, this._currentCursor = null, this.load();
      }, 400);
    }}
                            placeholder="Search...">
                    </div>
                    <span class="toolbar-note">
                        ${this._cursorMode ? $("table.records", { count: this._data.length }) : n`${$("table.records", { count: this._total })}
                            ${this._selected.size > 0 ? ` · ${$("table.selected", { count: this._selected.size })}` : ""}`}
                    </span>
                    ${this._canCreate ? n`
                        <button part="create" class="btn-create" @click=${this._openCreateModal}>+ Create</button>
                    ` : ""}
                </div>
                <div part="toolbar-actions" class="toolbar-right"><slot name="toolbar-actions"></slot>
                    ${this._importEnabled ? n`
                        <button class="columns-dropdown-btn" data-fp-import-btn @click=${() => {
      this._showImportModal = !0;
    }}>
                            Import
                        </button>
                    ` : ""}
                    ${this._selected.size > 0 ? n`
                        <div class="bulk-actions-dropdown bulk-menu-anchor" data-fp-bulk-bar>
                            <button part="bulk-toggle" class="bulk-actions-toggle" @click=${(d) => {
      const h = d.target.nextElementSibling;
      h && h.classList.toggle("open");
    }}>
                                Bulk Actions (${this._selected.size}) ▾
                            </button>
                            <div part="bulk-menu" class="bulk-menu bulk-actions-menu">
                                ${this._bulkActionSchemas.map((d) => n`
                                    <button @click=${() => this._executeBulkAction(d)}
                                        class="bulk-option" ?data-danger=${d.danger}>
                                        ${d.icon ? n`<span class="bulk-action-icon">${d.icon}</span>` : ""}
                                        ${d.label}
                                    </button>
                                `)}
                                <button class="bulk-delete-button" @click=${this._bulkDelete}>
                                    Delete Selected
                                </button>
                            </div>
                        </div>
                    ` : ""}
                    ${["csv", "pdf", "docx", "xlsx"].map((d) => n`
                        <button class="columns-toggle" @click=${() => this._export(d)}>
                            ${d.toUpperCase()}
                        </button>
                    `)}
                    <!-- Group-by selector (Phase 10) -->
                    ${this._groupableColumns().length > 0 ? n`
                        <select class="per-page-select" data-fp-group-select
                            aria-label="Group rows by"
                            .value=${this._groupBy ?? ""}
                            @change=${(d) => this._onGroupByChange(d.target.value)}>
                            ${this._groupsOnly ? "" : n`<option value="">No grouping</option>`}
                            ${this._groupableColumns().map((d) => n`
                                <option value=${d.name} ?selected=${this._groupBy === d.name}>Group: ${d.label}</option>
                            `)}
                        </select>
                    ` : ""}
                    <!-- Summary scope toggle (Phase 10) -->
                    ${this._hasSummaries() ? n`
                        <span class="summary-toggle" role="group" aria-label="Summary scope">
                            <button class="columns-dropdown-btn" data-fp-summary-scope="page"
                                aria-pressed=${this._summaryScope === "page"}
                                @click=${() => this._setSummaryScope("page")}>Σ Page</button>
                            <button class="columns-dropdown-btn" data-fp-summary-scope="all"
                                aria-pressed=${this._summaryScope === "all"}
                                @click=${() => this._setSummaryScope("all")}>Σ All</button>
                        </span>
                    ` : ""}
                    <!-- Filter toggle button -->
                    ${i.some((d) => d.filterable) ? n`
                        <button class="columns-dropdown-btn" @click=${this._toggleFilterRow}
                            aria-pressed=${this._showFilters}>
                            ${this._showFilters ? "Hide Filters" : "Filters"}
                        </button>
                    ` : ""}
                    <!-- Columns toggle dropdown -->
                    <div class="columns-dropdown">
                        <button class="columns-dropdown-btn" @click=${this._toggleColumnsMenu}>Columns ▾</button>
                        ${this._showColumnsMenu ? n`
                            <div class="columns-menu">
                                ${this._columns.filter((d) => d.toggleable).map((d) => n`
                                    <label class="columns-menu-item">
                                        <input type="checkbox" .checked=${this._columnVisibility[d.name] !== !1}
                                            @change=${() => this._toggleColumnVisibility(d.name)}>
                                        ${d.label}
                                    </label>
                                `)}
                                ${this._columns.filter((d) => d.toggleable).length === 0 ? n`
                                    <div class="columns-menu-item cell-placeholder">No toggleable columns</div>
                                ` : ""}
                            </div>
                        ` : ""}
                    </div>
                </div>
            </div>

            <div class=${this._stickyHeader ? "table-scroll-container sticky-header" : "table-scroll-container"}>
                <table part="table">
                    <thead part="head">
                        ${this._renderHeaderRows(i, e, o, r)}
                        <!-- Filter row -->
                        ${this._showFilters && i.some((d) => d.filterable) ? n`
                            <tr class="filter-row">
                                ${o ? n`<td></td>` : ""}
                                ${e ? n`<td></td>` : ""}
                                ${i.map((d) => n`
                                    <td class="filter-cell" style=${P({ "--fp-column-width": this._columnWidths[d.name] ? this._columnWidths[d.name] + "px" : void 0 })}>
                                        ${d.filterable ? n`
                                            ${d.type === "select" || d.selectOptions ? n`
                                                <select class="filter-select"
                                                    @change=${(h) => this._onColumnFilterInput(d.name, h.target.value)}
                                                    @click=${(h) => h.stopPropagation()}>
                                                    <option value="">All</option>
                                                    ${d.selectOptions ? Object.entries(d.selectOptions).map(([h, f]) => n`
                                                        <option value=${h} ?selected=${this._columnFilters[d.name] === h}>${f}</option>
                                                    `) : ""}
                                                </select>
                                            ` : d.type === "boolean" ? n`
                                                <select class="filter-select"
                                                    @change=${(h) => this._onColumnFilterInput(d.name, h.target.value)}
                                                    @click=${(h) => h.stopPropagation()}>
                                                    <option value="">All</option>
                                                    <option value="1" ?selected=${this._columnFilters[d.name] === "1"}>Yes</option>
                                                    <option value="0" ?selected=${this._columnFilters[d.name] === "0"}>No</option>
                                                </select>
                                            ` : d.type === "date" ? n`
                                                <input class="filter-input" type="date"
                                                    .value=${this._columnFilters[d.name] || ""}
                                                    @input=${(h) => this._onColumnFilterInput(d.name, h.target.value)}
                                                    @click=${(h) => h.stopPropagation()}>
                                            ` : n`
                                                <input class="filter-input" type="text"
                                                    .value=${this._columnFilters[d.name] || ""}
                                                    placeholder="Filter..."
                                                    @input=${(h) => this._onColumnFilterInput(d.name, h.target.value)}
                                                    @click=${(h) => h.stopPropagation()}>
                                            `}
                                            ${this._columnFilters[d.name] ? n`
                                                <button class="remove-filter"
                                                    @click=${(h) => {
      h.stopPropagation(), this._clearColumnFilter(d.name);
    }}>✕</button>
                                            ` : ""}
                                        ` : ""}
                                    </td>
                                `)}
                                ${r ? n`<td></td>` : ""}
                            </tr>
                        ` : ""}
                    </thead>
                    <tbody part="body">
                        ${a && l ? this._renderGroupedRows(l, i, e, o, r) : this._renderDataRows(this._data, i, e, o, r)}
                    </tbody>
                    ${this._renderSummaryFooter(i, e, o, r)}
                </table>
            </div>

            <div part="pagination" class="pagination">
                <div part="page-size" class="pagination-left">
                    <span class="toolbar-note">Per page:</span>
                    <select aria-label="Rows per page" class="per-page-select" .value=${String(this._perPage)} @change=${(d) => this._setPerPage(Number(d.target.value))}>
                        ${t.map((d) => n`<option value=${d} ?selected=${this._perPage === d}>${d}</option>`)}
                    </select>
                </div>
                <div part="page-controls" class="pagination-right">
                    ${this._cursorMode ? n`
                        <button part="page-button" class="page-btn" @click=${this._goPrev} ?disabled=${!this._prevCursor}>
                            ← Previous
                        </button>
                        <span class="page-info">${this._data.length > 0 ? n`${this._data.length} records` : ""}</span>
                        <button part="page-button" class="page-btn" @click=${this._goNext} ?disabled=${!this._nextCursor}>
                            Next →
                        </button>
                    ` : n`
                        <button part="page-button" class="page-btn" @click=${() => this._goToPage(1)} ?disabled=${this._page <= 1}>««</button>
                        <button part="page-button" class="page-btn" @click=${() => this._goToPage(this._page - 1)} ?disabled=${this._page <= 1}>«</button>
                        <span class="page-info">${$("table.page_of", { page: this._page, total: this._totalPages() })}</span>
                        <button part="page-button" class="page-btn" @click=${() => this._goToPage(this._page + 1)} ?disabled=${this._page >= this._totalPages()}>»</button>
                        <button part="page-button" class="page-btn" @click=${() => this._goToPage(this._totalPages())} ?disabled=${this._page >= this._totalPages()}>»»</button>
                    `}
                </div>
            </div>
        `;
  }
  _renderHeaderRows(e, t, r, i) {
    const s = this._columnGroupRuns(e), o = n`
            <input aria-label="Select all rows on this page" class="selection-control" type="checkbox" .checked=${this._selected.size === this._data.length && this._data.length > 0}
                @change=${this._toggleSelectAll}>
        `;
    return s ? n`
            <tr>
                ${r ? n`
                    <th part="header-cell expand-heading" class="expand-heading" rowspan="2"></th>
                ` : ""}
                ${t ? n`
                    <th part="header-cell selection-heading" class="selection-heading" rowspan="2">
                        ${o}
                    </th>
                ` : ""}
                ${s.map((a) => a.label ? n`
                        <th colspan=${a.columns.length} class="column-group-header column-group-heading" data-fp-column-group=${a.label}
>${a.label}</th>
                    ` : a.columns.map((l) => this._renderColumnHeader(l, "2")))}
                ${i ? n`
                    <th part="header-cell actions-heading" class="actions-heading" rowspan="2">Actions</th>
                ` : ""}
            </tr>
            <tr>
                ${s.filter((a) => a.label !== null).flatMap((a) => a.columns.map((l) => this._renderColumnHeader(l)))}
            </tr>
        ` : n`
                <tr>
                    ${r ? n`
                        <th part="header-cell expand-heading" class="expand-heading"></th>
                    ` : ""}
                    ${t ? n`
                        <th part="header-cell selection-heading" class="selection-heading">
                            ${o}
                        </th>
                    ` : ""}
                    ${e.map((a) => this._renderColumnHeader(a))}
                    ${i ? n`
                        <th part="header-cell actions-heading" class="actions-heading">Actions</th>
                    ` : ""}
                </tr>
            `;
  }
  _renderColumnHeader(e, t) {
    const r = this._sortField === e.name, i = this._sortDir === "asc" ? "ascending" : "descending";
    return n`
            <th scope="col" rowspan=${t ?? m} aria-sort=${r ? i : m}
                part="header-cell" class="column-heading" ?data-sticky=${e.sticky} style=${P({ "--fp-column-width": this._columnWidths[e.name] ? this._columnWidths[e.name] + "px" : void 0 })}>
                <span class="drag-handle" draggable="true" aria-hidden="true"
                    @dragstart=${(s) => this._onDragStart(s, e.name)}
                    @dragover=${this._onDragOver}
                    @drop=${(s) => this._onDrop(s, e.name)}
                    @dragend=${this._onDragEnd}>≡</span>
                ${e.sortable ? n`
                    <button type="button" class="sort-button" @click=${() => this._sortBy(e.name)}>
                        ${e.label}
                        <span class="sort-indicator" aria-hidden="true">
                            ${r ? this._sortDir === "asc" ? "▲" : "▼" : "⇅"}
                        </span>
                    </button>
                ` : e.label}
                ${e.filterable ? n`
                    <button type="button" class="filter-icon-btn ${this._columnFilters[e.name] ? "active" : ""}"
                        @click=${this._toggleFilterRow}
                        aria-label=${"Filter " + e.label}>▼</button>
                ` : m}
                <span class="resize-handle" @mousedown=${(s) => this._startResize(s, e.name)}></span>
            </th>
        `;
  }
  _renderGroupedRows(e, t, r, i, s) {
    const o = [];
    for (const a of e) {
      const l = this._collapsedGroups.has(a.key);
      o.push(n`
                <tr class="group-header" @click=${() => this._toggleGroup(a.key)}>
                    ${i ? n`<td></td>` : ""}
                    ${r ? n`<td></td>` : ""}
                    <td colspan=${t.length + (s ? 1 : 0)}>
                        <span>${l ? "▶" : "▼"}</span>
                        <strong>${a.key}</strong>
                        <span class="group-badge">${a.rows.length}</span>
                        ${this._renderGroupSummaryChips(a, t)}
                    </td>
                </tr>
            `), l || o.push(this._renderDataRows(a.rows, t, r, i, s));
    }
    return o;
  }
  /** Per-group aggregates over the page rows for summarized columns (Phase 10). */
  _renderGroupSummaryChips(e, t) {
    return t.filter((r) => Array.isArray(r.summaries) && r.summaries.length > 0).map((r) => n`
                <span class="group-summary-chip" data-fp-group-summary>
                    ${r.summaries.map((i) => n`
                        <span class="summary-entry">
                            <span class="summary-entry-label">${i.label}</span>${this._clientAggregateText(i.type, e.rows, r.name, i.format)}
                        </span>
                    `)}
                </span>
            `);
  }
  _renderDataRows(e, t, r, i, s) {
    return e.map((o) => {
      var a;
      return n`
            <tr part="row" class="data-row"
                @mouseenter=${(l) => l.currentTarget.style.background = "var(--fp-header-bg,#f8fafc)"}
                @mouseleave=${(l) => l.currentTarget.style.background = ""}>
                ${i ? n`<td part="expand-cell" class="expand-cell">
                    <button class="expand-toggle ${this._isExpanded(o.id) ? "open" : ""}"
                        @click=${() => this._toggleExpand(o.id)}>▶</button>
                </td>` : ""}
                ${r ? n`<td part="selection-cell" class="selection-cell">
                    <input aria-label=${`Select row ${o.id}`} class="selection-control" type="checkbox" .checked=${this._selected.has(o.id)} @change=${() => this._toggleSelect(o.id)}>
                </td>` : ""}
                ${t.map((l) => this._renderCell(o, l))}
                ${s || this._actions.length > 0 ? n`
                    <td part="actions-cell" class="actions-cell">
                        ${this._rowEditEnabled && !this._isTrashed(o) ? n`
                            <button part="row-action" class="action-btn" @click=${() => this._openEditModal(o)}>Edit</button>
                        ` : ""}
                        ${this._rowDeleteEnabled && !this._isTrashed(o) ? n`
                            <button part="row-action" class="action-btn danger" @click=${() => this._confirmDelete(o)}>Delete</button>
                        ` : ""}
                        ${(a = this.relationConfig) != null && a.detachable ? n`
                            <button part="row-action" class="action-btn danger" @click=${() => this._confirmDetach(o)}>Detach</button>
                        ` : ""}
                        ${this._actions.filter((l) => l.bulk ? !1 : l.onlyWhenTrashed ? this._isTrashed(o) : !0).map((l) => n`
                            <button part="row-action" class="action-btn ${l.danger ? "danger" : ""}"
                                @click=${() => this._executeAction(o, l)}
                                title=${l.label}
                                ?disabled=${this._inFlightActionId === `${l.name}:${o.id}`}
                                aria-busy=${this._inFlightActionId === `${l.name}:${o.id}` ? "true" : "false"}>
                                ${l.icon ? n`<span part="action-icon" class="row-action-icon">${l.icon}</span>` : ""}
                                ${l.label}
                            </button>
                        `)}
                    </td>
                ` : ""}
            </tr>
            ${i && this._isExpanded(o.id) ? n`
                <tr>
                    <td class="expanded-cell" colspan=${(i ? 1 : 0) + (r ? 1 : 0) + t.length + (s ? 1 : 0)}>
                        <div class="expandable-content open">
                            <div>
                                <div class="expandable-inner">
                                    ${this._expandedData[o.id] ? this._renderSubTable(this._expandedData[o.id]) : n`<div class="loading-skeleton"><div class="skeleton-row"></div></div>`}
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            ` : ""}
        `;
    });
  }
  _renderCell(e, t) {
    const r = t.name, i = e.id;
    if (this._inlineEditing && this._inlineEditing.rowId === i && this._inlineEditing.field === r)
      return t.selectOptions ? n`<td part="cell" class="inline-cell">
                    <select class="inline-select" .value=${this._inlineValue}
                        @change=${(a) => this._inlineValue = a.target.value}
                        @keydown=${this._onInlineKeydown}
                        @blur=${() => this._saveInlineEdit()}
                        autofocus>
                        ${Object.entries(t.selectOptions).map(([a, l]) => n`
                            <option value=${a} ?selected=${this._inlineValue === a}>${l}</option>
                        `)}
                    </select>
                    ${this._inlineError ? n`<div class="inline-error">${this._inlineError}</div>` : ""}
                </td>` : n`<td part="cell" class="inline-cell">
                <input class="inline-input ${this._inlineError ? "error" : ""}" type="text"
                    .value=${this._inlineValue}
                    @input=${(a) => this._inlineValue = a.target.value}
                    @keydown=${this._onInlineKeydown}
                    @blur=${() => this._saveInlineEdit()}
                    ?disabled=${this._inlineSaving}
                    autofocus>
                ${this._inlineError ? n`<div class="inline-error">${this._inlineError}</div>` : ""}
            </td>`;
    const s = t.editable && i !== void 0, o = this._columnWidths[r];
    return n`<td part="cell" class=${s ? "data-cell editable-cell" : "data-cell"} ?data-sticky=${t.sticky}
            style=${P({ "--fp-column-width": o ? o + "px" : void 0, "--fp-column-min-width": !o && t.width != null ? t.width + "px" : void 0, "--fp-cell-alignment": t.alignment })}
            tabindex=${s ? 0 : m}
            @keydown=${(a) => {
      s && a.target === a.currentTarget && (a.key === "Enter" || a.key === "F2") && (a.preventDefault(), this._startInlineEdit(e, r));
    }}
            @dblclick=${() => s && this._startInlineEdit(e, r)}
            title=${s ? "Double-click to edit" : ""}>
            ${this._renderCellContent(e, t)}
        </td>`;
  }
  _renderCellContent(e, t) {
    const r = t.name, i = e[r] ?? "", s = t.type ?? "text", o = this._renderers, a = o.columnElement(s);
    if (a) {
      const l = (f) => n`<fp-plugin-diagnostic
                .pluginId=${s}
                .fieldType=${s}
                .reason=${f}
            ></fp-plugin-diagnostic>`, d = () => {
        if (!customElements.get(a))
          return l("The asset did not register " + a + ".");
        const f = li(a);
        return di`<${f} .value=${i} .column=${t} .row=${e}></${f}>`;
      }, h = o.failureFor(s, "column");
      return h ? l(h) : sr(
        o.ensureLoaded(s, void 0, "column").then((f) => f.ok ? d() : l(f.reason)),
        l("Loading renderer contribution…")
      );
    }
    if (s === "progress")
      return this._renderProgressCell(i, t);
    switch (t.type) {
      case "boolean":
        return this._renderBooleanCell(i, t, e);
      case "image":
        return this._renderImageCell(i, t);
      case "date":
        return this._renderDateCell(i, t);
      case "belongs_to":
        return n`${i}`;
      default:
        return this._renderTextCell(i, t);
    }
  }
  _renderProgressCell(e, t) {
    const r = Number(e ?? 0), i = Number.isFinite(r) ? r : 0, s = Number(t.max ?? 100) || 100, o = Math.max(0, Math.min(100, i / s * 100)), a = !!t.showLabel, l = t.thresholds ?? [];
    let d = t.color || "var(--fp-primary-color,#3b82f6)";
    for (const h of l)
      if (i <= Number(h.max)) {
        d = h.color;
        break;
      }
    return n`<span class="progress-cell" data-fp-progress>
            <span class="progress-track">
                <span class="progress-fill" style=${P({ "--fp-progress-width": o + "%", "--fp-progress-color": d })}></span>
            </span>
            ${a ? n`<span class="progress-label">${i}</span>` : m}
        </span>`;
  }
  /** Inline boolean toggle write (D3) — authorized PATCH, same as update. */
  async _toggleBooleanField(e, t) {
    var l;
    const r = t.name, i = e == null ? void 0 : e.id;
    if (i === void 0 || !this.dataUrl)
      return;
    const o = !(e[r] === !0 || e[r] === 1 || e[r] === "1" || e[r] === "true"), a = `${this.dataUrl.replace(/\/$/, "")}/${i}`;
    try {
      const d = ((l = document.querySelector('meta[name="csrf-token"]')) == null ? void 0 : l.getAttribute("content")) ?? "", h = await fetch(a, {
        method: "PATCH",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          ...d ? { "X-CSRF-TOKEN": d } : {}
        },
        body: JSON.stringify({ [r]: o })
      });
      if (!h.ok)
        throw new Error(`Toggle failed: ${h.status}`);
      e[r] = o, this._data = [...this._data], this.requestUpdate();
    } catch (d) {
      console.error("Panelume toggle failed", d);
    }
  }
  _renderBooleanCell(e, t, r) {
    var h;
    const i = e === !0 || e === 1 || e === "1" || e === "true", s = t.trueIcon || "✓", o = t.falseIcon || "✗";
    if (t.switch) {
      const f = ((h = t.colors) == null ? void 0 : h.on) || "var(--fp-primary-color,#3b82f6)";
      return !!t.toggle && (r == null ? void 0 : r.id) !== void 0 ? n`<button
                    type="button"
                    data-fp-toggle
                    aria-pressed=${i ? "true" : "false"}
                    class="cell-switch" ?data-on=${i} style=${P({ "--fp-switch-on-color": f })}
                    @click=${(_) => {
        _.stopPropagation(), this._toggleBooleanField(r, t);
      }}
                >
                    <span class="cell-switch-knob"></span>
                </button>` : n`<span class="cell-switch" ?data-on=${i} style=${P({ "--fp-switch-on-color": f })}>
                <span class="cell-switch-knob"></span>
            </span>`;
    }
    const a = i ? s : o, l = String(e), d = t.colors && (t.colors[l] || t.colors[i ? "1" : "0"]) || "inherit";
    return n`<span class="cell-icon" style=${P({ "--fp-cell-icon-color": d })}>${a}</span>`;
  }
  _renderImageCell(e, t) {
    const r = t.imageWidth ?? 40, i = t.imageHeight ?? 40;
    if (typeof e == "string" && e.startsWith("["))
      try {
        const o = JSON.parse(e);
        if (Array.isArray(o) && o.length > 0)
          return n`<div class="image-stack">
                        ${o.map((a, l) => n`
                            <img src=${a} alt=""
                                class="cell-image" ?data-circular=${t.circular} ?data-stacked=${l > 0 && t.stacked} style=${P({ "--fp-cell-image-width": r + "px", "--fp-cell-image-height": i + "px" })}>
                        `)}
                    </div>`;
      } catch {
      }
    const s = e || t.defaultImageUrl || "";
    return s ? n`<img src=${s} alt=""
            class="cell-image" ?data-circular=${t.circular} ?data-stacked=${t.stacked} style=${P({ "--fp-cell-image-width": r + "px", "--fp-cell-image-height": i + "px" })}>` : n`<span class="image-placeholder">-</span>`;
  }
  _renderDateCell(e, t) {
    const r = t.litMeta;
    return r != null && r.diffForHumans ? n`<span title=${String(e)}>${String(e)}</span>` : n`${String(e)}`;
  }
  _renderTextCell(e, t) {
    const r = String(e ?? "");
    if (!r && t.placeholder != null)
      return n`<span class="cell-placeholder">${t.placeholder}</span>`;
    let i = r;
    return t.limit != null && r.length > t.limit && (i = r.substring(0, t.limit) + "..."), t.badge && (i = n`<span class="cell-badge">${i}</span>`), t.copyable && r ? n`
                <span class="copyable-value">
                    ${i}
                    <span class="copy-button" @click=${() => navigator.clipboard.writeText(r)}

                        title="Copy to clipboard">copy</span>
                </span>
            ` : n`${i}`;
  }
  _renderSubTable(e) {
    if (!e || e.length === 0)
      return n`<div class="related-empty">No related records found.</div>`;
    const r = Object.keys(e[0] || {}).filter((i) => i !== "id" && i !== "created_at" && i !== "updated_at").slice(0, 5);
    return n`
            <table class="expanded-table">
                <thead>
                    <tr>
                        ${r.map((i) => n`
                            <th class="expanded-heading">${i}</th>
                        `)}
                    </tr>
                </thead>
                <tbody>
                    ${e.map((i) => n`
                        <tr>
                            ${r.map((s) => n`
                                <td class="expanded-value">${i[s] ?? ""}</td>
                            `)}
                        </tr>
                    `)}
                </tbody>
            </table>
        `;
  }
  // ---- Modals ----
  _renderCreateModal() {
    var e;
    return this._showCreateModal ? n`
            <fp-modal exportparts="dialog, header:dialog-header, title:dialog-title, body:dialog-body, footer:dialog-actions" .open=${this._showCreateModal} heading="Create ${((e = this.relationConfig) == null ? void 0 : e.label) || this.resourceLabel}"
                @close=${this._closeCreateModal}>
                ${this._renderModalForm()}
                <div slot="actions">
                    <button class="btn-primary" @click=${this._submitCreate} ?disabled=${this._modalSubmitting}>
                        ${this._modalSubmitting ? "Saving..." : "Save"}
                    </button>
                </div>
            </fp-modal>
        ` : m;
  }
  _renderEditModal() {
    var e;
    return this._showEditModal ? n`
            <fp-modal exportparts="dialog, header:dialog-header, title:dialog-title, body:dialog-body, footer:dialog-actions" .open=${this._showEditModal} heading="Edit ${((e = this.relationConfig) == null ? void 0 : e.label) || this.resourceLabel}"
                @close=${this._closeEditModal}>
                ${this._renderModalForm()}
                <div slot="actions">
                    <button class="btn-primary" @click=${this._submitEdit} ?disabled=${this._modalSubmitting}>
                        ${this._modalSubmitting ? "Saving..." : "Update"}
                    </button>
                </div>
            </fp-modal>
        ` : m;
  }
  _renderDeleteConfirm() {
    var i, s, o;
    if (!this._showDeleteConfirm || !this._deletingRecord) return m;
    const e = ((i = this.relationConfig) == null ? void 0 : i.detachable) && !((s = this.relationConfig) != null && s.deletable), t = e ? "detach" : "delete", r = String(this._deletingRecord[((o = this._columns[0]) == null ? void 0 : o.name) || "id"] ?? "");
    return n`
            <fp-modal exportparts="dialog, header:dialog-header, title:dialog-title, body:dialog-body, footer:dialog-actions" .open=${this._showDeleteConfirm} heading="${e ? "Detach" : "Delete"} Record"
                @close=${this._cancelDelete}>
                <p class="dialog-description">
                    Are you sure you want to ${t} <strong>${r}</strong>?
                    ${e ? "" : " This action cannot be undone."}
                </p>
                <div slot="actions">
                    <button class="btn-danger" @click=${this._confirmDeleteAction}>
                        ${e ? "Detach" : "Delete"}
                    </button>
                </div>
            </fp-modal>
        `;
  }
  async _executeAction(e, t) {
    if (t.requiresConfirmation) {
      this._pendingAction = { action: t, rows: [e] }, this._showActionConfirm = !0, this._resetPrepareState(t), this._isTransitionAction(t) ? await this._prepareTransitionAction(e.id, t) : this._prepareReady = !0;
      return;
    }
    await this._performAction(t, [e.id]);
  }
  async _executeBulkAction(e) {
    if (e.requiresConfirmation) {
      this._pendingAction = { action: e, rows: this._data.filter((t) => this._selected.has(t.id)) }, this._showActionConfirm = !0, this._resetPrepareState(e), this._prepareReady = !0;
      return;
    }
    await this._performAction(e, Array.from(this._selected));
  }
  _isTransitionAction(e) {
    return !!e.transition;
  }
  _resetPrepareState(e) {
    this._prepareLoading = !1, this._prepareError = "", this._prepareConfirm = null, this._prepareState = e.transition ? { field: e.transition.field, from: e.transition.from, to: e.transition.to } : null, this._prepareReady = !this._isTransitionAction(e);
  }
  async _prepareTransitionAction(e, t) {
    var r, i;
    this._prepareLoading = !0, this._prepareReady = !1, this._prepareError = "";
    try {
      const s = await this.api.get(`${this._apiBase()}/${e}/actions/${t.name}`);
      if (s.error) {
        if (s.error.code === "FP_OPERATION_FORBIDDEN" && this._handleAccessError(s.error)) {
          this._cancelAction();
          return;
        }
        this._prepareError = "Unable to prepare this action. Cancel and try again.", this._prepareReady = !1;
        return;
      }
      if (s.data && s.data.visible === !1) {
        this._cancelAction();
        return;
      }
      this._prepareConfirm = typeof ((r = s.data) == null ? void 0 : r.confirm) == "string" ? s.data.confirm : null, this._prepareState = ((i = s.data) == null ? void 0 : i.state) ?? null, this._prepareReady = !0;
    } catch {
      this._prepareError = "Unable to prepare this action. Cancel and try again.", this._prepareReady = !1;
    } finally {
      this._prepareLoading = !1;
    }
  }
  async _performAction(e, t) {
    var r, i, s;
    this._actionLoading = !0, this._inFlightActionId = t.length === 1 ? `${e.name}:${t[0]}` : null, this._actionConflict = null, this._beginAccessControlledOperation(), this._operationTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : void 0;
    try {
      const o = e.softDeleteEndpoint ?? (e.name === "restore" ? "restore" : e.name === "force_delete" ? "force-delete" : null);
      let a;
      o ? a = t.length === 1 ? `${this._apiBase()}/${t[0]}/${o}` : `${this._apiBase()}/bulk-${o}` : a = t.length === 1 ? `${this._apiBase()}/${t[0]}/actions/${e.name}` : `${this._apiBase()}/bulk-actions/${e.name}`;
      const l = await this.api.post(a, o && t.length > 1 ? { ids: t } : {});
      if (l.error && l.error.code === "FP_STATE_CONFLICT")
        this._actionConflict = {
          action: e.name,
          ids: t,
          current: l.error.current
        }, this.dispatchEvent(new CustomEvent("fp-action-conflict", {
          detail: {
            action: e.name,
            ids: t,
            code: "FP_STATE_CONFLICT",
            ...l.error.current === void 0 ? {} : { current: l.error.current }
          },
          bubbles: !0,
          composed: !0
        })), this.load();
      else if (l.error && this._handleAccessError(l.error))
        this.dispatchEvent(new CustomEvent("fp-action-error", {
          detail: { action: e.name, ids: t, code: l.error.code },
          bubbles: !0,
          composed: !0
        }));
      else if ((r = l.data) != null && r.success)
        this.dispatchEvent(new CustomEvent("fp-action-success", {
          detail: { action: e.name, ids: t, result: l.data },
          bubbles: !0,
          composed: !0
        })), this._selected = /* @__PURE__ */ new Set(), this.load();
      else
        throw new Error(((i = l.error) == null ? void 0 : i.message) || ((s = l.data) == null ? void 0 : s.message) || "Action failed");
    } catch (o) {
      this.dispatchEvent(new CustomEvent("fp-action-error", {
        detail: { action: e.name, ids: t, error: o.message },
        bubbles: !0,
        composed: !0
      }));
    } finally {
      this._actionLoading = !1, this._inFlightActionId = null, this._showActionConfirm = !1, this._pendingAction = null;
    }
  }
  _isFullPageAccessProblem(e) {
    return (e == null ? void 0 : e.code) === "FP_AUTHENTICATION_REQUIRED" || (e == null ? void 0 : e.code) === "FP_PANEL_ACCESS_DENIED";
  }
  _beginAccessControlledOperation() {
    this._operationError = null, this._operationTrigger = void 0;
  }
  _handleAccessError(e) {
    return this._isFullPageAccessProblem(e) ? (this.retry.reset(), this._operationError = null, this._error = e, this._state = "error", this._publishFullPageAccessProblem(e), !0) : e.code === "FP_OPERATION_FORBIDDEN" ? (this.retry.reset(), this._operationError = e, this._operationTrigger = document.activeElement instanceof HTMLElement ? document.activeElement : void 0, !0) : !1;
  }
  _publishFullPageAccessProblem(e) {
    if (!this._isFullPageAccessProblem(e)) return;
    const t = `${e.code}:${e.request_id ?? ""}`;
    this._lastTerminalAccessKey !== t && (this._lastTerminalAccessKey = t, this.dispatchEvent(new CustomEvent("fp-access-problem", {
      detail: { error: e },
      bubbles: !0,
      composed: !0
    })));
  }
  _cancelAction() {
    this._showActionConfirm = !1, this._pendingAction = null;
  }
  async _confirmAction() {
    if (this._pendingAction) {
      if (this._pendingAction.callback) {
        this._actionLoading = !0;
        try {
          await this._pendingAction.callback();
        } finally {
          this._actionLoading = !1, this._showActionConfirm = !1, this._pendingAction = null;
        }
        return;
      }
      await this._performAction(this._pendingAction.action, this._pendingAction.rows.map((e) => e.id));
    }
  }
  _renderActionConfirm() {
    if (!this._pendingAction || !this._showActionConfirm) return m;
    const { action: e, rows: t } = this._pendingAction, r = this._prepareConfirm || e.confirm || `Are you sure you want to ${e.label.toLowerCase()} ${t.length === 1 ? "this record" : `${t.length} records`}?`, i = this._prepareState ? `Status will change from ${this._prepareState.from} to ${this._prepareState.to}.` : "", s = this._prepareLoading ? "Loading…" : this._actionLoading ? "Processing…" : e.label, o = this._actionLoading || this._prepareLoading || !this._prepareReady || !!this._prepareError;
    return n`
            <div class="modal-overlay action-overlay" @click=${this._cancelAction}
                @keydown=${(a) => {
      a.key === "Escape" && (a.preventDefault(), this._cancelAction());
    }}>
                <div part="dialog" class="modal-content confirmation-panel" @click=${(a) => a.stopPropagation()} role="dialog" aria-modal="true" aria-label=${e.label}>
                    <div part="dialog-header" class="modal-header">
                        <h3 class="confirmation-title">${e.label}</h3>
                    </div>
                    <div part="dialog-body" class="modal-body confirmation-body">
                        <p class="confirmation-message">${r}</p>
                        ${i ? n`<p class="confirmation-state">${i}</p>` : ""}
                        ${e.hostOwned || e.authorization === "handler-owned" ? n`
                            <p class="confirmation-note">
                                This action is owned by the panel host and handles its own checks.
                            </p>
                        ` : ""}
                        ${this._prepareError ? n`
                            <p class="confirmation-error" role="alert">
                                ${this._prepareError}
                            </p>
                        ` : ""}
                        ${e.danger ? n`
                            <p class="confirmation-conflict">
                                This action cannot be undone.
                            </p>
                        ` : ""}
                    </div>
                    <div part="dialog-actions" class="modal-actions confirmation-actions">
                        <button class="btn-cancel" @click=${this._cancelAction} ?disabled=${this._actionLoading}>Cancel</button>
                        <button class="btn-confirm ${e.danger ? "danger" : ""}"
                            @click=${this._confirmAction} ?disabled=${o}>
                            ${s}
                        </button>
                    </div>
                </div>
            </div>
        `;
  }
  _renderActionConflict() {
    return this._actionConflict ? n`
            <div class="partial-failure" role="alert" data-testid="fp-action-conflict">
                <strong>Action not applied.</strong>
                This record's status changed before the action was applied. The list now shows the current status.
            </div>
        ` : m;
  }
  async _export(e) {
    var r, i;
    const t = new URLSearchParams();
    this._searchQuery && t.set("search", this._searchQuery), this._sortField && t.set("sort", this._sortDir === "desc" ? `-${this._sortField}` : this._sortField);
    for (const [s, o] of Object.entries(this._columnFilters))
      o && t.set(`filter[${s}]`, o);
    if (e === "csv" || e === "xlsx" || e === "pdf") {
      try {
        const s = t.toString(), o = `/api/${this._getResourceSlug()}/export/${e}/queue${s ? `?${s}` : ""}`, a = await this.api.post(o, {});
        if (a.error) {
          if (a.error.status === 501 || a.error.status === 422) {
            this._syncDownload(e, t);
            return;
          }
          O.error(a.error.message || "Export failed to start.");
          return;
        }
        const l = (r = a.data) == null ? void 0 : r.jobId;
        l && (O.success(((i = a.data) == null ? void 0 : i.message) || `Export queued (${l.slice(0, 8)}…). Download when complete.`), this._watchExportJob(l, e));
      } catch {
        O.error("Export failed to start.");
      }
      return;
    }
    this._syncDownload(e, t);
  }
  _syncDownload(e, t) {
    const r = t.toString(), i = `/admin${this.dataUrl}/export/${e}${r ? `?${r}` : ""}`, s = document.createElement("a");
    s.href = i, s.download = `export.${e}`, document.body.appendChild(s), s.click(), s.remove();
  }
  /** Poll job status until complete, then trigger download. */
  async _watchExportJob(e, t = "csv") {
    var i, s;
    const r = Date.now() + 12e4;
    for (; Date.now() < r; ) {
      await new Promise((l) => setTimeout(l, 800));
      const o = await this.api.get(`/api/jobs/${e}`);
      if (o.error) return;
      const a = (i = o.data) == null ? void 0 : i.status;
      if (a === "completed") {
        const l = ((s = o.data) == null ? void 0 : s.output_url) || `/api/${this._getResourceSlug()}/export/${e}/download`, d = document.createElement("a");
        d.href = l, d.download = `export.${t}`, document.body.appendChild(d), d.click(), d.remove(), O.success("Export ready — download started.");
        return;
      }
      if (a === "failed") {
        O.error("Export failed.");
        return;
      }
    }
  }
};
g.styles = [w`
        :host { display: block; font-family: var(--fp-font-family, system-ui, sans-serif); color: var(--fp-text-color, #1e293b); }
        .table-scroll-container { max-height: calc(100vh - 200px); overflow-y: auto; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 12px; text-align: left; border-bottom: 1px solid var(--fp-border-color, #e2e8f0); color: var(--fp-text-color, #1e293b); }
        thead { position: sticky; top: 0; z-index: 2; }
        .table-scroll-container:not(.sticky-header) thead { position: static; }
        th { font-weight: 600; background: var(--fp-header-bg, #f8fafc); position: relative; user-select: none; white-space: nowrap; }
        th .sort-button { display: inline-flex; align-items: center; border: 0; padding: 0; background: none; color: inherit; font: inherit; cursor: pointer; }
        th .sort-button:focus-visible, .editable-cell:focus-visible { outline: 2px solid var(--fp-primary-color, #3b82f6); outline-offset: 2px; }
        th .sort-indicator { margin-inline-start: 4px; font-size: 0.7rem; color: var(--fp-muted-color, #94a3b8); }
        .state-container { padding: 40px; text-align: center; }
        .loading-skeleton { padding: 20px; }
        .skeleton-row { height: 20px; margin-bottom: 12px; background: linear-gradient(90deg, var(--fp-skeleton-from, #e2e8f0) 25%, var(--fp-skeleton-to, #f1f5f9) 50%, var(--fp-skeleton-from, #e2e8f0) 75%); background-size: 200% 100%; animation: shimmer 1.5s infinite; border-radius: 4px; }
        @keyframes shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
        .error-icon { font-size: 2rem; margin-bottom: 8px; color: var(--fp-error-color, #ef4444); }
        .empty-icon { font-size: 2rem; margin-bottom: 8px; color: var(--fp-muted-color, #94a3b8); }
        .error-title { font-weight: 600; margin-bottom: 4px; color: var(--fp-text-color, #1e293b); }
        .error-detail { font-size: 0.85rem; color: var(--fp-muted-color, #94a3b8); margin-bottom: 12px; }
        .btn-retry { padding: 6px 16px; background: var(--fp-primary-color, #3b82f6); color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 0.85rem; }
        .btn-retry:hover { background: var(--fp-primary-hover, #2563eb); }
        .schema-error-card { max-width: 480px; margin: 60px auto; padding: 32px; background: var(--fp-card-bg, #fff); border-radius: 8px; box-shadow: var(--fp-shadow-md, 0 4px 6px rgba(0,0,0,0.07)); text-align: center; color: var(--fp-text-color, #1e293b); }

        /* CRUD buttons */
        .btn-create { padding: 6px 14px; background: var(--fp-action-bg, #1d4ed8); color: var(--fp-action-text, #fff); border: none; border-radius: 6px; cursor: pointer; font-size: 0.8rem; font-weight: 500; }
        .btn-create:hover { background: var(--fp-action-hover, #1e40af); }
        .action-btn { padding: 4px 10px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; cursor: pointer; font-size: 0.78rem; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); margin-inline-end: 4px; transition: background 0.1s; }
        .action-btn:hover { background: var(--fp-header-bg, #f8fafc); }
        .action-btn.danger { color: var(--fp-error-text, #991b1b); border-color: var(--fp-error-color, #ef4444); }
        .action-btn.danger:hover { background: #fef2f2; }

        /* Column resize handle */
        th .resize-handle { position: absolute; inset-inline-end: 0; top: 0; bottom: 0; width: 4px; cursor: col-resize; user-select: none; z-index: 1; }
        th .resize-handle:hover, th .resize-handle.active { background: var(--fp-primary-color, #3b82f6); }

        /* Column reorder drag handle */
        .drag-handle { cursor: grab; opacity: 0.4; margin-inline-end: 4px; user-select: none; }
        .drag-handle:hover { opacity: 0.8; }
        .drag-handle:active { cursor: grabbing; }
        .sortable-drag { opacity: 0.5; }
        .sortable-ghost { background: var(--fp-primary-alpha, rgba(59, 130, 246, 0.1)); }

        /* Column toggle dropdown */
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; gap: 8px; flex-wrap: wrap; }
        .toolbar-left { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .toolbar-right { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .columns-dropdown { position: relative; display: inline-block; }
        .columns-dropdown-btn { padding: 4px 10px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; cursor: pointer; font-size: 0.8rem; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); }
        .columns-dropdown-btn:hover { background: var(--fp-header-bg, #f8fafc); }
        .columns-menu { position: absolute; inset-inline-end: 0; top: 100%; margin-top: 4px; background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 6px; box-shadow: var(--fp-shadow-md, 0 4px 12px rgba(0,0,0,0.1)); min-width: 180px; z-index: 10; padding: 6px 0; }
        .columns-menu-item { display: flex; align-items: center; gap: 8px; padding: 6px 12px; cursor: pointer; font-size: 0.82rem; color: var(--fp-text-color, #1e293b); transition: background 0.1s; }
        .columns-menu-item:hover { background: var(--fp-header-bg, #f8fafc); }
        .columns-menu-item input[type="checkbox"] { cursor: pointer; }

        /* Filter row */
        .filter-row { background: var(--fp-header-bg, #f8fafc); }
        .filter-row td { padding: 4px 12px; }
        .filter-input { width: 100%; padding: 4px 8px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; font-size: 0.78rem; font-family: inherit; box-sizing: border-box; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); }
        .filter-input:focus { outline: none; border-color: var(--fp-primary-color, #3b82f6); }
        .filter-select { width: 100%; padding: 4px 8px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; font-size: 0.78rem; font-family: inherit; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); }
        .filter-icon-btn { cursor: pointer; margin-inline-start: 2px; font-size: 0.7rem; color: var(--fp-muted-color, #94a3b8); border: none; background: none; padding: 2px; }
        .filter-icon-btn:hover { color: var(--fp-primary-color, #3b82f6); }
        .filter-icon-btn.active { color: var(--fp-primary-color, #3b82f6); }

        /* Inline editing */
        .inline-input { width: 100%; padding: 2px 6px; border: 1px solid var(--fp-primary-color, #3b82f6); border-radius: 4px; font-size: 0.875rem; font-family: inherit; box-sizing: border-box; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); outline: none; }
        .inline-input.error { border-color: var(--fp-error-color, #ef4444); }
        .inline-select { width: 100%; padding: 2px 6px; border: 1px solid var(--fp-primary-color, #3b82f6); border-radius: 4px; font-size: 0.875rem; font-family: inherit; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); outline: none; }
        .inline-error { color: var(--fp-error-color, #ef4444); font-size: 0.72rem; margin-top: 2px; }
        .inline-success-flash { animation: flashSuccess 0.6s ease; }
        @keyframes flashSuccess { 0% { background-color: rgba(34, 197, 94, 0.3); } 100% { background-color: transparent; } }
        .editable-cell { cursor: pointer; }
        .editable-cell:hover { outline: 1px solid var(--fp-primary-color, #3b82f6); outline-offset: -1px; border-radius: 2px; }

        /* Expandable rows */
        .expand-toggle { cursor: pointer; padding: 4px; border: none; background: none; font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); transition: transform 0.2s; }
        .expand-toggle:hover { color: var(--fp-text-color, #1e293b); }
        .expand-toggle.open { transform: rotate(90deg); }
        .expandable-content { display: grid; grid-template-rows: 0fr; transition: grid-template-rows 0.3s ease; }
        .expandable-content.open { grid-template-rows: 1fr; }
        .expandable-content > div { overflow: hidden; }
        .expandable-inner { padding: 12px 12px 12px 40px; background: var(--fp-header-bg, #f8fafc); }

        /* Group headers */
        .group-header { background: var(--fp-header-bg, #f8fafc); font-weight: 600; cursor: pointer; }
        .group-header td { padding: 6px 12px; border-bottom: 2px solid var(--fp-border-color, #e2e8f0); }
        .group-header:hover { background: #f1f5f9; }
        .group-badge { display: inline-block; background: var(--fp-primary-color, #3b82f6); color: #fff; border-radius: 999px; padding: 1px 8px; font-size: 0.72rem; margin-inline-start: 8px; }
        .group-summary-chip { display: inline-block; margin-inline-start: 8px; padding: 1px 8px; border-radius: 999px; background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); color: var(--fp-text-color, #1e293b); font-size: 0.72rem; font-weight: 500; }

        /* Summary footer (Phase 10) */
        tfoot td { padding: var(--fp-density-pad-y, 6px) var(--fp-density-pad-x, 12px); border-top: 2px solid var(--fp-border-color, #e2e8f0); border-bottom: none; font-weight: 600; background: var(--fp-header-bg, #f8fafc); font-size: 0.82rem; white-space: nowrap; }
        .summary-entry { margin-inline-end: 10px; }
        .summary-entry:last-child { margin-inline-end: 0; }
        .summary-entry-label { color: var(--fp-muted-color, #94a3b8); font-weight: 500; margin-inline-end: 4px; }

        /* Column groups (Phase 10) */
        th.column-group-header { text-align: center; border-bottom: none; background: var(--fp-header-bg, #f8fafc); }

        /* Pagination */
        .pagination { display: flex; justify-content: space-between; align-items: center; margin-top: 12px; gap: 8px; flex-wrap: wrap; }
        .pagination-left { display: flex; align-items: center; gap: 4px; }
        .pagination-right { display: flex; align-items: center; gap: 4px; }
        .page-btn { padding: 4px 8px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; cursor: pointer; font-size: 0.8rem; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); }
        .page-btn:disabled { opacity: 0.4; cursor: default; }
        .page-btn:hover:not(:disabled) { background: var(--fp-header-bg, #f8fafc); }
        .page-info { font-size: 0.8rem; color: var(--fp-text-color, #1e293b); padding: 0 8px; }
        .per-page-select { padding: 2px 4px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; font-size: 0.8rem; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); }

        /* Modal overrides */
        .modal-form { margin-bottom: 16px; }
        .modal-form .field { margin-bottom: 14px; }
        .modal-form .field label, .field-label { display: block; font-weight: 500; margin-bottom: 4px; font-size: 0.85rem; }
        .modal-form .field .required::after { content: ' *'; color: var(--fp-error-color, #ef4444); }
        .modal-form .field input, .modal-form .field select, .modal-form .field textarea {
            width: 100%; padding: 8px 12px; border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px); font-size: 0.85rem; font-family: inherit;
            box-sizing: border-box; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b);
        }
        .modal-form .field input.error, .modal-form .field select.error, .modal-form .field textarea.error { border-color: var(--fp-error-color, #ef4444); }
        .modal-form .field .error-text { color: var(--fp-error-text, #991b1b); font-size: 0.78rem; margin-top: 4px; }
        .modal-actions { display: flex; gap: 8px; justify-content: flex-end; }
        .btn-primary { padding: 8px 18px; background: var(--fp-action-bg, #1d4ed8); color: var(--fp-action-text, #fff); border: none; border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 500; }
        .btn-primary:hover { background: var(--fp-action-hover, #1e40af); }
        .btn-secondary { padding: 8px 18px; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 6px; cursor: pointer; font-size: 0.85rem; }
        .btn-secondary:hover { background: var(--fp-header-bg, #f8fafc); }
        .btn-danger { padding: 8px 18px; background: var(--fp-error-color, #ef4444); color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 500; }
        .btn-danger:hover { background: #dc2626; }
        .general-error { padding: 10px 14px; margin-bottom: 14px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; color: #991b1b; font-size: 0.82rem; }
        .bulk-menu.open { display: block !important; }
        .modal-overlay { position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.3);z-index:1000;display:flex;align-items:center;justify-content:center; }
        .modal-content { background:var(--fp-card-bg,#fff);border-radius:8px;padding:24px;max-width:400px;width:90%;box-shadow:0 4px 24px rgba(0,0,0,0.15); }
        .modal-content h3 { margin:0 0 12px 0;font-size:1.1rem; }
        .modal-content p { color:var(--fp-muted-color,#64748b);font-size:0.9rem;margin:0 0 20px 0; }
        .btn-cancel { padding:8px 16px;border:1px solid var(--fp-border-color,#e2e8f0);border-radius:4px;cursor:pointer;background:var(--fp-card-bg,#fff);font-size:0.85rem; }
        .btn-confirm { padding:8px 16px;border:none;border-radius:4px;cursor:pointer;background:var(--fp-primary-color,#3b82f6);color:#fff;font-size:0.85rem; }
        .btn-confirm.danger { background:var(--fp-error-color,#ef4444); }
        .btn-confirm:disabled { opacity:0.5;cursor:not-allowed; }

        .missing-form {
            color: var(--fp-muted-color,#94a3b8);
            font-size: 0.85rem;
        }

        .locked-field-label {
            display: block;
            margin-bottom: 4px;
            color: var(--fp-muted-color,#64748b);
            font-size: 0.8rem;
        }

        .locked-input {
            opacity: 0.5;
        }

        .search-controls {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .table-search {
            padding: 4px 8px;
            border: 1px solid var(--fp-border-color,#e2e8f0);
            border-radius: 4px;
            font-size: 0.8rem;
            width: 180px;
        }

        .toolbar-note {
            font-size: 0.8rem;
            color: var(--fp-text-color, #1e293b);
        }

        .bulk-menu-anchor {
            position: relative;
            display: inline-block;
        }

        .bulk-actions-toggle {
            padding: 4px 10px;
            border: 1px solid var(--fp-error-color,#ef4444);
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8rem;
            background: var(--fp-error-color,#ef4444);
            color: var(--fp-text-inverse,#fff);
        }

        .bulk-actions-menu {
            display: none;
            position: absolute;
            top: 100%;
            inset-inline-end: 0;
            background: var(--fp-card-bg,#fff);
            border: 1px solid var(--fp-border-color,#e2e8f0);
            border-radius: 4px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            z-index: 10;
            min-width: 160px;
        }

        .bulk-action-icon {
            margin-inline-end: 6px;
        }

        .bulk-delete-button {
            display: block;
            width: 100%;
            padding: 8px 12px;
            border: none;
            background: none;
            cursor: pointer;
            font-size: 0.8rem;
            text-align: start;
            color: var(--fp-error-color,#ef4444);
            border-top: 1px solid var(--fp-border-color,#e2e8f0);
        }

        .columns-toggle {
            padding: 4px 10px;
            border: 1px solid var(--fp-border-color,#e2e8f0);
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8rem;
            background: var(--fp-card-bg,#fff);
            color: var(--fp-text-color,#1e293b);
        }

        .summary-toggle {
            display: inline-flex;
        }

        .cell-placeholder {
            color: var(--fp-muted-color,#94a3b8);
            font-style: italic;
        }

        .remove-filter {
            border: none;
            background: none;
            cursor: pointer;
            font-size: 0.7rem;
            color: var(--fp-error-color,#ef4444);
        }

        .selection-control {
            cursor: pointer;
        }

        .expand-heading {
            width: 36px;
            padding: 8px 4px;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
            background: var(--fp-header-bg,#f8fafc);
        }

        .selection-heading {
            padding: 8px 6px;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
            width: 32px;
            background: var(--fp-header-bg,#f8fafc);
        }

        .actions-heading {
            padding: 8px 12px;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
            font-weight: 600;
            background: var(--fp-header-bg,#f8fafc);
            width: 120px;
            white-space: nowrap;
        }

        .column-group-heading {
            padding: 6px 12px;
            font-weight: 600;
            background: var(--fp-header-bg,#f8fafc);
        }

        .data-row {
            transition: background 0.1s;
        }

        .expand-cell {
            padding: 8px 4px;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
            text-align: center;
        }

        .selection-cell {
            padding: 8px 6px;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
        }

        .actions-cell {
            padding: 8px 12px;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
            white-space: nowrap;
        }

        .row-action-icon {
            margin-inline-end: 2px;
        }

        .expanded-cell {
            padding: 0;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
        }

        .inline-cell {
            padding: 8px 12px;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
        }

        .progress-cell {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-width: 120px;
        }

        .progress-track {
            flex: 1;
            height: 8px;
            border-radius: 4px;
            background: var(--fp-border-color,#e2e8f0);
            overflow: hidden;
        }

        .progress-label {
            font-size: 0.75rem;
            color: var(--fp-muted-color,#64748b);
        }

        .image-stack {
            display: flex;
        }

        .image-placeholder {
            color: var(--fp-muted-color,#94a3b8);
            font-size: 0.78rem;
        }

        .cell-badge {
            display: inline-block;
            background: var(--fp-primary-color,#3b82f6);
            color: var(--fp-text-inverse,#fff);
            border-radius: 999px;
            padding: 1px 8px;
            font-size: 0.78rem;
        }

        .copyable-value {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        .copy-button {
            cursor: pointer;
            font-size: 0.65rem;
            color: var(--fp-muted-color,#94a3b8);
            text-decoration: underline;
        }

        .related-empty {
            color: var(--fp-muted-color,#94a3b8);
            font-size: 0.85rem;
            padding: 12px;
        }

        .expanded-table {
            font-size: 0.82rem;
        }

        .expanded-heading {
            padding: 4px 8px;
            font-size: 0.78rem;
            background: transparent;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
        }

        .expanded-value {
            padding: 4px 8px;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
        }

        .dialog-description {
            font-size: 0.9rem;
            color: var(--fp-text-color,#1e293b);
        }

        .action-overlay {
            display: flex;
        }

        .confirmation-panel {
            max-width: 420px;
        }

        .confirmation-title {
            margin: 0;
            font-size: 1.05rem;
        }

        .confirmation-body {
            padding: 20px;
        }

        .confirmation-message {
            margin: 0;
            color: var(--fp-text-color,#1e293b);
        }

        .confirmation-state {
            margin: 8px 0 0;
            color: var(--fp-muted-color,#64748b);
            font-size: 0.85rem;
        }

        .confirmation-note {
            margin: 12px 0 0;
            color: var(--fp-muted-color,#64748b);
            font-size: 0.8rem;
        }

        .confirmation-error {
            margin: 12px 0 0;
            color: var(--fp-error-color,#ef4444);
            font-size: 0.85rem;
        }

        .confirmation-conflict {
            color: var(--fp-error-color,#ef4444);
            font-size: 0.85rem;
            margin-top: 12px;
        }

        .confirmation-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            padding: 16px 20px;
            border-top: 1px solid var(--fp-border-color,#e2e8f0);
        }

        .partial-failure {
            margin: 8px 0;
            padding: 10px 12px;
            border: 1px solid var(--fp-warning-color,#f59e0b);
            border-radius: 6px;
            background: var(--fp-warning-bg,#fffbeb);
            color: var(--fp-text-color,#1e293b);
            font-size: 0.85rem;
        }
        .summary-cell[data-sticky], .data-cell[data-sticky], .column-heading[data-sticky] { position: sticky; inset-inline-start: 0; z-index: 1; }
        .data-cell[data-sticky] { background: var(--fp-card-bg, #fff); }
        .column-heading[data-sticky] { z-index: 2; }
        .column-heading { padding: 8px 12px; text-align: start; border-bottom: 1px solid var(--fp-border-color, #e2e8f0); font-weight: 600; background: var(--fp-header-bg, #f8fafc); }
        .column-heading, .data-cell, .filter-cell { width: var(--fp-column-width, auto); }
        .data-cell { padding: 8px 12px; border-bottom: 1px solid var(--fp-border-color, #e2e8f0); color: var(--fp-text-color, #1e293b); font-size: var(--fp-font-size-base, 0.875rem); text-align: var(--fp-cell-alignment, start); min-width: var(--fp-column-min-width, auto); }
        .data-cell.editable-cell { cursor: pointer; }
        .bulk-option { display: block; width: 100%; padding: 8px 12px; border: none; background: none; cursor: pointer; font-size: 0.8rem; text-align: start; color: var(--fp-text-color, #1e293b); }
        .bulk-option[data-danger] { color: var(--fp-error-color, #ef4444); }
        .summary-toggle button:first-child { border-start-end-radius: 0; border-end-end-radius: 0; }
        .summary-toggle button:last-child { border-start-start-radius: 0; border-end-start-radius: 0; }
        .columns-dropdown-btn[aria-pressed="true"] { background: var(--fp-primary-color, #3b82f6); color: var(--fp-text-inverse, #fff); }
        .summary-toggle button[aria-pressed="true"] { border-color: var(--fp-primary-color, #3b82f6); }
        .progress-fill { display: block; height: 100%; width: var(--fp-progress-width); background: var(--fp-progress-color); border-radius: 4px; }
        .cell-switch { display: inline-block; width: 36px; height: 20px; border-radius: 10px; background: var(--fp-border-color, #e2e8f0); position: relative; cursor: default; transition: background 0.2s; }
        button.cell-switch { border: none; padding: 0; cursor: pointer; }
        .cell-switch[data-on] { background: var(--fp-switch-on-color, var(--fp-primary-color, #3b82f6)); }
        .cell-switch-knob { display: block; width: 16px; height: 16px; border-radius: 50%; background: var(--fp-text-inverse, #fff); position: absolute; top: 2px; inset-inline-start: 2px; transition: inset-inline-start 0.2s, inset-inline-end 0.2s; }
        .cell-switch[data-on] .cell-switch-knob { inset-inline-start: auto; inset-inline-end: 2px; }
        .cell-icon { color: var(--fp-cell-icon-color, inherit); }
        .cell-image { width: var(--fp-cell-image-width); height: var(--fp-cell-image-height); object-fit: cover; border: 2px solid var(--fp-card-bg, #fff); vertical-align: middle; }
        .cell-image[data-circular] { border-radius: 50%; }
        .cell-image[data-stacked] { margin-inline-start: -8px; }
    `, ci];
b([
  p({ type: String, attribute: "schema-url" })
], g.prototype, "schemaUrl", 2);
b([
  p({ type: String, attribute: "data-url" })
], g.prototype, "dataUrl", 2);
b([
  p({ type: Object })
], g.prototype, "initialData", 2);
b([
  p({ type: Object, attribute: "relation-config" })
], g.prototype, "relationConfig", 2);
b([
  p({ attribute: !1 })
], g.prototype, "rendererPlugins", 2);
b([
  p({ type: Number, attribute: "parent-id" })
], g.prototype, "parentId", 2);
b([
  p({ type: String, attribute: "parent-resource" })
], g.prototype, "parentResource", 2);
b([
  p({ type: String, attribute: "form-url" })
], g.prototype, "formUrl", 2);
b([
  p({ type: String, attribute: "resource-label" })
], g.prototype, "resourceLabel", 2);
b([
  p({ type: String, attribute: "resource-slug" })
], g.prototype, "resourceSlug", 2);
b([
  p({ type: Boolean, attribute: "can-edit" })
], g.prototype, "canEdit", 2);
b([
  p({ type: Boolean, attribute: "can-delete" })
], g.prototype, "canDelete", 2);
b([
  c()
], g.prototype, "_state", 2);
b([
  c()
], g.prototype, "_error", 2);
b([
  c()
], g.prototype, "_operationError", 2);
b([
  c()
], g.prototype, "_columns", 2);
b([
  c()
], g.prototype, "_data", 2);
b([
  c()
], g.prototype, "_total", 2);
b([
  c()
], g.prototype, "_page", 2);
b([
  c()
], g.prototype, "_perPage", 2);
b([
  c()
], g.prototype, "_sortField", 2);
b([
  c()
], g.prototype, "_sortDir", 2);
b([
  c()
], g.prototype, "_selected", 2);
b([
  c()
], g.prototype, "_searchQuery", 2);
b([
  c()
], g.prototype, "_cursorMode", 2);
b([
  c()
], g.prototype, "_nextCursor", 2);
b([
  c()
], g.prototype, "_prevCursor", 2);
b([
  c()
], g.prototype, "_currentCursor", 2);
b([
  c()
], g.prototype, "_cursorDirection", 2);
b([
  c()
], g.prototype, "_columnVisibility", 2);
b([
  c()
], g.prototype, "_columnOrder", 2);
b([
  c()
], g.prototype, "_columnWidths", 2);
b([
  c()
], g.prototype, "_showColumnsMenu", 2);
b([
  c()
], g.prototype, "_resizing", 2);
b([
  c()
], g.prototype, "_showFilters", 2);
b([
  c()
], g.prototype, "_columnFilters", 2);
b([
  c()
], g.prototype, "_inlineEditing", 2);
b([
  c()
], g.prototype, "_inlineValue", 2);
b([
  c()
], g.prototype, "_inlineError", 2);
b([
  c()
], g.prototype, "_inlineSaving", 2);
b([
  c()
], g.prototype, "_expandedRows", 2);
b([
  c()
], g.prototype, "_expandedData", 2);
b([
  c()
], g.prototype, "_groupBy", 2);
b([
  c()
], g.prototype, "_collapsedGroups", 2);
b([
  c()
], g.prototype, "_groupsOnly", 2);
b([
  c()
], g.prototype, "_summaries", 2);
b([
  c()
], g.prototype, "_summaryScope", 2);
b([
  p({ type: Boolean, attribute: "can-import" })
], g.prototype, "canImport", 2);
b([
  c()
], g.prototype, "_importEnabled", 2);
b([
  c()
], g.prototype, "_importModes", 2);
b([
  c()
], g.prototype, "_showImportModal", 2);
b([
  c()
], g.prototype, "_importDirty", 2);
b([
  c()
], g.prototype, "_showCreateModal", 2);
b([
  c()
], g.prototype, "_showEditModal", 2);
b([
  c()
], g.prototype, "_showDeleteConfirm", 2);
b([
  c()
], g.prototype, "_editingRecord", 2);
b([
  c()
], g.prototype, "_deletingRecord", 2);
b([
  c()
], g.prototype, "_modalFormData", 2);
b([
  c()
], g.prototype, "_modalErrors", 2);
b([
  c()
], g.prototype, "_modalGeneralError", 2);
b([
  c()
], g.prototype, "_modalSubmitting", 2);
b([
  c()
], g.prototype, "_stickyHeader", 2);
b([
  c()
], g.prototype, "_actions", 2);
b([
  c()
], g.prototype, "_bulkActionSchemas", 2);
b([
  c()
], g.prototype, "_showActionConfirm", 2);
b([
  c()
], g.prototype, "_pendingAction", 2);
b([
  c()
], g.prototype, "_actionLoading", 2);
b([
  c()
], g.prototype, "_prepareLoading", 2);
b([
  c()
], g.prototype, "_prepareError", 2);
b([
  c()
], g.prototype, "_prepareConfirm", 2);
b([
  c()
], g.prototype, "_prepareState", 2);
b([
  c()
], g.prototype, "_prepareReady", 2);
b([
  c()
], g.prototype, "_actionConflict", 2);
b([
  c()
], g.prototype, "_inFlightActionId", 2);
g = b([
  k("fp-data-table")
], g);
/**
 * @license
 * Copyright 2017 Google LLC
 * SPDX-License-Identifier: BSD-3-Clause
 */
const Ir = (e, t, r) => {
  const i = /* @__PURE__ */ new Map();
  for (let s = t; s <= r; s++) i.set(e[s], s);
  return i;
}, nt = Xe(class extends mt {
  constructor(e) {
    if (super(e), e.type !== de.CHILD) throw Error("repeat() can only be used in text expressions");
  }
  dt(e, t, r) {
    let i;
    r === void 0 ? r = t : t !== void 0 && (i = t);
    const s = [], o = [];
    let a = 0;
    for (const l of e) s[a] = i ? i(l, a) : a, o[a] = r(l, a), a++;
    return { values: o, keys: s };
  }
  render(e, t, r) {
    return this.dt(e, t, r).values;
  }
  update(e, [t, r, i]) {
    const s = ms(e), { values: o, keys: a } = this.dt(t, r, i);
    if (!Array.isArray(s)) return this.ut = a, o;
    const l = this.ut ?? (this.ut = []), d = [];
    let h, f, u = 0, _ = s.length - 1, y = 0, S = o.length - 1;
    for (; u <= _ && y <= S; ) if (s[u] === null) u++;
    else if (s[_] === null) _--;
    else if (l[u] === a[y]) d[y] = Ke(s[u], o[y]), u++, y++;
    else if (l[_] === a[S]) d[S] = Ke(s[_], o[S]), _--, S--;
    else if (l[u] === a[S]) d[S] = Ke(s[u], o[S]), _t(e, d[S + 1], s[u]), u++, S--;
    else if (l[_] === a[y]) d[y] = Ke(s[_], o[y]), _t(e, s[u], s[_]), _--, y++;
    else if (h === void 0 && (h = Ir(a, y, S), f = Ir(l, u, _)), h.has(l[u])) if (h.has(l[_])) {
      const v = f.get(a[y]), I = v !== void 0 ? s[v] : null;
      if (I === null) {
        const R = _t(e, s[u]);
        Ke(R, o[y]), d[y] = R;
      } else d[y] = Ke(I, o[y]), _t(e, s[u], I), s[v] = null;
      y++;
    } else Xt(s[_]), _--;
    else Xt(s[u]), u++;
    for (; y <= S; ) {
      const v = _t(e, d[S + 1]);
      Ke(v, o[y]), d[y++] = v;
    }
    for (; u <= _; ) {
      const v = s[u++];
      v !== null && Xt(v);
    }
    return this.ut = a, ri(e, d), F;
  }
});
var eo = Object.defineProperty, to = Object.getOwnPropertyDescriptor, xe = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? to(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && eo(t, r, s), s;
};
let re = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = [], this.suggestions = [], this.maxTags = 0, this.allowDuplicates = !1, this._inputValue = "", this._showSuggestions = !1, this._selectedSuggestionIndex = -1;
  }
  getValue() {
    return [...this.value];
  }
  _emit() {
    this.dispatchEvent(new CustomEvent("input", {
      bubbles: !0,
      composed: !0,
      detail: { name: this.name, value: [...this.value] }
    }));
  }
  _addTag(e) {
    const t = e.trim();
    t && (!this.allowDuplicates && this.value.includes(t) || this.maxTags > 0 && this.value.length >= this.maxTags || (this.value = [...this.value, t], this._inputValue = "", this._showSuggestions = !1, this._selectedSuggestionIndex = -1, this._emit()));
  }
  _removeTag(e) {
    this.value = this.value.filter((t, r) => r !== e), this._emit();
  }
  _onInputKeydown(e) {
    if (e.key === "Enter")
      if (e.preventDefault(), this._selectedSuggestionIndex >= 0 && this._showSuggestions) {
        const t = this._filteredSuggestions();
        t[this._selectedSuggestionIndex] && this._addTag(t[this._selectedSuggestionIndex]);
      } else this._inputValue.trim() && this._addTag(this._inputValue);
    else if (e.key === "Backspace" && !this._inputValue && this.value.length > 0)
      this._removeTag(this.value.length - 1);
    else if (e.key === "Escape")
      this._showSuggestions = !1, this._selectedSuggestionIndex = -1;
    else if (e.key === "ArrowDown") {
      e.preventDefault();
      const t = this._filteredSuggestions();
      this._selectedSuggestionIndex = Math.min(
        this._selectedSuggestionIndex + 1,
        t.length - 1
      );
    } else e.key === "ArrowUp" ? (e.preventDefault(), this._selectedSuggestionIndex = Math.max(this._selectedSuggestionIndex - 1, -1)) : (e.key === "," || e.key === "Tab") && (e.preventDefault(), this._inputValue.trim() && this._addTag(this._inputValue));
  }
  _onInputInput() {
    this._inputValue = this._inputRef.value, this._showSuggestions = !0, this._selectedSuggestionIndex = -1;
  }
  _onInputFocus() {
    this._inputValue && (this._showSuggestions = !0);
  }
  _onInputBlur() {
    setTimeout(() => {
      this._showSuggestions = !1, this._selectedSuggestionIndex = -1;
    }, 200);
  }
  _onContainerClick() {
    var e;
    (e = this._inputRef) == null || e.focus();
  }
  _filteredSuggestions() {
    if (!this._inputValue.trim() || !this.suggestions.length)
      return [];
    const e = this._inputValue.toLowerCase();
    return this.suggestions.filter(
      (t) => t.toLowerCase().includes(e) && !this.value.includes(t)
    );
  }
  _onSuggestionClick(e) {
    var t;
    this._addTag(e), (t = this._inputRef) == null || t.focus();
  }
  render() {
    const e = this._filteredSuggestions(), t = this.maxTags > 0 && this.value.length >= this.maxTags;
    return n`
            <div class="wrapper">
                <div class="container" @click=${this._onContainerClick}>
                    ${nt(this.value, (r, i) => n`
                        <span class="chip">
                            ${r}
                            <button type="button" class="chip-remove" @click=${(s) => {
      s.stopPropagation(), this._removeTag(i);
    }}
                                aria-label="Remove ${r}">&times;</button>
                        </span>
                    `)}
                    ${t ? m : n`
                        <div class="input-wrapper">
                            <input
                                class="tag-input"
                                type="text"
                                .value=${Mt(this._inputValue)}
                                @input=${this._onInputInput}
                                @keydown=${this._onInputKeydown}
                                @focus=${this._onInputFocus}
                                @blur=${this._onInputBlur}
                                placeholder=${this.value.length === 0 ? "Type to add tags..." : ""}
                            />
                        </div>
                    `}
                </div>
                <div class=${q({ suggestions: !0, open: this._showSuggestions && e.length > 0 })}>
                    ${e.map((r, i) => n`
                        <div class=${q({
      "suggestion-item": !0,
      selected: i === this._selectedSuggestionIndex
    })}
                            @mousedown=${() => this._onSuggestionClick(r)}>
                            ${r}
                        </div>
                    `)}
                </div>
                ${this.maxTags > 0 ? n`
                    <div class="hint-text">${this.value.length}/${this.maxTags} tags</div>
                ` : m}
            </div>
        `;
  }
};
re.styles = w`
        :host {
            display: block;
            font-family: inherit;
        }
        .container {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            padding: 6px 8px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            background: var(--fp-card-bg, #fff);
            min-height: 38px;
            cursor: text;
            transition: border-color 0.15s;
        }
        .container:focus-within {
            border-color: var(--fp-primary-color, #3b82f6);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            background: var(--fp-primary-color, #3b82f6);
            color: #fff;
            border-radius: 4px;
            font-size: 0.8rem;
            line-height: 1.5;
            white-space: nowrap;
            user-select: none;
        }
        .chip-remove {
            cursor: pointer;
            font-size: 1rem;
            line-height: 1;
            opacity: 0.7;
            background: none;
            border: none;
            color: inherit;
            padding: 0 2px;
        }
        .chip-remove:hover {
            opacity: 1;
        }
        .input-wrapper {
            flex: 1;
            min-width: 80px;
        }
        .input-wrapper input {
            border: none;
            outline: none;
            padding: 2px 4px;
            font-size: 0.875rem;
            font-family: inherit;
            background: transparent;
            color: var(--fp-text-color, #1e293b);
            width: 100%;
            box-sizing: border-box;
        }
        .suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--fp-card-bg, #fff);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            z-index: 100;
            max-height: 160px;
            overflow-y: auto;
            display: none;
        }
        .suggestions.open {
            display: block;
        }
        .suggestion-item {
            padding: 6px 12px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: background 0.1s;
        }
        .suggestion-item:hover,
        .suggestion-item.selected {
            background: var(--fp-primary-color, #3b82f6);
            color: #fff;
        }
        .wrapper {
            position: relative;
        }
        .hint-text {
            font-size: 0.75rem;
            color: var(--fp-muted-color, #94a3b8);
            margin-top: 4px;
        }
    `;
xe([
  p({ type: String })
], re.prototype, "name", 2);
xe([
  p({ type: Array })
], re.prototype, "value", 2);
xe([
  p({ type: Array })
], re.prototype, "suggestions", 2);
xe([
  p({ type: Number })
], re.prototype, "maxTags", 2);
xe([
  p({ type: Boolean })
], re.prototype, "allowDuplicates", 2);
xe([
  c()
], re.prototype, "_inputValue", 2);
xe([
  c()
], re.prototype, "_showSuggestions", 2);
xe([
  c()
], re.prototype, "_selectedSuggestionIndex", 2);
xe([
  Jr(".tag-input")
], re.prototype, "_inputRef", 2);
re = xe([
  k("fp-tags-input")
], re);
var ro = Object.defineProperty, io = Object.getOwnPropertyDescriptor, gt = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? io(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && ro(t, r, s), s;
};
let Me = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = {}, this.keyLabel = "Key", this.valueLabel = "Value", this.addLabel = "Add Row", this._rows = [];
  }
  willUpdate(e) {
    e.has("value") && this._syncRowsFromValue();
  }
  _syncRowsFromValue() {
    const e = Object.entries(this.value ?? {});
    this._rows = e.map(([t, r]) => ({ key: t, value: String(r) }));
  }
  getValue() {
    const e = {};
    for (const t of this._rows)
      t.key.trim() && (e[t.key.trim()] = t.value);
    return e;
  }
  _emit() {
    this.dispatchEvent(new CustomEvent("input", {
      bubbles: !0,
      composed: !0,
      detail: { name: this.name, value: this.getValue() }
    }));
  }
  _addRow() {
    this._rows = [...this._rows, { key: "", value: "" }], this.requestUpdate();
  }
  _removeRow(e) {
    this._rows = this._rows.filter((t, r) => r !== e), this._emit(), this.requestUpdate();
  }
  _updateRowKey(e, t) {
    this._rows = this._rows.map((r, i) => i === e ? { ...r, key: t } : r), this._emit();
  }
  _updateRowValue(e, t) {
    this._rows = this._rows.map((r, i) => i === e ? { ...r, value: t } : r), this._emit();
  }
  render() {
    return this._rows.length === 0 && this._syncRowsFromValue(), n`
            <div>
                ${this._rows.length === 0 ? n`
                    <div class="empty-state">No entries yet</div>
                ` : n`
                    <table>
                        <thead>
                            <tr>
                                <th class="row-drag"></th>
                                <th>${this.keyLabel}</th>
                                <th>${this.valueLabel}</th>
                                <th style="width:40px"></th>
                            </tr>
                        </thead>
                        <tbody>
                            ${nt(this._rows, (e, t) => t, (e, t) => n`
                                <tr>
                                    <td class="row-drag">&#x2630;</td>
                                    <td>
                                        <input class="row-input" type="text"
                                            .value=${e.key}
                                            @input=${(r) => this._updateRowKey(t, r.target.value)}
                                            placeholder="Enter key..." />
                                    </td>
                                    <td>
                                        <input class="row-input" type="text"
                                            .value=${e.value}
                                            @input=${(r) => this._updateRowValue(t, r.target.value)}
                                            placeholder="Enter value..." />
                                    </td>
                                    <td>
                                        <button type="button" class="btn-remove"
                                            @click=${() => this._removeRow(t)}
                                            title="Remove row">&times;</button>
                                    </td>
                                </tr>
                            `)}
                        </tbody>
                    </table>
                `}
                <button type="button" class="btn-add" @click=${this._addRow}>
                    + ${this.addLabel}
                </button>
            </div>
        `;
  }
};
Me.styles = w`
        :host {
            display: block;
            font-family: inherit;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        th {
            text-align: left;
            padding: 6px 8px;
            font-weight: 500;
            color: var(--fp-text-color, #1e293b);
            border-bottom: 2px solid var(--fp-border-color, #e2e8f0);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        td {
            padding: 4px 4px;
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
            vertical-align: middle;
        }
        .row-drag {
            cursor: grab;
            width: 24px;
            text-align: center;
            color: var(--fp-muted-color, #94a3b8);
            user-select: none;
        }
        .row-drag:active {
            cursor: grabbing;
        }
        .row-input {
            width: 100%;
            padding: 6px 8px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            font-size: 0.85rem;
            font-family: inherit;
            background: var(--fp-card-bg, #fff);
            color: var(--fp-text-color, #1e293b);
            box-sizing: border-box;
            transition: border-color 0.15s;
        }
        .row-input:focus {
            outline: none;
            border-color: var(--fp-primary-color, #3b82f6);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .btn-remove {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--fp-error-color, #ef4444);
            font-size: 1.2rem;
            padding: 4px 8px;
            border-radius: 4px;
            transition: background 0.1s;
            line-height: 1;
        }
        .btn-remove:hover {
            background: #fef2f2;
        }
        .btn-add {
            margin-top: 8px;
            padding: 6px 14px;
            background: var(--fp-card-bg, #fff);
            border: 1px dashed var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            color: var(--fp-primary-color, #3b82f6);
            font-size: 0.85rem;
            cursor: pointer;
            transition: border-color 0.15s, background 0.15s;
            font-family: inherit;
        }
        .btn-add:hover {
            border-color: var(--fp-primary-color, #3b82f6);
            background: #f8faff;
        }
        .empty-state {
            padding: 16px;
            text-align: center;
            color: var(--fp-muted-color, #94a3b8);
            font-size: 0.85rem;
            border: 1px dashed var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
        }
    `;
gt([
  p({ type: String })
], Me.prototype, "name", 2);
gt([
  p({ type: Array })
], Me.prototype, "value", 2);
gt([
  p({ type: String })
], Me.prototype, "keyLabel", 2);
gt([
  p({ type: String })
], Me.prototype, "valueLabel", 2);
gt([
  p({ type: String })
], Me.prototype, "addLabel", 2);
Me = gt([
  k("fp-key-value")
], Me);
var so = Object.defineProperty, oo = Object.getOwnPropertyDescriptor, Bt = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? oo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && so(t, r, s), s;
};
let pt = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = "", this.swatches = [];
  }
  getValue() {
    return this.value;
  }
  _emit() {
    this.dispatchEvent(new CustomEvent("input", {
      bubbles: !0,
      composed: !0,
      detail: { name: this.name, value: this.value }
    }));
  }
  _onNativeInput(e) {
    const t = e.target;
    this.value = t.value, this._emit();
  }
  _onSwatchClick(e) {
    this.value = e, this._emit();
  }
  render() {
    const e = this.swatches && this.swatches.length > 0;
    return n`
            <div class="container">
                <div class="preview-row">
                    <div class="color-preview" style="background:${this.value || "#ffffff"}"></div>
                    <input type="color" class="color-input"
                        .value=${this.value || "#000000"}
                        @input=${this._onNativeInput} />
                    <span class="hex-value">${this.value || "No color"}</span>
                </div>
                ${e ? n`
                    <div class="swatches">
                        ${this.swatches.map((t) => {
      var r;
      return n`
                            <div class=${q({
        swatch: !0,
        selected: ((r = this.value) == null ? void 0 : r.toLowerCase()) === t.toLowerCase(),
        empty: !t
      })}
                                style="background:${t || "transparent"}"
                                @click=${() => this._onSwatchClick(t)}
                                title=${t}>
                                ${t ? m : n`<span style="opacity:0.3;">?</span>`}
                            </div>
                        `;
    })}
                    </div>
                ` : m}
            </div>
        `;
  }
};
pt.styles = w`
        :host {
            display: block;
            font-family: inherit;
        }
        .container {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .preview-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .color-preview {
            width: 36px;
            height: 36px;
            border-radius: var(--fp-radius, 6px);
            border: 2px solid var(--fp-border-color, #e2e8f0);
            flex-shrink: 0;
            transition: background 0.15s;
        }
        .color-input {
            width: 48px;
            height: 36px;
            padding: 0;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            cursor: pointer;
            background: none;
            flex-shrink: 0;
        }
        .color-input::-webkit-color-swatch-wrapper {
            padding: 2px;
        }
        .color-input::-webkit-color-swatch {
            border: none;
            border-radius: 4px;
        }
        .color-input::-moz-color-swatch {
            border: none;
            border-radius: 4px;
        }
        .hex-value {
            font-size: 0.85rem;
            color: var(--fp-text-color, #1e293b);
            font-family: monospace;
        }
        .swatches {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .swatch {
            width: 28px;
            height: 28px;
            border-radius: var(--fp-radius, 4px);
            border: 2px solid transparent;
            cursor: pointer;
            transition: transform 0.1s, border-color 0.1s;
            position: relative;
        }
        .swatch:hover {
            transform: scale(1.15);
        }
        .swatch.selected {
            border-color: var(--fp-text-color, #1e293b);
            box-shadow: 0 0 0 2px var(--fp-card-bg, #fff);
        }
        .swatch.empty {
            background: repeating-linear-gradient(
                45deg,
                #ccc 0px,
                #ccc 4px,
                #fff 4px,
                #fff 8px
            );
        }
    `;
Bt([
  p({ type: String })
], pt.prototype, "name", 2);
Bt([
  p({ type: String })
], pt.prototype, "value", 2);
Bt([
  p({ type: Array })
], pt.prototype, "swatches", 2);
pt = Bt([
  k("fp-color-picker")
], pt);
var ao = Object.defineProperty, no = Object.getOwnPropertyDescriptor, Vt = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? no(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && ao(t, r, s), s;
};
let ht = class extends x {
  constructor() {
    super(...arguments), this.step = null, this.data = {}, this.errors = {};
  }
  render() {
    return this.step ? n`
            <div class="header">
                <h2 class="title">
                    ${this.step.icon ? n`<span class="icon">${this.step.icon}</span>` : m}
                    ${this.step.label}
                </h2>
                ${this.step.description ? n`<p class="description">${this.step.description}</p>` : m}
            </div>
            <slot></slot>
        ` : m;
  }
};
ht.styles = w`
        :host { display: block; font-family: inherit; }
        .header { margin-bottom: 16px; }
        .title { font-size: 1.1rem; font-weight: 600; color: var(--fp-text-color, #1e293b); margin: 0 0 4px; display: flex; align-items: center; gap: 8px; }
        .icon { font-size: 1.2rem; }
        .description { font-size: 0.85rem; color: var(--fp-muted-color, #94a3b8); margin: 0; }
    `;
Vt([
  p({ type: Object })
], ht.prototype, "step", 2);
Vt([
  p({ type: Object })
], ht.prototype, "data", 2);
Vt([
  p({ type: Object })
], ht.prototype, "errors", 2);
ht = Vt([
  k("fp-wizard-step")
], ht);
var lo = Object.defineProperty, co = Object.getOwnPropertyDescriptor, Ye = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? co(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && lo(t, r, s), s;
};
let Ae = class extends x {
  constructor() {
    super(...arguments), this.wizard = null, this.data = {}, this._currentStep = 0, this._stepData = {}, this._invalidFields = [];
  }
  get currentStep() {
    return this._currentStep;
  }
  getValues() {
    const e = { ...this.data };
    for (const t of Object.values(this._stepData))
      Object.assign(e, t);
    return e;
  }
  _validateStep(e) {
    const t = [], r = this._stepData[this._currentStep] ?? {};
    for (const i of e.fields)
      if (i.required) {
        const s = r[i.name];
        (s == null || s === "" || Array.isArray(s) && s.length === 0) && t.push(i.name);
      }
    return t;
  }
  _setStepData(e) {
    this._stepData = { ...this._stepData, [this._currentStep]: e };
  }
  _next() {
    if (!this.wizard) return;
    const e = this.wizard.steps[this._currentStep];
    if (!e) return;
    const t = this._validateStep(e);
    if (t.length > 0) {
      this._invalidFields = t, this.dispatchEvent(new CustomEvent("value-change", {
        bubbles: !0,
        composed: !0,
        detail: { name: "wizard:invalid", value: t }
      }));
      return;
    }
    if (this._invalidFields = [], this._currentStep >= this.wizard.steps.length - 1) {
      this.dispatchEvent(new CustomEvent("wizard-complete", {
        bubbles: !0,
        composed: !0,
        detail: { values: this.getValues() }
      }));
      return;
    }
    this._currentStep += 1;
  }
  _prev() {
    this._invalidFields = [], this._currentStep > 0 && (this._currentStep -= 1);
  }
  _skip() {
    if (!this.wizard) return;
    const e = this.wizard.steps[this._currentStep];
    e != null && e.allowSkip && this._next();
  }
  _onFieldInput(e) {
    const { name: t, value: r } = e.detail ?? {};
    t && this._setStepData({ ...this._stepData[this._currentStep] ?? {}, [t]: r });
  }
  render() {
    if (!this.wizard || this.wizard.steps.length === 0)
      return n`<div>Empty wizard</div>`;
    const e = this.wizard.steps[this._currentStep], t = this._currentStep === this.wizard.steps.length - 1, r = this._stepData[this._currentStep] ?? {}, i = {
      schemaVersion: "1",
      resource: "wizard",
      fields: e.fields
    }, s = this.wizard.steps.length, o = Math.round((this._currentStep + 1) / s * 100);
    return n`
            <div class="stepper" part="steps">
                ${this.wizard.steps.map((a, l) => n`
                    <div class=${`step-pill ${l === this._currentStep ? "active" : ""} ${l < this._currentStep ? "done" : ""}`}>
                        ${l + 1}. ${a.label}
                    </div>
                `)}
            </div>
            <div data-fp-wizard-progress class="wizard-progress" part="progress">
                <span>Step ${this._currentStep + 1} of ${s}</span>
                <span class="wizard-progress-track" part="progress-track">
                    <span class="wizard-progress-value" part="progress-value" style=${P({ "--fp-wizard-progress": o + "%" })}></span>
                </span>
                <span>${o}%</span>
            </div>
            ${this._invalidFields.length > 0 ? n`
                <div data-fp-wizard-invalid role="alert" class="wizard-error" part="error">
                    Complete required fields: ${this._invalidFields.join(", ")}
                </div>
            ` : m}
            <div class="step-content" part="content" @input=${this._onFieldInput}>
                <fp-wizard-step .step=${e} .data=${r}>
                    <fp-form-renderer .rendererPlugins=${this.rendererPlugins} .schema=${i} .data=${r}></fp-form-renderer>
                </fp-wizard-step>
            </div>
            <div class="controls" part="actions">
                <button @click=${this._prev} ?disabled=${this._currentStep === 0}>← Back</button>
                <div>
                    ${e.allowSkip ? n`<button @click=${this._skip}>Skip</button>` : m}
                    <button class="primary" @click=${this._next}>${t ? "Finish" : "Next →"}</button>
                </div>
            </div>
        `;
  }
};
Ae.styles = w`
        :host { display: block; font-family: inherit; }
        .stepper { display: flex; align-items: center; gap: 4px; margin-bottom: 24px; padding: 12px; background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); }
        .step-pill {
            flex: 1; padding: 8px 12px; border-radius: 4px;
            font-size: 0.85rem; color: var(--fp-muted-color, #94a3b8);
            background: var(--fp-border-color, #e2e8f0);
            text-align: center; transition: all 0.2s;
        }
        .step-pill.active { background: var(--fp-primary-color, #3b82f6); color: var(--fp-text-inverse, #fff); }
        .step-pill.done { background: var(--fp-success-color, #10b981); color: var(--fp-text-inverse, #fff); }
        .step-content { min-height: 200px; padding: 16px 0; }
        .controls { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding-top: 16px; border-top: 1px solid var(--fp-border-color, #e2e8f0); }
        button { padding: 8px 16px; border-radius: var(--fp-radius, 6px); border: 1px solid var(--fp-border-color, #e2e8f0); background: var(--fp-card-bg, #fff); cursor: pointer; font-size: 0.875rem; font-family: inherit; }
        button:hover:not(:disabled) { border-color: var(--fp-primary-color, #3b82f6); color: var(--fp-primary-color, #3b82f6); }
        button.primary { background: var(--fp-primary-color, #3b82f6); color: var(--fp-text-inverse, #fff); border-color: var(--fp-primary-color, #3b82f6); }
        button.primary:hover:not(:disabled) { opacity: 0.9; color: var(--fp-text-inverse, #fff); }
        button:disabled { opacity: 0.5; cursor: not-allowed; }
        .wizard-progress { display: flex; align-items: center; gap: 8px; margin-block-end: 12px; font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); }
        .wizard-progress-track { flex: 1; height: 6px; border-radius: 3px; background: var(--fp-border-color, #e2e8f0); overflow: hidden; }
        .wizard-progress-value { display: block; height: 100%; width: var(--fp-wizard-progress); background: var(--fp-primary-color, #3b82f6); border-radius: 3px; }
        .wizard-error { margin-block-end: 12px; padding: 8px 12px; border-radius: var(--fp-radius, 6px); background: var(--fp-error-bg, #fef2f2); border: 1px solid var(--fp-error-border, #fecaca); color: var(--fp-error-text, #991b1b); font-size: 0.85rem; }
    `;
Ye([
  p({ attribute: !1 })
], Ae.prototype, "rendererPlugins", 2);
Ye([
  p({ type: Object })
], Ae.prototype, "wizard", 2);
Ye([
  p({ type: Object })
], Ae.prototype, "data", 2);
Ye([
  c()
], Ae.prototype, "_currentStep", 2);
Ye([
  c()
], Ae.prototype, "_stepData", 2);
Ye([
  c()
], Ae.prototype, "_invalidFields", 2);
Ae = Ye([
  k("fp-wizard-renderer")
], Ae);
var po = Object.defineProperty, ho = Object.getOwnPropertyDescriptor, Ht = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? ho(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && po(t, r, s), s;
};
let ut = class extends x {
  constructor() {
    super(...arguments), this.schema = null, this.value = {}, this.currentLocale = "";
  }
  getValue() {
    return { ...this.value };
  }
  willUpdate(e) {
    e.has("schema") && this.schema && !this.currentLocale && (this.currentLocale = this.schema.locales[0] ?? "");
  }
  _setLocale(e) {
    this.currentLocale = e;
  }
  _getValue(e) {
    var r;
    const t = (r = this.value) == null ? void 0 : r[e];
    return t === void 0 ? "" : t;
  }
  _setLocaleValue(e) {
    var s;
    const t = this.currentLocale, r = { ...this.value, [t]: e };
    this.value = r;
    const i = { name: `${((s = this.schema) == null ? void 0 : s.field.name) ?? ""}:${t}`, value: e };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: i })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: i }));
  }
  _onFieldInput(e) {
    const t = e.target;
    this._setLocaleValue(t.value);
  }
  /** Whether the given locale has `required` declared in its rule list. */
  _isLocaleRequired(e) {
    var r, i;
    return (((i = (r = this.schema) == null ? void 0 : r.validations) == null ? void 0 : i[e]) ?? []).includes("required");
  }
  /** Parse the numeric N out of a `max:N` rule for the given locale.
   * Returns null when no max rule is declared. */
  _maxLengthFor(e) {
    var r, i;
    const t = ((i = (r = this.schema) == null ? void 0 : r.validations) == null ? void 0 : i[e]) ?? [];
    for (const s of t) {
      const o = s.match(/^max:(\d+)$/);
      if (o) return parseInt(o[1], 10);
    }
    return null;
  }
  _renderField(e) {
    const t = String(this._getValue(this.currentLocale) ?? ""), r = this._maxLengthFor(this.currentLocale);
    return e.type === "textarea" ? n`<textarea name=${e.name} rows=${e.rows ?? 4}
                .value=${t}
                maxlength=${r ?? ""}
                @input=${this._onFieldInput}></textarea>` : n`<input type=${e.email ? "email" : "text"} name=${e.name}
            .value=${t}
            maxlength=${r ?? ""}
            ?required=${this._isLocaleRequired(this.currentLocale) || (e.required ?? !1)}
            @input=${this._onFieldInput} />`;
  }
  render() {
    if (!this.schema) return m;
    const { locales: e, field: t } = this.schema, r = this._getValue(this.currentLocale), i = this._maxLengthFor(this.currentLocale);
    return n`
            <div class="tabs" role="tablist">
                ${e.map((s) => {
      const o = this._isLocaleRequired(s);
      return n`
                        <button class=${`tab ${s === this.currentLocale ? "active" : ""}`}
                            role="tab" @click=${() => this._setLocale(s)}>
                            ${s.toUpperCase()}${o ? n`<span class="required-marker">*</span>` : m}
                        </button>
                    `;
    })}
            </div>
            <div>
                ${r === void 0 && e.length > 1 ? n`
                    <div class="empty">No value for ${this.currentLocale.toUpperCase()} yet — type to set it.</div>
                ` : m}
                ${this._renderField(t)}
                ${i !== null ? n`
                    <div class="locale-hint">Max ${i} characters (${this.currentLocale.toUpperCase()})</div>
                ` : m}
            </div>
        `;
  }
};
ut.styles = w`
        :host { display: block; font-family: inherit; }
        .tabs { display: flex; gap: 2px; border-bottom: 1px solid var(--fp-border-color, #e2e8f0); margin-bottom: 12px; }
        .tab { padding: 6px 12px; border: none; background: none; cursor: pointer; font-size: 0.85rem; font-family: inherit; color: var(--fp-muted-color, #94a3b8); border-bottom: 2px solid transparent; }
        .tab.active { color: var(--fp-text-color, #1e293b); border-bottom-color: var(--fp-primary-color, #3b82f6); }
        .tab .required-marker { color: var(--fp-danger-color, #ef4444); margin-left: 2px; }
        .empty { padding: 12px; text-align: center; color: var(--fp-muted-color, #94a3b8); font-size: 0.85rem; border: 1px dashed var(--fp-border-color, #e2e8f0); border-radius: 4px; }
        .locale-hint { font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); margin-top: 4px; }
        input, textarea { width: 100%; padding: 8px 12px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); font-size: 0.875rem; font-family: inherit; box-sizing: border-box; background: var(--fp-card-bg, #fff); }
    `;
Ht([
  p({ type: Object })
], ut.prototype, "schema", 2);
Ht([
  p({ type: Object })
], ut.prototype, "value", 2);
Ht([
  c()
], ut.prototype, "currentLocale", 2);
ut = Ht([
  k("fp-translatable-field")
], ut);
var uo = Object.defineProperty, fo = Object.getOwnPropertyDescriptor, Ze = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? fo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && uo(t, r, s), s;
};
let ze = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = "0", this.disabled = !1, this.required = !1, this.field = null, this._isOn = !1;
  }
  willUpdate(e) {
    (e.has("value") || e.has("field")) && (this._isOn = String(this.value) === "1" || String(this.value) === "true"), e.has("field") && this.field && (this.field.disabled !== void 0 && (this.disabled = !!this.field.disabled), this.field.required !== void 0 && (this.required = !!this.field.required));
  }
  getValue() {
    return this._isOn ? "1" : "0";
  }
  _toggle() {
    this.disabled || (this._isOn = !this._isOn, this.value = this._isOn ? "1" : "0", this._emit());
  }
  _emit() {
    const e = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: e })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: e }));
  }
  render() {
    var s, o, a, l;
    const e = ((s = this.field) == null ? void 0 : s.onColor) ?? "var(--fp-primary-color, #3b82f6)", t = ((o = this.field) == null ? void 0 : o.offColor) ?? "var(--fp-muted-color, #94a3b8)", r = ((a = this.field) == null ? void 0 : a.onLabel) ?? "On", i = ((l = this.field) == null ? void 0 : l.offLabel) ?? "Off";
    return n`
            <label class=${`toggle ${this.disabled ? "disabled" : ""}`} @click=${this._toggle}>
                <span class=${`switch ${this._isOn ? "on" : ""}`}
                    style=${this._isOn ? `background:${e}` : `background:${t}`}></span>
                <input type="checkbox" ?checked=${this._isOn} ?disabled=${this.disabled}
                    ?required=${this.required} tabindex="-1" />
                <span class="label">${this._isOn ? r : i}</span>
            </label>
        `;
  }
};
ze.styles = w`
        :host {
            display: block;
            font-family: inherit;
        }
        .toggle {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            user-select: none;
        }
        .toggle.disabled {
            cursor: not-allowed;
            opacity: 0.6;
        }
        .switch {
            position: relative;
            width: 40px;
            height: 22px;
            border-radius: 11px;
            background: var(--fp-muted-color, #94a3b8);
            transition: background 0.2s;
        }
        .switch::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #fff;
            transition: left 0.2s;
        }
        .switch.on::after { left: 20px; }
        input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .label {
            font-size: 0.875rem;
            color: var(--fp-text-color, #1e293b);
        }
    `;
Ze([
  p({ type: String })
], ze.prototype, "name", 2);
Ze([
  p({ type: String })
], ze.prototype, "value", 2);
Ze([
  p({ type: Boolean })
], ze.prototype, "disabled", 2);
Ze([
  p({ type: Boolean })
], ze.prototype, "required", 2);
Ze([
  p({ type: Object })
], ze.prototype, "field", 2);
Ze([
  c()
], ze.prototype, "_isOn", 2);
ze = Ze([
  k("fp-toggle-field")
], ze);
var mo = Object.defineProperty, go = Object.getOwnPropertyDescriptor, Be = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? go(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && mo(t, r, s), s;
};
let _e = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = [], this.options = {}, this.disabled = !1, this.required = !1, this.inline = !0, this.field = null;
  }
  getValue() {
    return [...this.value];
  }
  _toggle(e) {
    if (this.disabled) return;
    const t = new Set(this.value);
    t.has(e) ? t.delete(e) : t.add(e), this.value = Array.from(t), this._emit();
  }
  _emit() {
    const e = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: e })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: e }));
  }
  render() {
    var t;
    const e = ((t = this.field) == null ? void 0 : t.inline) ?? this.inline;
    return n`
            <div class=${`group ${e ? "" : "stacked"}`} role="group">
                ${Object.entries(this.options).map(([r, i]) => n`
                    <label>
                        <input type="checkbox" name=${this.name}
                            .value=${r}
                            ?checked=${this.value.includes(r)}
                            ?disabled=${this.disabled}
                            ?required=${this.required}
                            @change=${() => this._toggle(r)} />
                        <span>${i}</span>
                    </label>
                `)}
            </div>
        `;
  }
};
_e.styles = w`
        :host { display: block; font-family: inherit; }
        .group { display: flex; flex-wrap: wrap; gap: 8px 16px; }
        .group.stacked { flex-direction: column; gap: 6px; }
        label { display: inline-flex; align-items: center; gap: 6px; font-size: 0.875rem; cursor: pointer; }
        input { accent-color: var(--fp-primary-color, #3b82f6); }
    `;
Be([
  p({ type: String })
], _e.prototype, "name", 2);
Be([
  p({ type: Array })
], _e.prototype, "value", 2);
Be([
  p({ type: Object })
], _e.prototype, "options", 2);
Be([
  p({ type: Boolean })
], _e.prototype, "disabled", 2);
Be([
  p({ type: Boolean })
], _e.prototype, "required", 2);
Be([
  p({ type: Boolean })
], _e.prototype, "inline", 2);
Be([
  p({ type: Object })
], _e.prototype, "field", 2);
_e = Be([
  k("fp-checkbox-field")
], _e);
var bo = Object.defineProperty, vo = Object.getOwnPropertyDescriptor, Ve = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? vo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && bo(t, r, s), s;
};
let ye = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = "", this.options = {}, this.disabled = !1, this.required = !1, this.inline = !0, this.field = null;
  }
  getValue() {
    return this.value;
  }
  _select(e) {
    this.disabled || (this.value = e, this._emit());
  }
  _emit() {
    const e = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: e })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: e }));
  }
  render() {
    var t;
    const e = ((t = this.field) == null ? void 0 : t.inline) ?? this.inline;
    return n`
            <div class=${`group ${e ? "" : "stacked"}`} role="radiogroup">
                ${Object.entries(this.options).map(([r, i]) => n`
                    <label>
                        <input type="radio" name=${this.name} .value=${r}
                            ?checked=${this.value === r}
                            ?disabled=${this.disabled}
                            ?required=${this.required}
                            @change=${() => this._select(r)} />
                        <span>${i}</span>
                    </label>
                `)}
            </div>
        `;
  }
};
ye.styles = w`
        :host { display: block; font-family: inherit; }
        .group { display: flex; flex-wrap: wrap; gap: 8px 16px; }
        .group.stacked { flex-direction: column; gap: 6px; }
        label { display: inline-flex; align-items: center; gap: 6px; font-size: 0.875rem; cursor: pointer; }
        input { accent-color: var(--fp-primary-color, #3b82f6); }
    `;
Ve([
  p({ type: String })
], ye.prototype, "name", 2);
Ve([
  p({ type: String })
], ye.prototype, "value", 2);
Ve([
  p({ type: Object })
], ye.prototype, "options", 2);
Ve([
  p({ type: Boolean })
], ye.prototype, "disabled", 2);
Ve([
  p({ type: Boolean })
], ye.prototype, "required", 2);
Ve([
  p({ type: Boolean })
], ye.prototype, "inline", 2);
Ve([
  p({ type: Object })
], ye.prototype, "field", 2);
ye = Ve([
  k("fp-radio-field")
], ye);
var _o = Object.defineProperty, yo = Object.getOwnPropertyDescriptor, $e = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? yo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && _o(t, r, s), s;
};
let ie = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = "0", this.min = 0, this.max = 100, this.step = 1, this.disabled = !1, this.required = !1, this.showValue = !0, this.field = null;
  }
  getValue() {
    return this.value;
  }
  _onInput(e) {
    const t = e.target;
    this.value = t.value, this._emit();
  }
  _emit() {
    const e = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: e })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: e }));
  }
  render() {
    var s, o, a, l;
    const e = ((s = this.field) == null ? void 0 : s.min) ?? this.min, t = ((o = this.field) == null ? void 0 : o.max) ?? this.max, r = ((a = this.field) == null ? void 0 : a.step) ?? this.step, i = ((l = this.field) == null ? void 0 : l.showValue) ?? this.showValue;
    return n`
            <div class="wrap">
                <input type="range" name=${this.name}
                    min=${e} max=${t} step=${r}
                    .value=${this.value}
                    ?disabled=${this.disabled}
                    ?required=${this.required}
                    @input=${this._onInput} />
                ${i ? n`<div class="display">${this.value}</div>` : ""}
            </div>
        `;
  }
};
ie.styles = w`
        :host { display: block; font-family: inherit; }
        .wrap { display: flex; align-items: center; gap: 12px; }
        input[type="range"] { flex: 1; accent-color: var(--fp-primary-color, #3b82f6); }
        .display {
            min-width: 48px;
            padding: 4px 8px;
            background: var(--fp-border-color, #e2e8f0);
            border-radius: 4px;
            font-size: 0.85rem;
            text-align: center;
            font-family: monospace;
        }
    `;
$e([
  p({ type: String })
], ie.prototype, "name", 2);
$e([
  p({ type: String })
], ie.prototype, "value", 2);
$e([
  p({ type: Number })
], ie.prototype, "min", 2);
$e([
  p({ type: Number })
], ie.prototype, "max", 2);
$e([
  p({ type: Number })
], ie.prototype, "step", 2);
$e([
  p({ type: Boolean })
], ie.prototype, "disabled", 2);
$e([
  p({ type: Boolean })
], ie.prototype, "required", 2);
$e([
  p({ type: Boolean })
], ie.prototype, "showValue", 2);
$e([
  p({ type: Object })
], ie.prototype, "field", 2);
ie = $e([
  k("fp-slider-field")
], ie);
var xo = Object.defineProperty, $o = Object.getOwnPropertyDescriptor, we = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? $o(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && xo(t, r, s), s;
};
const ui = [
  "UTC",
  "Europe/London",
  "Europe/Istanbul",
  "Europe/Paris",
  "Europe/Berlin",
  "America/New_York",
  "America/Chicago",
  "America/Los_Angeles",
  "Asia/Tokyo",
  "Asia/Shanghai",
  "Asia/Dubai",
  "Australia/Sydney"
], wo = [
  ...ui,
  "Africa/Cairo",
  "Africa/Johannesburg",
  "Africa/Lagos",
  "America/Argentina/Buenos_Aires",
  "America/Bogota",
  "America/Denver",
  "America/Halifax",
  "America/Mexico_City",
  "America/Sao_Paulo",
  "America/Toronto",
  "America/Vancouver",
  "Asia/Bangkok",
  "Asia/Hong_Kong",
  "Asia/Jakarta",
  "Asia/Kolkata",
  "Asia/Seoul",
  "Asia/Singapore",
  "Asia/Tehran",
  "Atlantic/Azores",
  "Australia/Melbourne",
  "Australia/Perth",
  "Europe/Amsterdam",
  "Europe/Athens",
  "Europe/Brussels",
  "Europe/Dublin",
  "Europe/Lisbon",
  "Europe/Madrid",
  "Europe/Moscow",
  "Europe/Rome",
  "Europe/Stockholm",
  "Europe/Warsaw",
  "Europe/Zurich",
  "Pacific/Auckland",
  "Pacific/Honolulu"
];
let se = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = "", this.disabled = !1, this.required = !1, this.searchable = !0, this.allTimezones = !1, this.field = null, this._query = "", this._open = !1;
  }
  getValue() {
    return this.value;
  }
  willUpdate(e) {
    e.has("field") && this.field && (this.field.allTimezones !== void 0 && (this.allTimezones = !!this.field.allTimezones), this.field.disabled !== void 0 && (this.disabled = !!this.field.disabled));
  }
  get _list() {
    var r;
    const e = ((r = this.field) == null ? void 0 : r.allTimezones) ?? this.allTimezones ? wo : ui, t = this._query.toLowerCase().trim();
    return t ? e.filter((i) => i.toLowerCase().includes(t)) : e;
  }
  _select(e) {
    if (this.disabled) return;
    this.value = e, this._open = !1, this._query = "";
    const t = { name: this.name, value: e };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: t })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: t }));
  }
  _onInput(e) {
    this._query = e.target.value, this._open = !0;
  }
  render() {
    var r;
    const e = this._list, t = ((r = this.field) == null ? void 0 : r.searchable) ?? this.searchable;
    return n`
            <input type="text" name=${this.name}
                type="text"
                .value=${this._query || this.value}
                placeholder="Search timezone..."
                ?disabled=${this.disabled}
                ?required=${this.required}
                @input=${this._onInput}
                @focus=${() => this._open = !0}
                @blur=${() => setTimeout(() => this._open = !1, 200)} />
            ${this._open && t && e.length > 0 ? n`
                <div class="list">
                    ${e.map((i) => n`
                        <div class=${`tz-item ${i === this.value ? "selected" : ""}`}
                            @mousedown=${() => this._select(i)}>${i}</div>
                    `)}
                </div>
            ` : m}
            ${this.value ? n`<div class="hint">${this.value}</div>` : m}
        `;
  }
};
se.styles = w`
        :host { display: block; font-family: inherit; position: relative; }
        input { width: 100%; padding: 8px 12px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); font-size: 0.875rem; font-family: inherit; box-sizing: border-box; background: var(--fp-card-bg, #fff); }
        input:focus { outline: none; border-color: var(--fp-primary-color, #3b82f6); }
        .list { position: absolute; top: 100%; left: 0; right: 0; max-height: 200px; overflow-y: auto; background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); box-shadow: 0 4px 12px rgba(0,0,0,0.08); z-index: 100; margin-top: 2px; }
        .tz-item { padding: 6px 12px; cursor: pointer; font-size: 0.85rem; }
        .tz-item:hover, .tz-item.selected { background: var(--fp-primary-color, #3b82f6); color: #fff; }
        .hint { font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); margin-top: 4px; }
    `;
we([
  p({ type: String })
], se.prototype, "name", 2);
we([
  p({ type: String })
], se.prototype, "value", 2);
we([
  p({ type: Boolean })
], se.prototype, "disabled", 2);
we([
  p({ type: Boolean })
], se.prototype, "required", 2);
we([
  p({ type: Boolean })
], se.prototype, "searchable", 2);
we([
  p({ type: Boolean })
], se.prototype, "allTimezones", 2);
we([
  p({ type: Object })
], se.prototype, "field", 2);
we([
  c()
], se.prototype, "_query", 2);
we([
  c()
], se.prototype, "_open", 2);
se = we([
  k("fp-timezone-field")
], se);
var ko = Object.defineProperty, So = Object.getOwnPropertyDescriptor, ke = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? So(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && ko(t, r, s), s;
};
const Zt = [
  { code: "US", name: "United States", flag: "🇺🇸" },
  { code: "GB", name: "United Kingdom", flag: "🇬🇧" },
  { code: "TR", name: "Turkey", flag: "🇹🇷" },
  { code: "DE", name: "Germany", flag: "🇩🇪" },
  { code: "FR", name: "France", flag: "🇫🇷" },
  { code: "ES", name: "Spain", flag: "🇪🇸" },
  { code: "IT", name: "Italy", flag: "🇮🇹" },
  { code: "NL", name: "Netherlands", flag: "🇳🇱" },
  { code: "BR", name: "Brazil", flag: "🇧🇷" },
  { code: "CA", name: "Canada", flag: "🇨🇦" },
  { code: "AU", name: "Australia", flag: "🇦🇺" },
  { code: "JP", name: "Japan", flag: "🇯🇵" },
  { code: "CN", name: "China", flag: "🇨🇳" },
  { code: "IN", name: "India", flag: "🇮🇳" },
  { code: "MX", name: "Mexico", flag: "🇲🇽" },
  { code: "AR", name: "Argentina", flag: "🇦🇷" },
  { code: "RU", name: "Russia", flag: "🇷🇺" },
  { code: "ZA", name: "South Africa", flag: "🇿🇦" },
  { code: "EG", name: "Egypt", flag: "🇪🇬" },
  { code: "SA", name: "Saudi Arabia", flag: "🇸🇦" },
  { code: "KR", name: "South Korea", flag: "🇰🇷" },
  { code: "SG", name: "Singapore", flag: "🇸🇬" },
  { code: "SE", name: "Sweden", flag: "🇸🇪" },
  { code: "NO", name: "Norway", flag: "🇳🇴" },
  { code: "PL", name: "Poland", flag: "🇵🇱" }
];
let oe = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = "", this.disabled = !1, this.required = !1, this.searchable = !0, this.flagMode = "emoji", this.field = null, this._query = "", this._open = !1;
  }
  getValue() {
    return this.value;
  }
  _filtered() {
    const e = this._query.toLowerCase().trim();
    return e ? Zt.filter((t) => t.name.toLowerCase().includes(e) || t.code.toLowerCase().includes(e)) : Zt;
  }
  _select(e) {
    if (this.disabled) return;
    this.value = e, this._open = !1, this._query = "";
    const t = { name: this.name, value: e };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: t })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: t }));
  }
  _label() {
    const e = Zt.find((t) => t.code === this.value);
    return e ? this._query || `${e.flag} ${e.name}` : "";
  }
  render() {
    var r, i;
    const e = ((r = this.field) == null ? void 0 : r.flagMode) ?? this.flagMode, t = ((i = this.field) == null ? void 0 : i.searchable) ?? this.searchable;
    return n`
            <input type="text" name=${this.name}
                .value=${this._label()}
                placeholder="Search country..."
                ?disabled=${this.disabled}
                ?required=${this.required}
                @input=${(s) => {
      this._query = s.target.value, this._open = !0;
    }}
                @focus=${() => this._open = !0}
                @blur=${() => setTimeout(() => this._open = !1, 200)} />
            ${this._open && t ? n`
                <div class="list">
                    ${this._filtered().map((s) => n`
                        <div class=${`country-item ${s.code === this.value ? "selected" : ""}`}
                            @mousedown=${() => this._select(s.code)}>
                            ${e === "emoji" ? n`<span>${s.flag}</span>` : m}
                            <span>${s.name}</span>
                            <span style="margin-left:auto;opacity:0.6;">${s.code}</span>
                        </div>
                    `)}
                </div>
            ` : m}
        `;
  }
};
oe.styles = w`
        :host { display: block; font-family: inherit; position: relative; }
        input { width: 100%; padding: 8px 12px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); font-size: 0.875rem; font-family: inherit; box-sizing: border-box; background: var(--fp-card-bg, #fff); }
        input:focus { outline: none; border-color: var(--fp-primary-color, #3b82f6); }
        .list { position: absolute; top: 100%; left: 0; right: 0; max-height: 240px; overflow-y: auto; background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); box-shadow: 0 4px 12px rgba(0,0,0,0.08); z-index: 100; margin-top: 2px; }
        .country-item { padding: 6px 12px; cursor: pointer; font-size: 0.85rem; display: flex; align-items: center; gap: 8px; }
        .country-item:hover, .country-item.selected { background: var(--fp-primary-color, #3b82f6); color: #fff; }
    `;
ke([
  p({ type: String })
], oe.prototype, "name", 2);
ke([
  p({ type: String })
], oe.prototype, "value", 2);
ke([
  p({ type: Boolean })
], oe.prototype, "disabled", 2);
ke([
  p({ type: Boolean })
], oe.prototype, "required", 2);
ke([
  p({ type: Boolean })
], oe.prototype, "searchable", 2);
ke([
  p({ type: String })
], oe.prototype, "flagMode", 2);
ke([
  p({ type: Object })
], oe.prototype, "field", 2);
ke([
  c()
], oe.prototype, "_query", 2);
ke([
  c()
], oe.prototype, "_open", 2);
oe = ke([
  k("fp-country-select-field")
], oe);
var Co = Object.defineProperty, Eo = Object.getOwnPropertyDescriptor, le = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Eo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Co(t, r, s), s;
};
let K = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = "", this.toolbar = ["bold", "italic", "heading", "link", "code", "list"], this.minHeight = 200, this.maxLength = 0, this.disabled = !1, this.required = !1, this.previewUrl = "", this.field = null, this._tab = "edit", this._taRef = null;
  }
  getValue() {
    return this.value;
  }
  _setValue(e) {
    var i;
    const t = ((i = this.field) == null ? void 0 : i.maxLength) ?? this.maxLength;
    if (t > 0 && e.length > t) return;
    this.value = e;
    const r = { name: this.name, value: e };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: r })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: r }));
  }
  _onInput(e) {
    this._setValue(e.target.value);
  }
  _wrap(e, t = e) {
    if (!this._taRef) return;
    const r = this._taRef.selectionStart, i = this._taRef.selectionEnd, s = this.value.slice(r, i), o = this.value.slice(0, r) + e + s + t + this.value.slice(i);
    this._setValue(o), requestAnimationFrame(() => {
      this._taRef && (this._taRef.focus(), this._taRef.setSelectionRange(r + e.length, i + e.length));
    });
  }
  _renderInline(e) {
    const t = [], r = /\[([^\]\n]+)\]\(([^)\n]+)\)|\*\*([^*\n]+)\*\*|\*([^*\n]+)\*|`([^`\n]+)`/g;
    let i = 0;
    for (const s of e.matchAll(r)) {
      t.push(e.slice(i, s.index));
      const [, o, a, l, d, h] = s;
      if (a !== void 0) {
        const f = ei(a);
        t.push(f ? n`<a href=${f}>${o}</a>` : o);
      } else l !== void 0 ? t.push(n`<strong>${l}</strong>`) : d !== void 0 ? t.push(n`<em>${d}</em>`) : t.push(n`<code>${h}</code>`);
      i = s.index + s[0].length;
    }
    return t.push(e.slice(i)), t;
  }
  _preview() {
    return this.value.split(/(```[\s\S]*?```)/).flatMap((e, t) => t % 2 === 1 ? [n`<pre>${e.slice(3, -3).replace(/^\n|\n$/g, "")}</pre>`] : e.split(/\n{2,}/).flatMap((r) => {
      if (r.trim() === "")
        return [];
      const i = r.trim().split(`
`);
      if (i.every((s) => /^[-*] /.test(s)))
        return [n`<ul>${i.map((s) => n`<li>${this._renderInline(s.slice(2))}</li>`)}</ul>`];
      if (i.length === 1) {
        if (r.startsWith("### ")) return [n`<h3>${this._renderInline(r.slice(4))}</h3>`];
        if (r.startsWith("## ")) return [n`<h2>${this._renderInline(r.slice(3))}</h2>`];
        if (r.startsWith("# ")) return [n`<h1>${this._renderInline(r.slice(2))}</h1>`];
      }
      return [n`<p>${this._renderInline(r)}</p>`];
    }));
  }
  willUpdate(e) {
    e.has("field") && this.field && (this.field.maxLength !== void 0 && (this.maxLength = Number(this.field.maxLength)), this.field.disabled !== void 0 && (this.disabled = !!this.field.disabled));
  }
  render() {
    var r, i, s;
    const e = ((r = this.field) == null ? void 0 : r.maxLength) ?? this.maxLength, t = ((i = this.field) == null ? void 0 : i.toolbar) ?? this.toolbar;
    return n`
            <div class="markdown-editor">
                <div class="tabs">
                    <button class=${`tab ${this._tab === "edit" ? "active" : ""}`}
                        @click=${() => this._tab = "edit"}>Edit</button>
                    <button class=${`tab ${this._tab === "preview" ? "active" : ""}`}
                        @click=${() => this._tab = "preview"}>Preview</button>
                </div>
                ${this._tab === "edit" ? n`
                    <div class="toolbar">
                        ${t.includes("bold") ? n`<button @click=${() => this._wrap("**")} title="Bold"><b>B</b></button>` : m}
                        ${t.includes("italic") ? n`<button @click=${() => this._wrap("*")} title="Italic"><i>I</i></button>` : m}
                        ${t.includes("heading") ? n`<button @click=${() => this._wrap("## ")} title="Heading">H</button>` : m}
                        ${t.includes("list") ? n`<button @click=${() => this._wrap("- ")} title="List">•</button>` : m}
                        ${t.includes("link") ? n`<button @click=${() => this._wrap("[", "](url)")} title="Link">🔗</button>` : m}
                        ${t.includes("code") ? n`<button @click=${() => this._wrap("`")} title="Code">&lt;&gt;</button>` : m}
                    </div>
                    <div class="editor-container">
                        <textarea
                            ${(o) => this._taRef = o}
                            name=${this.name}
                            .value=${this.value}
                            style="min-height:${((s = this.field) == null ? void 0 : s.minHeight) ?? this.minHeight}px"
                            ?disabled=${this.disabled}
                            ?required=${this.required}
                            @input=${this._onInput}></textarea>
                    </div>
                ` : n`<div class="preview">${this._preview()}</div>`}
                ${e > 0 ? n`
                    <div class=${`counter ${this.value.length > e ? "over" : ""}`}>
                        ${this.value.length}/${e}
                    </div>
                ` : m}
            </div>
        `;
  }
};
K.styles = w`
        :host { display: block; font-family: inherit; }
        .markdown-editor { border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); overflow: hidden; background: var(--fp-card-bg, #fff); }
        .tabs { display: flex; border-bottom: 1px solid var(--fp-border-color, #e2e8f0); background: #fafafa; }
        .tab { padding: 8px 16px; cursor: pointer; font-size: 0.85rem; border: none; background: none; font-family: inherit; color: var(--fp-muted-color, #94a3b8); }
        .tab.active { color: var(--fp-text-color, #1e293b); border-bottom: 2px solid var(--fp-primary-color, #3b82f6); }
        .toolbar { display: flex; flex-wrap: wrap; gap: 2px; padding: 6px 8px; border-bottom: 1px solid var(--fp-border-color, #e2e8f0); background: #fafafa; }
        .toolbar button { padding: 4px 8px; border: 1px solid transparent; border-radius: 4px; background: none; cursor: pointer; font-size: 0.8rem; font-family: inherit; }
        .toolbar button:hover { background: var(--fp-border-color, #e2e8f0); }
        .editor-container { padding: 12px; }
        .editor-container textarea { width: 100%; min-height: 200px; padding: 8px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; font-family: monospace; font-size: 0.85rem; resize: vertical; box-sizing: border-box; }
        .preview { padding: 12px; min-height: 200px; font-size: 0.9rem; line-height: 1.6; }
        .preview h1, .preview h2, .preview h3 { margin: 0.5em 0; }
        .preview p { margin: 0.5em 0; }
        .preview code { background: #f1f5f9; padding: 1px 4px; border-radius: 3px; }
        .preview pre { background: #1e293b; color: #e2e8f0; padding: 12px; border-radius: 4px; overflow-x: auto; }
        .counter { font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); text-align: right; padding: 4px 8px; }
        .counter.over { color: var(--fp-error-color, #ef4444); }
    `;
le([
  p({ type: String })
], K.prototype, "name", 2);
le([
  p({ type: String })
], K.prototype, "value", 2);
le([
  p({ type: Array })
], K.prototype, "toolbar", 2);
le([
  p({ type: Number })
], K.prototype, "minHeight", 2);
le([
  p({ type: Number })
], K.prototype, "maxLength", 2);
le([
  p({ type: Boolean })
], K.prototype, "disabled", 2);
le([
  p({ type: Boolean })
], K.prototype, "required", 2);
le([
  p({ type: String })
], K.prototype, "previewUrl", 2);
le([
  p({ type: Object })
], K.prototype, "field", 2);
le([
  c()
], K.prototype, "_tab", 2);
le([
  c()
], K.prototype, "_taRef", 2);
K = le([
  k("fp-markdown-editor-field")
], K);
var Ao = Object.defineProperty, zo = Object.getOwnPropertyDescriptor, et = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? zo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Ao(t, r, s), s;
};
let Pe = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = { start: "", end: "" }, this.presets = [], this.disabled = !1, this.required = !1, this.field = null;
  }
  getValue() {
    return { ...this.value };
  }
  _setRange(e, t) {
    this.value = { start: e, end: t };
    const r = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: r })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: r }));
  }
  _onStart(e) {
    this._setRange(e.target.value, this.value.end);
  }
  _onEnd(e) {
    this._setRange(this.value.start, e.target.value);
  }
  _resolvePreset(e) {
    if (Array.isArray(e.range)) return e.range;
    const t = /* @__PURE__ */ new Date(), r = t.toISOString().slice(0, 10), i = /^(\d+)d$/.exec(e.range);
    if (i) {
      const s = new Date(t);
      return s.setDate(s.getDate() - Number(i[1])), [s.toISOString().slice(0, 10), r];
    }
    return [r, r];
  }
  _onPreset(e) {
    var i;
    const t = e.target.value;
    if (!t) return;
    const r = (((i = this.field) == null ? void 0 : i.presets) ?? this.presets).find((s) => s.label === t);
    if (r) {
      const [s, o] = this._resolvePreset(r);
      this._setRange(s, o);
    }
  }
  render() {
    var t;
    const e = ((t = this.field) == null ? void 0 : t.presets) ?? this.presets;
    return n`
            <div class="wrap">
                <input type="date" name=${`${this.name}_start`}
                    .value=${this.value.start}
                    ?disabled=${this.disabled}
                    ?required=${this.required}
                    @input=${this._onStart} />
                <span class="arrow">→</span>
                <input type="date" name=${`${this.name}_end`}
                    .value=${this.value.end}
                    ?disabled=${this.disabled}
                    ?required=${this.required}
                    @input=${this._onEnd} />
                ${e.length > 0 ? n`
                    <select @change=${this._onPreset}>
                        <option value="">Presets…</option>
                        ${e.map((r) => n`<option value=${r.label}>${r.label}</option>`)}
                    </select>
                ` : m}
            </div>
        `;
  }
};
Pe.styles = w`
        :host { display: block; font-family: inherit; }
        .wrap { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        input[type="date"] { padding: 8px 12px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); font-size: 0.875rem; font-family: inherit; background: var(--fp-card-bg, #fff); }
        input[type="date"]:focus { outline: none; border-color: var(--fp-primary-color, #3b82f6); }
        .arrow { color: var(--fp-muted-color, #94a3b8); }
        select { padding: 8px 12px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); font-size: 0.85rem; font-family: inherit; background: var(--fp-card-bg, #fff); }
    `;
et([
  p({ type: String })
], Pe.prototype, "name", 2);
et([
  p({ type: Object })
], Pe.prototype, "value", 2);
et([
  p({ type: Array })
], Pe.prototype, "presets", 2);
et([
  p({ type: Boolean })
], Pe.prototype, "disabled", 2);
et([
  p({ type: Boolean })
], Pe.prototype, "required", 2);
et([
  p({ type: Object })
], Pe.prototype, "field", 2);
Pe = et([
  k("fp-date-range-picker-field")
], Pe);
var Po = Object.defineProperty, Ro = Object.getOwnPropertyDescriptor, Z = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Ro(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Po(t, r, s), s;
};
let N = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = [], this.uploadUrl = T("/api/upload"), this.deleteUrl = T("/api/media/"), this.sortable = !1, this.accepted = "", this.maxSizeKb = 0, this.disabled = !1, this.required = !1, this.field = null, this._files = [], this._dragover = !1;
  }
  willUpdate(e) {
    e.has("value") && (this._files = Array.isArray(this.value) ? [...this.value] : []), e.has("field") && this.field && (this.field.disabled !== void 0 && (this.disabled = !!this.field.disabled), this.field.sortable !== void 0 && (this.sortable = !!this.field.sortable));
  }
  getValue() {
    return [...this._files];
  }
  _setFiles(e) {
    this._files = [...e], this.value = this._files, this._emit();
  }
  _addFiles(e) {
    const t = [...this._files];
    for (const r of e)
      t.push({
        pendingId: crypto.randomUUID(),
        name: r.name,
        url: URL.createObjectURL(r),
        size: r.size,
        type: r.type
      });
    this._setFiles(t);
  }
  _onInput(e) {
    const t = e.target;
    t.files && this._addFiles(Array.from(t.files)), t.value = "";
  }
  _onDrop(e) {
    var t;
    e.preventDefault(), this._dragover = !1, (t = e.dataTransfer) != null && t.files && this._addFiles(Array.from(e.dataTransfer.files));
  }
  _remove(e) {
    const t = this._files.filter((r, i) => i !== e);
    this._setFiles(t);
  }
  _move(e, t) {
    if (e === t) return;
    const r = [...this._files], [i] = r.splice(e, 1);
    r.splice(t, 0, i), this._setFiles(r);
  }
  _emit() {
    const e = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: e })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: e }));
  }
  render() {
    var t;
    const e = ((t = this.field) == null ? void 0 : t.sortable) ?? this.sortable;
    return n`
            <div class=${`dropzone ${this._dragover ? "dragover" : ""}`}
                @click=${() => {
      var r, i;
      return (i = (r = this.shadowRoot) == null ? void 0 : r.querySelector('input[type="file"]')) == null ? void 0 : i.click();
    }}
                @dragover=${(r) => {
      r.preventDefault(), this._dragover = !0;
    }}
                @dragleave=${() => this._dragover = !1}
                @drop=${this._onDrop}>
                <div>Drop files here or click to upload (multiple)</div>
            </div>
            <input type="file" multiple ?disabled=${this.disabled}
                accept=${this.accepted}
                @change=${this._onInput} />
            ${this._files.length > 0 ? n`
                <div class="list">
                    ${this._files.map((r, i) => n`
                        <div class="item" data-index=${i}>
                            ${this._isImage(r) ? n`<img src=${r.url} alt=${r.name} />` : n`<div style="width:40px;height:40px;background:#f1f5f9;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:0.6rem;color:#94a3b8;">${this._ext(r.name)}</div>`}
                            <div class="info">
                                <span>${r.name}</span>
                                <small>${r.size ? Math.round(r.size / 1024) + " KB" : ""}</small>
                            </div>
                            ${e ? n`
                                <button @click=${() => this._move(i, Math.max(0, i - 1))} title="Move up">↑</button>
                                <button @click=${() => this._move(i, Math.min(this._files.length - 1, i + 1))} title="Move down">↓</button>
                            ` : m}
                            <button class="remove" @click=${() => this._remove(i)} title="Remove">✕</button>
                        </div>
                    `)}
                </div>
            ` : m}
        `;
  }
  _isImage(e) {
    return e.type ? e.type.startsWith("image/") : /\.(png|jpe?g|gif|svg|webp|avif|bmp)$/i.test(e.name);
  }
  _ext(e) {
    const t = e.lastIndexOf(".");
    return t >= 0 ? e.slice(t + 1).toUpperCase() : "FILE";
  }
};
N.styles = w`
        :host { display: block; font-family: inherit; }
        .dropzone {
            border: 2px dashed var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            padding: 24px; text-align: center; cursor: pointer; color: var(--fp-muted-color, #94a3b8);
            font-size: 0.875rem; transition: all 0.2s;
        }
        .dropzone:hover, .dropzone.dragover { border-color: var(--fp-primary-color, #3b82f6); background: rgba(59,130,246,0.05); }
        .list { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 8px; margin-top: 12px; }
        .item { position: relative; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 4px; padding: 8px; background: var(--fp-card-bg, #fff); display: flex; align-items: center; gap: 8px; }
        .item img { width: 40px; height: 40px; object-fit: cover; border-radius: 4px; }
        .item .info { flex: 1; min-width: 0; }
        .item .info span { display: block; font-size: 0.8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .item .info small { color: var(--fp-muted-color, #94a3b8); font-size: 0.7rem; }
        .item button.remove { background: none; border: none; color: var(--fp-error-color, #ef4444); cursor: pointer; font-size: 1.1rem; padding: 0 4px; }
        input[type="file"] { display: none; }
    `;
Z([
  p({ type: String })
], N.prototype, "name", 2);
Z([
  p({ type: Array })
], N.prototype, "value", 2);
Z([
  p({ type: String })
], N.prototype, "uploadUrl", 2);
Z([
  p({ type: String })
], N.prototype, "deleteUrl", 2);
Z([
  p({ type: Boolean })
], N.prototype, "sortable", 2);
Z([
  p({ type: String })
], N.prototype, "accepted", 2);
Z([
  p({ type: Number })
], N.prototype, "maxSizeKb", 2);
Z([
  p({ type: Boolean })
], N.prototype, "disabled", 2);
Z([
  p({ type: Boolean })
], N.prototype, "required", 2);
Z([
  p({ type: Object })
], N.prototype, "field", 2);
Z([
  c()
], N.prototype, "_files", 2);
Z([
  c()
], N.prototype, "_dragover", 2);
N = Z([
  k("fp-multi-file-upload-field")
], N);
var Oo = Object.defineProperty, To = Object.getOwnPropertyDescriptor, ee = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? To(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Oo(t, r, s), s;
};
let B = class extends x {
  constructor() {
    super(...arguments), this.name = "", this.value = [], this.suggestions = [], this.maxTags = 0, this.allowDuplicates = !1, this.tagType = "", this.tagModelClass = "", this.disabled = !1, this.required = !1, this.field = null, this._input = "";
  }
  getValue() {
    return [...this.value];
  }
  _addTag(e) {
    const t = e.trim();
    t && (!this.allowDuplicates && this.value.includes(t) || this.maxTags > 0 && this.value.length >= this.maxTags || (this.value = [...this.value, t], this._input = "", this._emit()));
  }
  _remove(e) {
    this.value = this.value.filter((t, r) => r !== e), this._emit();
  }
  _onKey(e) {
    e.key === "Enter" || e.key === "," ? (e.preventDefault(), this._input.trim() && this._addTag(this._input)) : e.key === "Backspace" && !this._input && this.value.length > 0 && this._remove(this.value.length - 1);
  }
  _emit() {
    const e = { name: this.name, value: this.getValue() };
    this.dispatchEvent(new CustomEvent("value-change", { bubbles: !0, composed: !0, detail: e })), this.dispatchEvent(new CustomEvent("input", { bubbles: !0, composed: !0, detail: e }));
  }
  render() {
    var t;
    const e = ((t = this.field) == null ? void 0 : t.tagType) ?? this.tagType;
    return n`
            <div class="container" @click=${() => {
      var r;
      return (r = this._inputRef) == null ? void 0 : r.focus();
    }}>
                ${nt(this.value, (r) => r, (r) => n`
                    <span class="chip">
                        ${r}
                        ${e ? n`<span class="type">${e}</span>` : m}
                        <button type="button" class="chip-remove" @click=${(i) => {
      i.stopPropagation(), this._remove(this.value.indexOf(r));
    }}>×</button>
                    </span>
                `)}
                <div class="input-wrapper">
                    <input class="tag-input" type="text"
                        .value=${Mt(this._input)}
                        ?disabled=${this.disabled}
                        ?required=${this.required}
                        @input=${(r) => this._input = r.target.value}
                        @keydown=${this._onKey} />
                </div>
            </div>
            ${this.maxTags > 0 ? n`<div class="hint">${this.value.length}/${this.maxTags}</div>` : m}
        `;
  }
};
B.styles = w`
        :host { display: block; font-family: inherit; }
        .container { display: flex; flex-wrap: wrap; gap: 4px; padding: 6px 8px; border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 6px); background: var(--fp-card-bg, #fff); min-height: 38px; cursor: text; transition: border-color 0.15s; }
        .container:focus-within { border-color: var(--fp-primary-color, #3b82f6); }
        .chip { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; background: var(--fp-primary-color, #3b82f6); color: #fff; border-radius: 4px; font-size: 0.8rem; }
        .chip .type { font-size: 0.6rem; opacity: 0.7; padding: 0 4px; border-left: 1px solid rgba(255,255,255,0.4); }
        .chip-remove { cursor: pointer; background: none; border: none; color: inherit; opacity: 0.7; padding: 0 2px; font-size: 1rem; }
        .chip-remove:hover { opacity: 1; }
        .input-wrapper { flex: 1; min-width: 80px; }
        .input-wrapper input { width: 100%; border: none; outline: none; padding: 2px 4px; font-size: 0.875rem; font-family: inherit; background: transparent; color: var(--fp-text-color, #1e293b); box-sizing: border-box; }
        .hint { font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); margin-top: 4px; }
    `;
ee([
  p({ type: String })
], B.prototype, "name", 2);
ee([
  p({ type: Array })
], B.prototype, "value", 2);
ee([
  p({ type: Array })
], B.prototype, "suggestions", 2);
ee([
  p({ type: Number })
], B.prototype, "maxTags", 2);
ee([
  p({ type: Boolean })
], B.prototype, "allowDuplicates", 2);
ee([
  p({ type: String })
], B.prototype, "tagType", 2);
ee([
  p({ type: String })
], B.prototype, "tagModelClass", 2);
ee([
  p({ type: Boolean })
], B.prototype, "disabled", 2);
ee([
  p({ type: Boolean })
], B.prototype, "required", 2);
ee([
  p({ type: Object })
], B.prototype, "field", 2);
ee([
  c()
], B.prototype, "_input", 2);
ee([
  Jr("input.tag-input")
], B.prototype, "_inputRef", 2);
B = ee([
  k("fp-spatie-tags-input-field")
], B);
var Do = Object.defineProperty, Io = Object.getOwnPropertyDescriptor, Se = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Io(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Do(t, r, s), s;
};
const Fo = /* @__PURE__ */ new Set(["section", "tabs", "fieldset"]);
function Ot(e) {
  return e && e > 1 ? "form-grid cols-" + e : "";
}
let ae = class extends x {
  constructor() {
    super(...arguments), this.schema = null, this.data = {}, this.readonly = !1, this._schemaRendererPlugins = qr(), this._activeTabs = /* @__PURE__ */ new Map(), this._errors = {}, this._generalError = null, this._dirtyFields = /* @__PURE__ */ new Set(), this._dirty = !1, this._initialData = {}, this._beforeUnload = (e) => {
      this._isDirty() && e.preventDefault();
    };
  }
  get dirty() {
    return this._dirty;
  }
  resetDirty() {
    this._dirty = !1;
  }
  connectedCallback() {
    super.connectedCallback(), this._initialData = { ...this.data }, window.addEventListener("beforeunload", this._beforeUnload);
  }
  disconnectedCallback() {
    super.disconnectedCallback(), window.removeEventListener("beforeunload", this._beforeUnload);
  }
  willUpdate(e) {
    var t;
    e.has("schema") && this._schemaRendererPlugins.registerAll((t = this.schema) == null ? void 0 : t.rendererPlugins), e.has("data") && (this._initialData = { ...this.data });
  }
  _isDirty() {
    return JSON.stringify(this.getValues()) !== JSON.stringify(this._initialData);
  }
  setErrors(e) {
    this._errors = e, this._generalError = null, this.requestUpdate();
  }
  setGeneralError(e) {
    this._generalError = e, this.requestUpdate();
  }
  clearErrors() {
    this._errors = {}, this._generalError = null, this.requestUpdate();
  }
  getValues() {
    var s, o;
    const e = (s = this.shadowRoot) == null ? void 0 : s.querySelector("form");
    if (!e) return {};
    const t = new FormData(e), r = /* @__PURE__ */ Object.create(null), i = new Map(Array.from(
      e.querySelectorAll("[data-field]"),
      (a) => [a.dataset.field, a]
    ));
    for (const a of at(((o = this.schema) == null ? void 0 : o.fields) ?? [], this.data)) {
      if (pr(a, this.data)) continue;
      const l = i.get(a.name);
      if (typeof (l == null ? void 0 : l.getValue) == "function")
        r[a.name] = l.getValue();
      else if ((l == null ? void 0 : l.value) !== void 0)
        r[a.name] = l.value;
      else {
        const d = t.get(a.name);
        d !== null && (r[a.name] = d);
      }
    }
    return { ...r };
  }
  _onInput(e) {
    const t = e.target;
    this._dirtyFields.add(t.name), this._dirty || (this._dirty = !0, this.dispatchEvent(new CustomEvent("dirty", { bubbles: !0, composed: !0 }))), t.type === "checkbox" ? this.data = { ...this.data, [t.name]: t.checked ? "1" : "0" } : this.data = { ...this.data, [t.name]: t.value };
    const r = { ...this._errors };
    delete r[t.name], this._errors = r, this.requestUpdate();
  }
  _onCustomInput(e) {
    var i, s;
    const t = e.target, r = (t == null ? void 0 : t.name) || ((i = e.detail) == null ? void 0 : i.name);
    r && (this._dirtyFields.add(r), this.data = { ...this.data, [r]: (s = e.detail) == null ? void 0 : s.value }, this.requestUpdate());
  }
  _renderField(e) {
    var a, l;
    const t = this._errors[e.name], r = t && t.length > 0, i = this.data[e.name] ?? "", s = this.data.id, o = e.type === "media" && typeof s == "number" ? { ...e, resource: e.resource ?? ((a = this.schema) == null ? void 0 : a.resource), modelId: e.modelId ?? s } : e;
    return pi({
      field: o,
      dependentOptionsUrl: this.readonly ? void 0 : oi((l = this.schema) == null ? void 0 : l.resource, s),
      value: i,
      values: this.data,
      errors: this._errors,
      hasError: r,
      readonly: this.readonly,
      rendererPlugins: this.rendererPlugins ?? this._schemaRendererPlugins,
      shadowRoot: this.renderRoot,
      onInput: (d) => this._onInput(d),
      onCustomInput: (d) => this._onCustomInput(d)
    });
  }
  render() {
    if (!this.schema)
      return n`<div>Loading form...</div>`;
    if (this.schema.wizard)
      return n`<fp-wizard-renderer .wizard=${this.schema.wizard} .data=${this.data}
                .rendererPlugins=${this.rendererPlugins ?? this._schemaRendererPlugins}></fp-wizard-renderer>`;
    const e = Ot(this.schema.columns);
    return n`
            <form part="form" class=${e}>
                <slot name="before-fields"></slot>
                ${this._generalError ? n`
                    <div class="form-error" part="error form-error" role="alert">
                        ${this._generalError}
                    </div>
                ` : ""}
                ${this._renderFields(this.schema.fields, "fp-form")}
                <slot name="after-fields"></slot>
            </form>
        `;
  }
  _renderFields(e, t) {
    return e.map((r, i) => {
      if (!ai(r, this.data)) return m;
      if (!Fo.has(r.type)) return this._renderField(r);
      const s = r;
      if (s.hidden || s.visibleWhen === !1) return m;
      const o = t + "-" + i;
      switch (s.type) {
        case "section":
          return this._renderSection(s, o);
        case "tabs":
          return this._renderTabs(s, o);
        case "fieldset":
          return this._renderFieldset(s, o);
        default:
          return m;
      }
    });
  }
  _renderSection(e, t) {
    const r = n`
            ${e.icon ? n`<span part="section-icon" class="fp-section-icon" aria-hidden="true">${e.icon}</span>` : m}
            <h3 part="section-heading" class="fp-section-heading">${e.heading ?? e.label ?? ""}</h3>
        `, i = n`
            ${e.description ? n`<p part="section-description" class="fp-section-description">${e.description}</p>` : m}
            <div class=${Ot(e.columns)}>${this._renderFields(e.fields ?? [], t)}</div>
        `;
    return e.collapsible ? n`<details part="section" class="fp-section" ?open=${!e.collapsed}><summary part="section-toggle">${r}</summary>${i}</details>` : n`<section part="section" class="fp-section"><header part="section-header" class="fp-section-header">${r}</header>${i}</section>`;
  }
  _renderFieldset(e, t) {
    const r = n`
            ${e.description ? n`<p part="section-description" class="fp-section-description">${e.description}</p>` : m}
            <div class=${Ot(e.columns)}>${this._renderFields(e.fields ?? [], t)}</div>
        `;
    return e.collapsible ? n`
                <details part="fieldset" class="fp-fieldset" ?open=${!e.collapsed}>
                    <summary>${e.label}</summary>
                    ${r}
                </details>
            ` : n`
            <fieldset part="fieldset" class="fp-fieldset">
                <legend>${e.label}</legend>
                ${r}
            </fieldset>
        `;
  }
  _activateTab(e, t) {
    this._activeTabs = new Map(this._activeTabs).set(e, t);
  }
  _onTabKeydown(e, t, r, i) {
    var l, d;
    const s = r.indexOf(i), o = getComputedStyle(e.currentTarget).direction === "rtl" ? -1 : 1;
    let a;
    switch (e.key) {
      case "Home":
        a = r[0];
        break;
      case "End":
        a = r[r.length - 1];
        break;
      case "ArrowLeft":
        a = r[(s - o + r.length) % r.length];
        break;
      case "ArrowRight":
        a = r[(s + o + r.length) % r.length];
        break;
      default:
        return;
    }
    e.preventDefault(), this._activateTab(t, a), (d = (l = this.shadowRoot) == null ? void 0 : l.getElementById(t + "-tab-" + a)) == null || d.focus();
  }
  _renderTabs(e, t) {
    const r = (e.tabs ?? []).map((a, l) => ({ tab: a, index: l })).filter(({ tab: a }) => a.visibleWhen !== !1);
    if (r.length === 0) return m;
    const i = r.map(({ index: a }) => a), s = this._activeTabs.get(t) ?? e.activeTab ?? i[0], o = i.includes(s) ? s : i[0];
    return n`
            <div class=${e.contained ? "fp-tabs contained" : "fp-tabs"}>
                <div part="tab-list" class="fp-tabs-header" role="tablist" aria-label=${e.label || "Form sections"}>
                    ${r.map(({ tab: a, index: l }) => n`
                        <button
                            type="button" part="tab" class="fp-tab-btn" role="tab"
                            id=${t + "-tab-" + l}
                            aria-controls=${t + "-panel-" + l}
                            aria-selected=${l === o ? "true" : "false"}
                            tabindex=${l === o ? 0 : -1}
                            @click=${() => this._activateTab(t, l)}
                            @keydown=${(d) => this._onTabKeydown(d, t, i, l)}
                        >
                            ${a.icon ? n`<span aria-hidden="true">${a.icon}</span>` : m}
                            <span>${a.label}</span>
                            ${a.badge ? n`<span class="fp-tab-badge">${a.badge}</span>` : m}
                        </button>
                    `)}
                </div>
                ${r.map(({ tab: a, index: l }) => n`
                    <div part="tab-panel" role="tabpanel" tabindex="0"
                        id=${t + "-panel-" + l}
                        aria-labelledby=${t + "-tab-" + l}
                        ?hidden=${l !== o}
                    >
                        <div class=${Ot(a.columns)}>
                            ${this._renderFields(a.fields ?? [], t + "-panel-" + l)}
                        </div>
                    </div>
                `)}
            </div>
        `;
  }
};
ae.styles = [w`
        :host {
            display: block;
        }
        .field {
            margin-bottom: 16px;
        }
        .field label, .field-label {
            display: block;
            font-weight: 500;
            margin-bottom: 4px;
            font-size: 0.875rem;
            color: var(--fp-text-color, #1e293b);
        }
        .field .required::after {
            content: ' *';
            color: var(--fp-error-color, #ef4444);
        }
        .field input,
        .field select,
        .field textarea {
            width: 100%;
            padding: var(--fp-field-padding, 8px 12px);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            font-size: 0.875rem;
            font-family: inherit;
            box-sizing: border-box;
            transition: border-color 0.15s;
        }
        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: none;
            border-color: var(--fp-primary-color, #3b82f6);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .field input.error,
        .field select.error,
        .field textarea.error {
            border-color: var(--fp-error-color, #ef4444);
        }
        .field .error-text {
            color: var(--fp-error-color, #ef4444);
            font-size: 0.8rem;
            margin-top: 4px;
        }
        .field .hint {
            color: var(--fp-muted-color, #94a3b8);
            font-size: 0.8rem;
            margin-top: 4px;
        }

        .fp-section, .fp-fieldset, .fp-tabs { margin-block-end: 24px; }
        .fp-section-heading { margin: 0; }
        .fp-section summary { cursor: pointer; }
        .fp-section summary .fp-section-heading { display: inline; }
        .fp-fieldset, .fp-tabs.contained {
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            padding: 16px;
        }
        .fp-fieldset legend { padding-inline: 8px; font-weight: 600; }
        .fp-tabs-header {
            display: flex;
            border-block-end: 2px solid var(--fp-border-color, #e2e8f0);
            margin-block-end: 16px;
            overflow-x: auto;
        }
        .fp-tab-btn {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border: none;
            border-block-end: 2px solid transparent;
            background: none;
            color: var(--fp-text-color, #1e293b);
            cursor: pointer;
            font: inherit;
            font-size: 0.875rem;
        }
        .fp-tab-btn[aria-selected="true"] {
            border-block-end-color: var(--fp-primary-color, #3b82f6);
            font-weight: 600;
        }
        .fp-tab-badge {
            border-radius: 10px;
            background: var(--fp-primary-color, #3b82f6);
            color: var(--fp-text-inverse, #fff);
            padding-inline: 6px;
            font-size: 0.7rem;
        }
        .form-grid {
            display: grid;
            gap: 16px;
        }
        .form-grid.cols-2 { grid-template-columns: 1fr 1fr; }
        .form-grid.cols-3 { grid-template-columns: 1fr 1fr 1fr; }
        .form-grid.cols-4 { grid-template-columns: 1fr 1fr 1fr 1fr; }

        /* Placeholder variants */
        .placeholder {
            padding: 12px 16px;
            border-radius: var(--fp-radius, 6px);
            font-size: 0.875rem;
            line-height: 1.5;
        }
        .placeholder.info {
            background: var(--fp-info-bg, #eff6ff);
            border: 1px solid var(--fp-info-border, #bfdbfe);
            color: var(--fp-info-text, #1e40af);
        }
        .placeholder.warning {
            background: var(--fp-warning-bg, #fffbeb);
            border: 1px solid var(--fp-warning-border, #fde68a);
            color: var(--fp-warning-text, #92400e);
        }
        .placeholder.success {
            background: var(--fp-success-bg, #f0fdf4);
            border: 1px solid var(--fp-success-border, #bbf7d0);
            color: var(--fp-success-text, #166534);
        }
        .placeholder.danger {
            background: var(--fp-error-bg, #fef2f2);
            border: 1px solid var(--fp-error-border, #fecaca);
            color: var(--fp-error-text, #991b1b);
        }

        /* Password toggle */
        .password-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .password-wrapper input {
            padding-inline-end: 40px;
        }
        .password-toggle {
            position: absolute;
            inset-inline-end: 8px;
            background: none;
            border: none;
            cursor: pointer;
            padding: 4px;
            color: var(--fp-muted-color, #94a3b8);
            font-size: 1rem;
            line-height: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .password-toggle:hover {
            color: var(--fp-text-color, #1e293b);
        }

        /* Currency */
        .currency-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .currency-prefix {
            position: absolute;
            inset-inline-start: 12px;
            font-size: 0.875rem;
            color: var(--fp-muted-color, #94a3b8);
            pointer-events: none;
        }
        .currency-wrapper input {
            padding-inline-start: 28px;
        }

        /* Slug */
        .slug-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .slug-wrapper input {
            flex: 1;
        }
        .slug-auto-btn {
            padding: 8px 12px;
            background: var(--fp-card-bg, #fff);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
            cursor: pointer;
            font-size: 0.8rem;
            color: var(--fp-muted-color, #94a3b8);
            white-space: nowrap;
        }
        .slug-auto-btn:hover {
            border-color: var(--fp-primary-color, #3b82f6);
            color: var(--fp-primary-color, #3b82f6);
        }
        .form-error {
            grid-column: 1 / -1;
            padding: var(--fp-spacing-md, 16px);
            margin-block-end: var(--fp-spacing-md, 16px);
            background: var(--fp-error-bg, #fef2f2);
            border: 1px solid var(--fp-error-border, #fecaca);
            border-radius: var(--fp-radius, 6px);
            color: var(--fp-error-text, #991b1b);
            font-size: var(--fp-font-size-base, 0.875rem);
        }
    `, ci];
Se([
  p({ type: Object })
], ae.prototype, "schema", 2);
Se([
  p({ type: Object })
], ae.prototype, "data", 2);
Se([
  p({ type: Boolean })
], ae.prototype, "readonly", 2);
Se([
  p({ attribute: !1 })
], ae.prototype, "rendererPlugins", 2);
Se([
  c()
], ae.prototype, "_activeTabs", 2);
Se([
  c()
], ae.prototype, "_errors", 2);
Se([
  c()
], ae.prototype, "_generalError", 2);
Se([
  c()
], ae.prototype, "_dirtyFields", 2);
Se([
  c()
], ae.prototype, "_dirty", 2);
ae = Se([
  k("fp-form-renderer")
], ae);
var Uo = Object.defineProperty, Lo = Object.getOwnPropertyDescriptor, tt = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Lo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Uo(t, r, s), s;
};
let Re = class extends x {
  constructor() {
    super(...arguments), this.toastId = "", this.type = "info", this.title = "", this.message = "", this.duration = 5e3, this.announce = !0, this._timer = null;
  }
  connectedCallback() {
    super.connectedCallback(), this.classList.add(this.type), this.duration > 0 && (this._timer = setTimeout(() => this._dismiss(), this.duration));
  }
  disconnectedCallback() {
    super.disconnectedCallback(), this._timer && clearTimeout(this._timer);
  }
  _dismiss() {
    this.dispatchEvent(new CustomEvent("dismiss", { detail: { id: this.toastId } }));
  }
  render() {
    return n`
            <div part="header" class="header">
                <div role=${C(this.announce ? this.type === "error" ? "alert" : "status" : void 0)}>
                    <div part="title" class="title">${this.title}</div>
                    ${this.message ? n`<div part="message" class="message">${this.message}</div>` : ""}
                </div>
                <button type="button" part="dismiss" class="close" aria-label=${$("notifications.dismiss")} @click=${this._dismiss}>&times;</button>
            </div>
        `;
  }
};
Re.styles = w`
        :host {
            display: block;
            padding: 12px 16px;
            border-radius: var(--fp-radius, 6px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 8px;
            animation: slideIn 0.2s ease-out;
            max-width: 400px;
        }
        :host(.success) { background: var(--fp-success-bg, #dcfce7); color: var(--fp-success-text, #166534); border-inline-start: 4px solid var(--fp-success-color, #22c55e); }
        :host(.error) { background: var(--fp-error-bg, #fef2f2); color: var(--fp-error-text, #991b1b); border-inline-start: 4px solid var(--fp-error-color, #ef4444); }
        :host(.warning) { background: var(--fp-warning-bg, #fffbeb); color: var(--fp-warning-text, #92400e); border-inline-start: 4px solid var(--fp-warning-color, #f59e0b); }
        :host(.info) { background: var(--fp-info-bg, #eff6ff); color: var(--fp-info-text, #1e40af); border-inline-start: 4px solid var(--fp-info-color, #3b82f6); }
        .header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 8px;
        }
        .title { font-weight: 600; font-size: 0.875rem; }
        .message { font-size: 0.8rem; margin-top: 4px; opacity: 0.9; }
        .close {
            background: none; border: none; cursor: pointer;
            font-size: 1rem; padding: 0; line-height: 1;
            opacity: 0.6; color: inherit;
        }
        .close:hover { opacity: 1; }
        .close:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }
        :host(:dir(rtl)) { animation-name: slideInRtl; }
        @keyframes slideInRtl {
            from { transform: translateX(-100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @media (prefers-reduced-motion: reduce) { :host { animation: none; } }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
tt([
  p({ type: String })
], Re.prototype, "toastId", 2);
tt([
  p({ type: String })
], Re.prototype, "type", 2);
tt([
  p({ type: String })
], Re.prototype, "title", 2);
tt([
  p({ type: String })
], Re.prototype, "message", 2);
tt([
  p({ type: Number })
], Re.prototype, "duration", 2);
tt([
  p({ attribute: !1 })
], Re.prototype, "announce", 2);
Re = tt([
  k("fp-toast")
], Re);
var Mo = Object.defineProperty, jo = Object.getOwnPropertyDescriptor, bt = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? jo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Mo(t, r, s), s;
};
let je = class extends x {
  constructor() {
    super(...arguments), this.unreadCount = 0, this._toasts = [], this._showDropdown = !1, this._notifications = [], this._loading = !1, this._idCounter = 0, this._unsubscribe = null, this._pollTimer = null, this._apiPrefix = "/admin", this._sse = null;
  }
  async connectedCallback() {
    super.connectedCallback(), await this._loadPanelConfig(), this.isConnected && (this._unsubscribe = O.onNotify((e, t, r, i) => {
      this._showToast(e, t, r, i);
    }), window.Panelume = { ...window.Panelume, notify: O }, this._sse = new hi(
      `${this._apiPrefix}/api/sse/notifications`,
      () => this._canReconnectNotifications()
    ), this._sse.on("notification.new", ({ data: e }) => {
      const t = e.type === "error" ? "error" : e.type === "warning" ? "warning" : e.type === "success" ? "success" : "info";
      O[t].call(O, e.title, e.body || "");
    }), this._sse.connect(), this._pollUnreadCount(), this._pollTimer = setInterval(() => this._pollUnreadCount(), 3e4));
  }
  disconnectedCallback() {
    var e, t;
    super.disconnectedCallback(), (e = this._unsubscribe) == null || e.call(this), this._pollTimer && (clearInterval(this._pollTimer), this._pollTimer = null), (t = this._sse) == null || t.disconnect(), this._sse = null;
  }
  _showToast(e, t, r, i) {
    const o = { id: `toast-${++this._idCounter}`, type: e, title: t, message: r, duration: i };
    this._toasts = [...this._toasts, o], this._toasts.length > 5 && (this._toasts = this._toasts.slice(-5));
  }
  _dismissToast(e) {
    this._toasts = this._toasts.filter((t) => t.id !== e);
  }
  async _canReconnectNotifications() {
    const e = await fetch(`${this._apiPrefix}/api/notifications/unread-count`, {
      headers: { Accept: "application/json" },
      signal: AbortSignal.timeout(3e3)
    });
    return e.status !== 401 && e.status !== 403;
  }
  async _pollUnreadCount() {
    try {
      const t = await (await fetch(`${this._apiPrefix}/api/notifications/unread-count`)).json();
      this.unreadCount = t.count ?? 0;
    } catch {
    }
  }
  async _loadPanelConfig() {
    var t;
    this._apiPrefix = Ut();
    const e = document.getElementById("app-shell");
    if ((t = e == null ? void 0 : e.panelConfig) != null && t.prefix) {
      this._apiPrefix = Ut();
      return;
    }
    try {
      const r = await fetch(Qi(), { credentials: "include" });
      if (!r.ok) return;
      const i = await r.json();
      i != null && i.prefix && typeof i.prefix == "string" && (this._apiPrefix = i.prefix.startsWith("/") ? i.prefix : `/${i.prefix}`);
    } catch {
    }
  }
  show(e, t, r, i) {
    this._showToast(e, t, r, i);
  }
  _toggleDropdown() {
    this._showDropdown ? this._showDropdown = !1 : this._openDropdown();
  }
  async _openDropdown() {
    this._loading = !0, this._showDropdown = !0, this._notifications = [];
    try {
      const t = await (await fetch(`${this._apiPrefix}/api/notifications?per_page=20`)).json();
      this._notifications = t.notifications ?? [];
    } catch {
      this._notifications = [];
    } finally {
      this._loading = !1;
    }
  }
  async _markRead(e) {
    try {
      await fetch(`${this._apiPrefix}/api/notifications/${e}/read`, { method: "POST" }), this._notifications = this._notifications.map(
        (t) => t.id === e ? { ...t, read_at: (/* @__PURE__ */ new Date()).toISOString() } : t
      ), this.unreadCount = Math.max(0, this.unreadCount - 1);
    } catch {
    }
  }
  async _markAllRead() {
    try {
      await fetch(`${this._apiPrefix}/api/notifications/read-all`, { method: "POST" }), this._notifications = this._notifications.map((e) => ({ ...e, read_at: (/* @__PURE__ */ new Date()).toISOString() })), this.unreadCount = 0;
    } catch {
    }
  }
  _handleNotificationClick(e) {
    e.read_at || this._markRead(e.id);
  }
  _formatTime(e) {
    const t = new Date(e), i = (/* @__PURE__ */ new Date()).getTime() - t.getTime(), s = Math.floor(i / 6e4);
    if (s < 1) return "Az önce";
    if (s < 60) return `${s} dk önce`;
    const o = Math.floor(s / 60);
    if (o < 24) return `${o} sa önce`;
    const a = Math.floor(o / 24);
    return a < 7 ? `${a} gün önce` : t.toLocaleDateString("tr-TR", { day: "numeric", month: "short" });
  }
  render() {
    const e = (t) => {
      switch (t) {
        case "error":
          return "error";
        case "warning":
          return "warning";
        case "success":
          return "success";
        default:
          return "info";
      }
    };
    return n`
      <div class="sr-only" role="status" aria-live="polite" aria-atomic="false" aria-relevant="additions">
        ${nt(this._toasts.filter((t) => t.type !== "error"), (t) => t.id, (t) => n`
          <div>${t.title} ${t.message ?? ""}</div>
        `)}
      </div>
      <div class="sr-only" role="alert" aria-live="assertive" aria-atomic="false" aria-relevant="additions">
        ${nt(this._toasts.filter((t) => t.type === "error"), (t) => t.id, (t) => n`
          <div>${t.title} ${t.message ?? ""}</div>
        `)}
      </div>
      <button type="button" part="toggle" class="badge-container" @click=${this._toggleDropdown}
        aria-label=${$("notifications.unread", { count: this.unreadCount })}
        aria-controls="fp-notification-list" aria-expanded=${this._showDropdown}
        ?hidden=${this.unreadCount === 0 && !this._showDropdown}>
        <span part="badge" class="badge">${this.unreadCount > 99 ? "99+" : this.unreadCount}</span>
      </button>

      <div part="panel" class="dropdown" id="fp-notification-list" role="region" aria-labelledby="fp-notification-title"
          ?hidden=${!this._showDropdown}>
        <div part="header" class="dropdown-header">
          <span id="fp-notification-title">${$("notifications.title")}</span>
          ${this.unreadCount > 0 ? n`
            <button type="button" @click=${this._markAllRead}>${$("notifications.mark_all_read")}</button>
          ` : m}
        </div>
        <div part="list" class="dropdown-list">
          ${this._loading ? n`
            <div part="empty" class="empty-state" role="status">${$("notifications.loading")}</div>
          ` : this._notifications.length === 0 ? n`
            <div part="empty" class="empty-state">${$("notifications.empty")}</div>
          ` : this._notifications.map((t) => n`
            <button type="button"
              part="item" class="notification-item ${t.read_at ? "" : "unread"}"
              @click=${() => this._handleNotificationClick(t)}
            >
              <span aria-hidden="true" part="indicator" class="dot ${e(t.type)}"></span>
              <span part="item-content" class="notification-content">
                <span part="item-title" class="notification-title">${t.title}</span>
                ${t.body ? n`<span part="item-body" class="notification-body">${t.body}</span>` : m}
                <span part="item-time" class="notification-time">${this._formatTime(t.created_at)}</span>
              </span>
            </button>
          `)}
        </div>
      </div>

      <div part="toasts" class="toast-container">
        ${nt(
      this._toasts,
      (t) => t.id,
      (t) => n`
            <fp-toast exportparts="header:toast-header, title:toast-title, message:toast-message, dismiss:toast-dismiss"
              .announce=${!1}
              toast-id=${t.id}
              type=${t.type}
              title=${t.title}
              message=${t.message ?? ""}
              duration=${t.duration ?? (t.type === "error" ? 0 : 5e3)}
              @dismiss=${(r) => this._dismissToast(r.detail.id)}
            ></fp-toast>
          `
    )}
      </div>
      <slot></slot>
    `;
  }
};
je.styles = w`
    :host {
      position: fixed;
      bottom: var(--fp-notification-bottom, 20px);
      inset-inline-end: var(--fp-notification-inline-end, var(--fp-notification-right, 20px));
      z-index: 2000;
      display: flex;
      flex-direction: column;
      gap: 8px;
      max-height: 80vh;
      overflow-y: auto;
      pointer-events: none;
    }
    fp-toast, ::slotted(*) {
      pointer-events: auto;
    }

    .sr-only {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip-path: inset(50%);
      white-space: nowrap;
      border: 0;
    }
    .badge-container {
      padding: 0;
      border: 0;
      background: none;
      position: fixed;
      top: var(--fp-badge-top, 12px);
      inset-inline-end: var(--fp-badge-inline-end, var(--fp-badge-right, 12px));
      z-index: 2001;
      pointer-events: auto;
      cursor: pointer;
    }

    .badge {
      display: flex;
      align-items: center;
      justify-content: center;
      min-width: 20px;
      height: 20px;
      padding: 0 6px;
      border-radius: 10px;
      background: var(--fp-error-color, #ef4444);
      color: var(--fp-text-inverse, #fff);
      font-size: 11px;
      font-weight: 700;
      line-height: 1;
      box-shadow: 0 2px 6px rgba(239, 68, 68, 0.4);
      transition: transform 0.15s ease;
    }
    .badge:hover {
      transform: scale(1.1);
    }
    .badge.hidden {
      display: none;
    }

    .dropdown {
      position: fixed;
      top: calc(var(--fp-badge-top, 12px) + 28px);
      inset-inline-end: var(--fp-badge-inline-end, var(--fp-badge-right, 12px));
      width: 360px;
      max-height: 480px;
      background: var(--fp-card-bg, #fff);
      border-radius: 8px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
      border: 1px solid var(--fp-border-color, #e5e7eb);
      overflow: hidden;
      pointer-events: auto;
      z-index: 2001;
      display: flex;
      flex-direction: column;
    }

    .dropdown[hidden] { display: none; }

    .dropdown-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 12px 16px;
      border-bottom: 1px solid var(--fp-border-color, #e5e7eb);
      font-weight: 600;
      font-size: 14px;
      color: var(--fp-text-color, #111827);
    }

    .dropdown-header button {
      background: none;
      border: none;
      color: var(--fp-muted-color, #6b7280);
      font-size: 12px;
      cursor: pointer;
      padding: 4px 8px;
      border-radius: 4px;
    }
    .dropdown-header button:hover {
      background: var(--fp-page-bg, #f3f4f6);
      color: var(--fp-text-color, #111827);
    }

    .dropdown-list {
      overflow-y: auto;
      flex: 1;
    }

    .notification-item {
      width: 100%;
      background: transparent;
      border: 0;
      text-align: start;
      font: inherit;
      display: flex;
      align-items: flex-start;
      gap: 10px;
      padding: 12px 16px;
      border-bottom: 1px solid var(--fp-page-bg, #f3f4f6);
      cursor: pointer;
      transition: background 0.1s;
    }
    .notification-item:hover {
      background: var(--fp-header-bg, #f9fafb);
    }
    .notification-item.unread {
      background: var(--fp-info-bg, #eff6ff);
    }
    .notification-item.unread:hover {
      background: var(--fp-info-border, #dbeafe);
    }

    .dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      flex-shrink: 0;
      margin-top: 5px;
    }
    .dot.success { background: var(--fp-success-color, #22c55e); }
    .dot.error { background: var(--fp-error-color, #ef4444); }
    .dot.warning { background: var(--fp-warning-color, #f59e0b); }
    .dot.info { background: var(--fp-info-color, #3b82f6); }

    .notification-content {
      flex: 1;
      min-width: 0;
    }
    .notification-title {
      display: block;
      font-size: 13px;
      font-weight: 500;
      color: var(--fp-text-color, #111827);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .notification-body {
      font-size: 12px;
      color: var(--fp-muted-color, #6b7280);
      margin-top: 2px;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .notification-time {
      display: block;
      font-size: 11px;
      color: var(--fp-muted-color, #9ca3af);
      margin-top: 4px;
    }

    .empty-state {
      padding: 32px 16px;
      text-align: center;
      color: var(--fp-muted-color, #9ca3af);
      font-size: 13px;
    }

    .toast-container {
      display: flex;
      flex-direction: column;
      gap: 8px;
      pointer-events: none;
    }
  `;
bt([
  p({ type: Number })
], je.prototype, "unreadCount", 2);
bt([
  c()
], je.prototype, "_toasts", 2);
bt([
  c()
], je.prototype, "_showDropdown", 2);
bt([
  c()
], je.prototype, "_notifications", 2);
bt([
  c()
], je.prototype, "_loading", 2);
je = bt([
  k("fp-notification-center")
], je);
class qo {
  constructor(t) {
    this._isOnline = navigator.onLine, this._onOnline = () => {
      this._isOnline = !0, this._host.requestUpdate();
    }, this._onOffline = () => {
      this._isOnline = !1, this._host.requestUpdate();
    }, this._host = t, t.addController(this);
  }
  get isOnline() {
    return this._isOnline;
  }
  get isOffline() {
    return !this._isOnline;
  }
  hostConnected() {
    window.addEventListener("online", this._onOnline), window.addEventListener("offline", this._onOffline);
  }
  hostDisconnected() {
    window.removeEventListener("online", this._onOnline), window.removeEventListener("offline", this._onOffline);
  }
}
async function No(e, t) {
  var o;
  const r = ((o = document.querySelector('meta[name="csrf-token"]')) == null ? void 0 : o.getAttribute("content")) ?? "", i = await fetch(
    `${Ut()}/api/global-search?q=${encodeURIComponent(e)}`,
    {
      headers: {
        "X-CSRF-TOKEN": r,
        "X-Requested-With": "XMLHttpRequest",
        Accept: "application/json"
      },
      credentials: "include",
      signal: t
    }
  );
  if (!i.ok)
    throw new Error(`Global search failed (${i.status}).`);
  const s = await i.json();
  return Array.isArray(s == null ? void 0 : s.results) ? s.results : [];
}
var Bo = Object.defineProperty, Vo = Object.getOwnPropertyDescriptor, rt = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Vo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Bo(t, r, s), s;
};
const Ho = 250, Fr = 2;
let Oe = class extends x {
  constructor() {
    super(...arguments), this.open = !1, this._query = "", this._groups = [], this._activeIndex = 0, this._searching = !1, this._error = "", this._debounceTimer = null, this._flatResults = [];
  }
  connectedCallback() {
    super.connectedCallback(), this._onKeyDown = this._onKeyDown.bind(this), document.addEventListener("keydown", this._onKeyDown);
  }
  disconnectedCallback() {
    var e;
    document.removeEventListener("keydown", this._onKeyDown), (e = this._abort) == null || e.abort(), super.disconnectedCallback();
  }
  _onKeyDown(e) {
    this.open && (e.key === "Escape" ? (e.preventDefault(), this._close()) : e.key === "ArrowDown" && this._flatResults.length > 0 ? (e.preventDefault(), this._activeIndex = (this._activeIndex + 1) % this._flatResults.length) : e.key === "ArrowUp" && this._flatResults.length > 0 ? (e.preventDefault(), this._activeIndex = (this._activeIndex - 1 + this._flatResults.length) % this._flatResults.length) : e.key === "Enter" && this._flatResults[this._activeIndex] && (e.preventDefault(), this._navigate(this._flatResults[this._activeIndex])));
  }
  _close() {
    this.open = !1, this.dispatchEvent(new CustomEvent("fp-command-palette-closed", { bubbles: !0, composed: !0 }));
  }
  /** Close first, then navigate — anchors can be unmounted mid-dispatch. */
  _navigate(e) {
    this._close(), window.location.assign(e.url);
  }
  _onQueryInput(e) {
    this._query = e.target.value, this._debounceTimer && clearTimeout(this._debounceTimer), this._debounceTimer = setTimeout(() => this._runSearch(), Ho);
  }
  async _runSearch() {
    var r;
    const e = this._query.trim();
    if ((r = this._abort) == null || r.abort(), e.length < Fr) {
      this._groups = [], this._flatResults = [], this._activeIndex = 0;
      return;
    }
    this._searching = !0, this._abort = new AbortController();
    const t = this._abort.signal;
    try {
      const i = await No(e, t);
      this._groups = i, this._flatResults = i.flatMap((s) => s.results), this._activeIndex = this._flatResults.length > 0 ? 0 : -1;
    } catch (i) {
      (i == null ? void 0 : i.name) !== "AbortError" && (this._error = (i == null ? void 0 : i.message) ?? "Search failed.");
    } finally {
      t.aborted || (this._searching = !1);
    }
  }
  render() {
    return this.open ? n`
            <div class="overlay" data-fp-command-palette @click=${this._close}>
                <div class="panel" @click=${(e) => e.stopPropagation()}>
                    <input
                        type="search"
                        data-fp-command-palette-input
                        placeholder=${$("search.placeholder")}
                        .value=${this._query}
                        @input=${this._onQueryInput}
                        autofocus>
                    ${this._error ? n`<div class="error" role="alert">${this._error}</div>` : ""}
                    <div class="results">
                        ${this._searching ? n`<div class="status">${$("search.searching")}</div>` : ""}
                        ${!this._searching && this._query.trim().length >= Fr && this._flatResults.length === 0 ? n`<div class="status">${$("search.no_results")}</div>` : ""}
                        ${this._groups.map((e) => this._renderGroup(e))}
                    </div>
                    <div class="hint">
                        <span><kbd>↑</kbd><kbd>↓</kbd> navigate</span>
                        <span><kbd>↵</kbd> open</span>
                        <span><kbd>esc</kbd> close</span>
                    </div>
                </div>
            </div>
        ` : m;
  }
  _renderGroup(e) {
    return n`
            <div data-fp-command-palette-group>
                <div class="group-label">${e.label}</div>
                ${e.results.map((t) => {
      const r = this._flatResults.indexOf(t), i = Object.entries(t.details ?? {}), s = t.actions ?? [];
      return n`
                        <div class="result-row">
                            <a class="result" data-fp-command-palette-result
                                href=${t.url}
                                ?data-active=${r === this._activeIndex}
                                @click=${(o) => {
        o.preventDefault(), this._navigate(t);
      }}
                                @mouseenter=${() => {
        this._activeIndex = r;
      }}>
                                <span class="title">${t.title}</span>
                                ${i.length > 0 ? n`
                                    <span class="details">${i.map(([, o]) => n`<span>${o}</span>`)}</span>
                                ` : m}
                            </a>
                            ${s.length > 0 ? n`
                                <div class="result-actions" data-fp-command-palette-actions>
                                    ${s.map((o) => n`
                                        <button type="button"
                                            data-fp-command-palette-action=${o.name}
                                            title=${o.label}
                                            @click=${(a) => {
        a.preventDefault(), a.stopPropagation(), this._runAction(t, o);
      }}>
                                            ${o.label}
                                        </button>
                                    `)}
                                </div>
                            ` : m}
                        </div>
                    `;
    })}
            </div>
        `;
  }
  /** Phase 17 — navigate or copy from a result action. */
  async _runAction(e, t) {
    if (t.url) {
      this._close(), window.location.assign(t.url);
      return;
    }
    if (t.copy)
      try {
        await navigator.clipboard.writeText(t.copy);
      } catch {
      }
  }
};
Oe.styles = w`
        :host { display: contents; }
        .overlay { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); z-index: 1200; display: flex; align-items: flex-start; justify-content: center; padding: 10vh 16px 0; }
        .panel { width: 100%; max-width: 560px; background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: var(--fp-radius, 8px); box-shadow: var(--fp-shadow-md, 0 12px 32px rgba(0,0,0,0.18)); overflow: hidden; font-family: var(--fp-font-family, system-ui, sans-serif); color: var(--fp-text-color, #1e293b); }
        .panel input { width: 100%; box-sizing: border-box; padding: 14px 16px; border: none; outline: none; font-size: 1rem; font-family: inherit; background: var(--fp-card-bg, #fff); color: var(--fp-text-color, #1e293b); border-bottom: 1px solid var(--fp-border-color, #e2e8f0); }
        .results { max-height: 50vh; overflow-y: auto; }
        .group-label { padding: 8px 16px 2px; font-size: 0.72rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--fp-muted-color, #94a3b8); }
        a.result { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; padding: 9px 16px; text-decoration: none; color: var(--fp-text-color, #1e293b); border-left: 3px solid transparent; }
        a.result .title { font-size: 0.9rem; }
        a.result .details { font-size: 0.75rem; color: var(--fp-muted-color, #94a3b8); }
        a.result[data-active] { background: var(--fp-header-bg, #f1f5f9); border-left-color: var(--fp-primary-color, #3b82f6); }
        .result-row { display: flex; align-items: center; gap: 8px; }
        .result-row a.result { flex: 1; min-width: 0; }
        .result-actions { display: flex; gap: 4px; padding-right: 10px; flex-shrink: 0; }
        .result-actions button {
            padding: 2px 8px;
            font-size: 0.7rem;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 4px;
            background: var(--fp-card-bg, #fff);
            color: var(--fp-muted-color, #64748b);
            cursor: pointer;
        }
        .result-actions button:hover { color: var(--fp-primary-color, #3b82f6); border-color: var(--fp-primary-color, #3b82f6); }
        .status { padding: 14px 16px; font-size: 0.85rem; color: var(--fp-muted-color, #94a3b8); }
        .error { padding: 10px 16px; font-size: 0.8rem; color: var(--fp-error-color, #ef4444); }
        .hint { padding: 8px 16px; border-top: 1px solid var(--fp-border-color, #e2e8f0); font-size: 0.7rem; color: var(--fp-muted-color, #94a3b8); display: flex; gap: 14px; }
        kbd { background: var(--fp-header-bg, #f1f5f9); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 3px; padding: 0 4px; font-size: 0.65rem; }
    `;
rt([
  p({ type: Boolean })
], Oe.prototype, "open", 2);
rt([
  c()
], Oe.prototype, "_query", 2);
rt([
  c()
], Oe.prototype, "_groups", 2);
rt([
  c()
], Oe.prototype, "_activeIndex", 2);
rt([
  c()
], Oe.prototype, "_searching", 2);
rt([
  c()
], Oe.prototype, "_error", 2);
Oe = rt([
  k("fp-command-palette")
], Oe);
var Wo = Object.defineProperty, Ko = Object.getOwnPropertyDescriptor, D = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Ko(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Wo(t, r, s), s;
};
let z = class extends x {
  constructor() {
    super(...arguments), this.offline = new qo(this), this.navItems = [], this.pageTitle = "Dashboard", this.availableLocales = { en: "English" }, this.panelConfig = null, this.currentLocale = "en", this.density = "comfortable", this._darkMode = localStorage.getItem("fp-dark-mode") === "true", this._searchQuery = "", this._searchResults = [], this._searching = !1, this._showSearch = !1, this._searchTimeout = null, this._searchBlurred = !1, this._theme = localStorage.getItem("fp-theme") || "default", this._showLocaleMenu = !1, this._activeLocale = "en", this._accessError = null, this._signInAvailable = !0, this._paletteOpen = !1, this._onGlobalKeyDown = (e) => {
      (e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k" && (e.preventDefault(), this._paletteOpen = !this._paletteOpen);
    }, this._onExternalLocaleChange = (e) => {
      this._activeLocale = e.detail.locale;
    }, this._onAccessProblem = (e) => {
      var i, s, o;
      const t = (i = e.detail) == null ? void 0 : i.error;
      if ((t == null ? void 0 : t.code) !== "FP_AUTHENTICATION_REQUIRED" && (t == null ? void 0 : t.code) !== "FP_PANEL_ACCESS_DENIED") return;
      const r = ((s = e.detail) == null ? void 0 : s.signInAvailable) !== !1;
      ((o = this._accessError) == null ? void 0 : o.code) === t.code && this._signInAvailable === r || (this._accessError = t, this._signInAvailable = r);
    };
  }
  connectedCallback() {
    super.connectedCallback(), this._applyTheme(), this._applyColorTheme(), this._activeLocale = this.currentLocale || as(), Object.keys(this.availableLocales).length > 0 && ns({
      availableLocales: this.availableLocales,
      serverLocale: this.currentLocale || void 0
    }), document.addEventListener("locale-changed", this._onExternalLocaleChange), this.addEventListener("fp-access-problem", this._onAccessProblem), document.addEventListener("keydown", this._onGlobalKeyDown);
  }
  disconnectedCallback() {
    super.disconnectedCallback(), document.removeEventListener("locale-changed", this._onExternalLocaleChange), this.removeEventListener("fp-access-problem", this._onAccessProblem), document.removeEventListener("keydown", this._onGlobalKeyDown);
  }
  updated(e) {
    super.updated(e), (e.has("density") || !this.style.getPropertyValue("--fp-density-pad-y")) && this._applyDensityTokens();
  }
  _applyDensityTokens() {
    const t = this.density === "compact" ? {
      "--fp-density-pad-y": "4px",
      "--fp-density-pad-x": "8px",
      "--fp-density-row-h": "32px",
      "--fp-density-gap": "8px",
      "--fp-density-font": "0.8125rem"
    } : {
      "--fp-density-pad-y": "8px",
      "--fp-density-pad-x": "12px",
      "--fp-density-row-h": "40px",
      "--fp-density-gap": "12px",
      "--fp-density-font": "0.875rem"
    };
    for (const [r, i] of Object.entries(t))
      this.style.setProperty(r, i);
  }
  _applyColorTheme() {
    const e = document.documentElement;
    e.classList.remove("theme-default", "theme-emerald", "theme-violet", "theme-amber"), this._theme !== "default" && e.classList.add(`theme-${this._theme}`);
  }
  _toggleDark() {
    this._darkMode = !this._darkMode, localStorage.setItem("fp-dark-mode", String(this._darkMode)), this._applyTheme(), this.dispatchEvent(new CustomEvent("theme-toggle", { detail: { dark: this._darkMode } }));
  }
  _applyTheme() {
    document.documentElement.classList.toggle("dark", this._darkMode);
  }
  _onSearchInput(e) {
    const t = e.target;
    if (this._searchQuery = t.value, this._showSearch = this._searchQuery.length >= 2, this._searchBlurred = !1, this._searchTimeout && clearTimeout(this._searchTimeout), this._searchQuery.length < 2) {
      this._searchResults = [];
      return;
    }
    this._searchTimeout = window.setTimeout(() => {
      this._searchBlurred || this._doSearch();
    }, 300);
  }
  _onSearchBlur() {
    this._searchBlurred = !0, setTimeout(() => this._closeSearch(), 200);
  }
  get _prefix() {
    var e;
    return ((e = this.panelConfig) == null ? void 0 : e.prefix) || "admin";
  }
  async _doSearch() {
    this._searching = !0;
    try {
      const t = await (await fetch(`/${this._prefix}/api/search?q=${encodeURIComponent(this._searchQuery)}`)).json();
      this._searchResults = t.results || [];
    } catch {
      this._searchResults = [];
    }
    this._searching = !1;
  }
  _closeSearch() {
    this._showSearch = !1, this._searchQuery = "", this._searchResults = [];
  }
  _groupedNav() {
    const e = /* @__PURE__ */ new Map();
    for (const t of this.navItems) {
      const r = t.group || null;
      e.has(r) || e.set(r, []), e.get(r).push(t);
    }
    return e;
  }
  _toggleLocaleMenu(e) {
    if (e.stopPropagation(), this._showLocaleMenu = !this._showLocaleMenu, this._showLocaleMenu) {
      const t = (r) => {
        r.target.closest(".locale-dropdown") || (this._showLocaleMenu = !1, document.removeEventListener("click", t));
      };
      setTimeout(() => document.addEventListener("click", t), 0);
    }
  }
  async _switchLocale(e) {
    this._showLocaleMenu = !1, e !== this._activeLocale && (await ir(e), Zr(e), this._activeLocale = e, this.dispatchEvent(new CustomEvent("locale-changed", {
      detail: { locale: e },
      bubbles: !0,
      composed: !0
    })));
  }
  render() {
    var i, s, o, a, l;
    if (this._accessError)
      return n`
                <fp-access-state
                    variant="full-page"
                    .error=${this._accessError}
                    .signInAvailable=${this._signInAvailable}
                ></fp-access-state>
            `;
    const e = this._groupedNav(), t = Object.entries(this.availableLocales || {}), r = ((i = this.availableLocales) == null ? void 0 : i[this._activeLocale]) || this._activeLocale;
    return n`
            ${this.offline.isOffline ? n`<div part="offline-banner" class="offline-banner">${$("offline.banner")}</div>` : ""}
            <div part="sidebar" class="sidebar">
                <div part="brand" class="sidebar-header"><slot name="brand">${(o = (s = this.panelConfig) == null ? void 0 : s.branding) != null && o.logo ? n`<img src="${this.panelConfig.branding.logo}" alt="Logo" part="logo" class="sidebar-logo">` : n`${((l = (a = this.panelConfig) == null ? void 0 : a.branding) == null ? void 0 : l.title) || "Panelume"}`}</div>
                <nav part="navigation" class="sidebar-nav">
                    ${Array.from(e.entries()).map(([d, h]) => n`
                        ${d ? n`<div part="navigation-group" class="nav-group-label">${d}</div>` : ""}
                        ${h.map((f) => n`
                            <a part="navigation-link" class="nav-item" href=${f.url}>${f.label}</a>
                        `)}
                    `)}
                </nav>
            </div>
            <div part="main" class="main">
                <div part="topbar" class="topbar">
                    <span part="title" class="topbar-title">${this.pageTitle}</span>
                    <div part="search" class="search-wrap">
                        <input part="search-input" class="search-input" type="search" placeholder="${$("table.search")}"
                            .value=${this._searchQuery} @input=${this._onSearchInput}
                            @blur=${this._onSearchBlur}
                            @focus=${() => {
      this._searchQuery.length >= 2 && (this._showSearch = !0);
    }}>
                        ${this._showSearch ? n`
                            <div part="search-results" class="search-results">
                                ${this._searchResults.length === 0 ? n`<div class="search-empty">${this._searching ? $("search.searching") : $("search.no_results")}</div>` : this._searchResults.map((d) => n`
                                        <a part="search-result" class="search-result-item" href=${d.url}>
                                            <div>${d.label}</div>
                                            <div class="search-result-resource">${d.resourceLabel}</div>
                                        </a>
                                    `)}
                            </div>
                        ` : ""}
                    </div>
                    <div part="topbar-actions" class="topbar-actions">
                        <slot name="topbar-actions"></slot>
                        <fp-theme-selector @theme-changed=${(d) => {
      this._theme = d.detail.theme, this._applyColorTheme();
    }}></fp-theme-selector>
                        <div class="locale-dropdown">
                            <button part="topbar-button" class="icon-btn" @click=${this._toggleLocaleMenu} title=${$("locale.switcher_label")}>
                                <span class="locale-btn-icon">🌐</span>
                                <span class="locale-btn-text">${r}</span>
                            </button>
                            ${this._showLocaleMenu ? n`
                                <div part="locale-menu" class="locale-menu">
                                    ${t.map(([d, h]) => n`
                                        <button class="locale-option ${d === this._activeLocale ? "active" : ""}"
                                            @click=${() => this._switchLocale(d)}>
                                            ${h}
                                        </button>
                                    `)}
                                </div>
                            ` : ""}
                        </div>
                        <button part="topbar-button" class="icon-btn" @click=${this._toggleDark}>
                            ${this._darkMode ? $("theme.light") : $("theme.dark")}
                        </button>
                    </div>
                </div>
                <div part="content" class="content">
                    <slot></slot>
                </div>
            </div>
            <fp-command-palette
                .open=${this._paletteOpen}
                @fp-command-palette-closed=${() => {
      this._paletteOpen = !1;
    }}
            ></fp-command-palette>
        `;
  }
};
z.styles = w`
        :host {
            display: flex;
            min-height: 100vh;
            font-family: var(--fp-font-family, system-ui, sans-serif);
            background: var(--fp-page-bg, #f1f5f9);
            /* Comfortable defaults (B2) */
            --fp-density-pad-y: 8px;
            --fp-density-pad-x: 12px;
            --fp-density-row-h: 40px;
            --fp-density-gap: 12px;
            --fp-density-font: 0.875rem;
        }
        :host([density='compact']) {
            --fp-density-pad-y: 4px;
            --fp-density-pad-x: 8px;
            --fp-density-row-h: 32px;
            --fp-density-gap: 8px;
            --fp-density-font: 0.8125rem;
        }
        :host([density='comfortable']) {
            --fp-density-pad-y: 8px;
            --fp-density-pad-x: 12px;
            --fp-density-row-h: 40px;
            --fp-density-gap: 12px;
            --fp-density-font: 0.875rem;
        }
        .sidebar {
            width: var(--fp-sidebar-width, 260px);
            background: var(--fp-sidebar-bg, #1e293b);
            color: var(--fp-sidebar-text, #e2e8f0);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .sidebar-header {
            padding: 20px;
            font-weight: 700;
            font-size: 1.125rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            color: var(--fp-sidebar-active-text, #fff);
        }
        .sidebar-logo {
            max-height: 32px;
            vertical-align: middle;
        }
        .sidebar-nav {
            flex: 1;
            padding: 12px 0;
            overflow-y: auto;
        }
        .nav-group-label {
            padding: 8px 20px 4px;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            opacity: 0.5;
        }
        .nav-item {
            display: block;
            padding: 8px 20px;
            color: var(--fp-sidebar-text, #e2e8f0);
            text-decoration: none;
            font-size: 0.875rem;
            transition: background 0.15s;
            cursor: pointer;
        }
        .nav-item:hover {
            background: rgba(255,255,255,0.08);
        }
        .nav-item.active {
            background: var(--fp-primary-color, #3b82f6);
            color: var(--fp-sidebar-active-text, #fff);
        }
        .main {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .topbar {
            height: var(--fp-topbar-height, 56px);
            background: var(--fp-topbar-bg, #fff);
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
            display: flex;
            align-items: center;
            padding: 0 24px;
            gap: 16px;
        }
        .topbar-title {
            font-weight: 600;
            font-size: 1rem;
            color: var(--fp-text-color, #1e293b);
        }
        .content {
            flex: 1;
            padding: 24px;
            overflow-y: auto;
        }
        .search-wrap { position: relative; margin-inline-start: 16px; flex: 1; max-width: 320px; }
        .search-input {
            width: 100%; padding: 6px 12px; border: 1px solid var(--fp-border-color,#e2e8f0);
            border-radius: 6px; font-size: 0.8rem; background: var(--fp-card-bg,#fff);
            color: var(--fp-text-color,#1e293b); outline: none; box-sizing: border-box;
        }
        .search-input:focus { border-color: var(--fp-primary-color,#3b82f6); }
        .search-results {
            position: absolute; top: 100%; inset-inline: 0; margin-top: 4px;
            background: var(--fp-card-bg,#fff); border: 1px solid var(--fp-border-color,#e2e8f0);
            border-radius: 6px; box-shadow: var(--fp-shadow-md,0 4px 6px rgba(0,0,0,0.07));
            max-height: 300px; overflow-y: auto; z-index: 100;
        }
        .search-result-item {
            display: block; padding: 8px 12px; text-decoration: none;
            color: var(--fp-text-color,#1e293b); font-size: 0.8rem;
            border-bottom: 1px solid var(--fp-border-color,#e2e8f0);
        }
        .search-result-item:hover { background: var(--fp-header-bg,#f8fafc); }
        .search-result-item:last-child { border-bottom: none; }
        .search-result-resource { font-size: 0.7rem; color: var(--fp-primary-color,#3b82f6); }
        .search-empty { padding: 12px; text-align: center; color: var(--fp-muted-color,#94a3b8); font-size: 0.8rem; }
        .topbar-actions {
            margin-inline-start: auto;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .icon-btn {
            background: none;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            padding: 6px 10px;
            cursor: pointer;
            font-size: 0.8rem;
            color: var(--fp-text-color, #1e293b);
            display: flex;
            align-items: center;
            gap: 4px;
            transition: background 0.15s;
        }
        .icon-btn:hover {
            background: var(--fp-header-bg, #f8fafc);
        }
        .locale-dropdown {
            position: relative;
        }
        .locale-menu {
            position: absolute;
            top: 100%;
            inset-inline-end: 0;
            margin-top: 4px;
            background: var(--fp-card-bg,#fff);
            border: 1px solid var(--fp-border-color,#e2e8f0);
            border-radius: 6px;
            box-shadow: var(--fp-shadow-md,0 4px 6px rgba(0,0,0,0.07));
            min-width: 140px;
            z-index: 200;
            overflow: hidden;
        }
        .locale-option {
            display: block;
            width: 100%;
            padding: 8px 14px;
            border: none;
            background: none;
            font-size: 0.8rem;
            text-align: left;
            cursor: pointer;
            color: var(--fp-text-color,#1e293b);
            font-family: inherit;
            transition: background 0.1s;
        }
        .locale-option:hover {
            background: var(--fp-header-bg, #f8fafc);
        }
        .locale-option.active {
            font-weight: 600;
            color: var(--fp-primary-color, #3b82f6);
        }
        .offline-banner {
            background: var(--fp-warning-color, #f59e0b);
            color: var(--fp-text-inverse, #fff);
            text-align: center;
            padding: 6px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        /* Locale dropdown icon + text on button */
        .locale-btn-icon {
            font-size: 1rem;
            line-height: 1;
        }
        .locale-btn-text {
            font-size: 0.8rem;
        }
    `;
D([
  p({ type: Array })
], z.prototype, "navItems", 2);
D([
  p({ type: String })
], z.prototype, "pageTitle", 2);
D([
  p({ type: Object })
], z.prototype, "availableLocales", 2);
D([
  p({ type: Object, attribute: "panel-config" })
], z.prototype, "panelConfig", 2);
D([
  p({ type: String })
], z.prototype, "currentLocale", 2);
D([
  p({ type: String, reflect: !0 })
], z.prototype, "density", 2);
D([
  c()
], z.prototype, "_darkMode", 2);
D([
  c()
], z.prototype, "_searchQuery", 2);
D([
  c()
], z.prototype, "_searchResults", 2);
D([
  c()
], z.prototype, "_searching", 2);
D([
  c()
], z.prototype, "_showSearch", 2);
D([
  c()
], z.prototype, "_theme", 2);
D([
  c()
], z.prototype, "_showLocaleMenu", 2);
D([
  c()
], z.prototype, "_activeLocale", 2);
D([
  c()
], z.prototype, "_accessError", 2);
D([
  c()
], z.prototype, "_signInAvailable", 2);
D([
  c()
], z.prototype, "_paletteOpen", 2);
z = D([
  k("fp-app-shell")
], z);
var Go = Object.defineProperty, Jo = Object.getOwnPropertyDescriptor, it = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Jo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Go(t, r, s), s;
};
let Te = class extends x {
  constructor() {
    super(...arguments), this.api = new ne(), this.pluginsUrl = "", this._plugins = [], this._lifecycle = /* @__PURE__ */ new Map(), this._expanded = /* @__PURE__ */ new Set(), this._showConfigFor = null, this._loading = !0;
  }
  connectedCallback() {
    super.connectedCallback(), this.load();
  }
  async load() {
    this._loading = !0, this.requestUpdate();
    const e = await this.api.get(this.pluginsUrl);
    !e.error && e.data && (this._plugins = e.data.plugins || [], await Promise.all(this._plugins.map((t) => this._loadLifecycle(t.name)))), this._loading = !1, this.requestUpdate();
  }
  async _loadLifecycle(e) {
    const t = await this.api.get(`/api/plugins/${e}/lifecycle`);
    if (!t.error && t.data) {
      const r = new Map(this._lifecycle);
      r.set(e, t.data), this._lifecycle = r;
    }
  }
  async _toggle(e) {
    const t = !e.enabled;
    e.enabled = t, this.requestUpdate(), (await this.api.post(`/api/plugins/${e.name}/toggle`, { enabled: t })).error ? (e.enabled = !t, this.requestUpdate(), O.error("Error", "Failed to toggle plugin.")) : O.success(e.name, t ? "Plugin enabled" : "Plugin disabled");
  }
  _toggleExpand(e) {
    const t = new Set(this._expanded);
    t.has(e) ? t.delete(e) : t.add(e), this._expanded = t, this.requestUpdate();
  }
  _openConfig(e) {
    this._showConfigFor = e, this.requestUpdate();
  }
  _onConfigSaved(e) {
    var t;
    this._showConfigFor = null, (t = e.detail) != null && t.plugin && this._loadLifecycle(e.detail.plugin);
  }
  _onConfigCancelled() {
    this._showConfigFor = null, this.requestUpdate();
  }
  render() {
    return this._loading ? n`<div class="loading">Loading plugins...</div>` : n`
      <div class="header">
        <h2>Plugins</h2>
        <div class="count">${this._plugins.length} plugin${this._plugins.length !== 1 ? "s" : ""} registered</div>
      </div>

      ${this._plugins.map((e) => {
      var o;
      const t = this._lifecycle.get(e.name), r = this._expanded.has(e.name), i = ((o = t == null ? void 0 : t.hooks_used) == null ? void 0 : o.length) ?? 0, s = (t == null ? void 0 : t.configurable) ?? e.configurable;
      return n`
          <div class="card">
            <div class="card-main" @click=${() => this._toggleExpand(e.name)}>
              <div class="card-info">
                <div class="card-name-row">
                  <span class="card-name">${e.name}</span>
                  ${s ? n`
                    <span class="badge ${e.has_config ? "badge-config has-config" : "badge-config"}">
                      ${e.has_config ? "Configured" : "Configurable"}
                    </span>
                  ` : m}
                </div>
                <div class="card-desc">${e.description}</div>
                <div class="card-meta">
                  <span class="card-version">v${e.version}</span>
                  ${i > 0 ? n`
                    <span class="badge badge-hook">${i} hook${i !== 1 ? "s" : ""}</span>
                  ` : m}
                </div>
              </div>
              <div class="right-col">
                <span class="expand-icon ${q({ expanded: r })}">&#9660;</span>
                <button class="toggle ${e.enabled ? "on" : "off"}"
                  @click=${(a) => {
        a.stopPropagation(), this._toggle(e);
      }}></button>
              </div>
            </div>

            ${r && t ? n`
              <div class="details">
                <div class="detail-grid">
                  <div class="detail-item">
                    <div class="detail-label">Version</div>
                    <div class="detail-value">${t.version}</div>
                  </div>
                  <div class="detail-item">
                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                      <span style="color:${t.enabled ? "var(--fp-success-color,#22c55e)" : "var(--fp-muted-color,#94a3b8)"}">
                        ${t.enabled ? "Enabled" : "Disabled"}
                      </span>
                    </div>
                  </div>
                  ${t.registered_at ? n`
                    <div class="detail-item">
                      <div class="detail-label">Registered</div>
                      <div class="detail-value">${new Date(t.registered_at).toLocaleString()}</div>
                    </div>
                  ` : m}
                  ${t.updated_at ? n`
                    <div class="detail-item">
                      <div class="detail-label">Last Updated</div>
                      <div class="detail-value">${new Date(t.updated_at).toLocaleString()}</div>
                    </div>
                  ` : m}
                  <div class="detail-item" style="grid-column: 1 / -1;">
                    <div class="detail-label">Configurable</div>
                    <div class="detail-value">${t.configurable ? "Yes" : "No"}</div>
                  </div>
                </div>

                ${t.hooks_used.length > 0 ? n`
                  <div style="margin-bottom:12px;">
                    <div class="detail-label" style="margin-bottom:4px;">Used Hooks</div>
                    <div class="hooks-list">
                      ${t.hooks_used.map((a) => n`<span class="hook-tag">${a}</span>`)}
                    </div>
                  </div>
                ` : m}

                <div class="actions-row">
                  ${t.configurable ? n`
                    <button class="btn btn-primary" @click=${() => this._openConfig(e.name)}>Configure</button>
                  ` : m}
                </div>
              </div>
            ` : r ? n`
              <div class="details">
                <div style="color:var(--fp-muted-color,#94a3b8);font-size:0.85rem;">Loading lifecycle info...</div>
              </div>
            ` : m}
          </div>
        `;
    })}

      <!-- Config modal for the selected plugin -->
      ${this._showConfigFor ? n`
        <fp-plugin-config
          plugin-name=${this._showConfigFor}
          .open=${!0}
          @config-saved=${this._onConfigSaved}
          @config-cancelled=${this._onConfigCancelled}>
        </fp-plugin-config>
      ` : m}
    `;
  }
};
Te.styles = w`
    :host { display: block; padding: 24px; }
    .header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 16px;
    }
    .header h2 {
      margin: 0;
      font-size: 1.1rem;
      font-weight: 600;
      color: var(--fp-text-color, #1e293b);
    }
    .header .count {
      font-size: 0.8rem;
      color: var(--fp-muted-color, #94a3b8);
    }
    .card {
      background: var(--fp-card-bg, #fff);
      border: 1px solid var(--fp-border-color, #e2e8f0);
      border-radius: var(--fp-radius-lg, 8px);
      margin-bottom: 12px;
      transition: box-shadow 0.15s;
    }
    .card:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.06); }
    .card-main {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 16px 20px;
      cursor: pointer;
    }
    .card-info { flex: 1; min-width: 0; }
    .card-name-row {
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .card-name { font-weight: 600; font-size: 0.95rem; color: var(--fp-text-color, #1e293b); }
    .card-desc { font-size: 0.8rem; color: var(--fp-muted-color, #94a3b8); margin-top: 2px; }
    .card-meta {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-top: 6px;
      flex-wrap: wrap;
    }
    .card-version { font-size: 0.7rem; color: var(--fp-border-color, #94a3b8); }
    .badge {
      font-size: 0.7rem;
      padding: 2px 8px;
      border-radius: 10px;
      font-weight: 500;
    }
    .badge-hook {
      background: #e0f2fe;
      color: #0369a1;
    }
    .badge-config {
      background: #fef3c7;
      color: #92400e;
    }
    .badge-config.has-config {
      background: #dbeafe;
      color: #1e40af;
    }
    .badge-route {
      background: #f0fdf4;
      color: #166534;
    }
    .right-col {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-shrink: 0;
    }
    .expand-icon {
      font-size: 0.8rem;
      color: var(--fp-muted-color, #94a3b8);
      transition: transform 0.2s;
    }
    .expand-icon.expanded {
      transform: rotate(180deg);
    }
    .toggle {
      width: 44px; height: 24px; border-radius: 12px; border: none; cursor: pointer;
      transition: background 0.2s; position: relative; flex-shrink: 0;
    }
    .toggle.on { background: var(--fp-success-color, #22c55e); }
    .toggle.off { background: var(--fp-border-color, #e2e8f0); }
    .toggle::after {
      content: ''; position: absolute; top: 2px; width: 20px; height: 20px;
      border-radius: 50%; background: #fff; transition: left 0.2s; box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    }
    .toggle.on::after { left: 22px; }
    .toggle.off::after { left: 2px; }

    /* Expanded detail section */
    .details {
      border-top: 1px solid var(--fp-border-color, #e2e8f0);
      padding: 16px 20px;
      background: var(--fp-bg-hover, #f8fafc);
      border-radius: 0 0 var(--fp-radius-lg, 8px) var(--fp-radius-lg, 8px);
    }
    .detail-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
      margin-bottom: 12px;
    }
    .detail-item {}
    .detail-label {
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--fp-muted-color, #94a3b8);
      margin-bottom: 2px;
    }
    .detail-value {
      font-size: 0.85rem;
      color: var(--fp-text-color, #1e293b);
    }
    .detail-value code {
      font-size: 0.8rem;
      background: #f1f5f9;
      padding: 1px 6px;
      border-radius: 4px;
    }
    .hooks-list {
      display: flex;
      flex-wrap: wrap;
      gap: 4px;
      margin-top: 4px;
    }
    .hook-tag {
      font-size: 0.7rem;
      background: #e0f2fe;
      color: #0369a1;
      padding: 2px 8px;
      border-radius: 10px;
    }
    .actions-row {
      display: flex;
      gap: 8px;
      margin-top: 12px;
    }
    .btn {
      padding: 6px 14px;
      border-radius: var(--fp-radius, 6px);
      font-size: 0.8rem;
      font-weight: 500;
      cursor: pointer;
      border: 1px solid var(--fp-border-color, #e2e8f0);
      background: var(--fp-card-bg, #fff);
      color: var(--fp-text-color, #1e293b);
      transition: background 0.15s;
    }
    .btn:hover { background: var(--fp-bg-hover, #f1f5f9); }
    .btn-primary {
      background: var(--fp-primary-color, #3b82f6);
      border-color: var(--fp-primary-color, #3b82f6);
      color: #fff;
    }
    .btn-primary:hover { background: var(--fp-primary-hover, #2563eb); }
    .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }

    .loading { padding: 40px; text-align: center; color: var(--fp-muted-color, #94a3b8); }
  `;
it([
  p({ type: String, attribute: "plugins-url" })
], Te.prototype, "pluginsUrl", 2);
it([
  c()
], Te.prototype, "_plugins", 2);
it([
  c()
], Te.prototype, "_lifecycle", 2);
it([
  c()
], Te.prototype, "_expanded", 2);
it([
  c()
], Te.prototype, "_showConfigFor", 2);
it([
  c()
], Te.prototype, "_loading", 2);
Te = it([
  k("fp-plugins-manager")
], Te);
var Qo = Object.defineProperty, Xo = Object.getOwnPropertyDescriptor, ue = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Xo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Qo(t, r, s), s;
};
let X = class extends x {
  constructor() {
    super(...arguments), this.rolesUrl = "/api/permissions/roles", this.permissionsUrl = "/api/permissions/list", this._roles = [], this._loading = !0, this._selectedId = null, this._showCreateForm = !1, this._editingRole = null, this._showDeleteConfirm = null, this._formName = "", this._saving = !1, this.api = new ne();
  }
  connectedCallback() {
    super.connectedCallback(), this._loadRoles();
  }
  async _loadRoles() {
    this._loading = !0;
    const e = await this.api.get(this.rolesUrl);
    e != null && e.data && (this._roles = e.data.roles), this._loading = !1;
  }
  _selectRole(e) {
    this._selectedId = e.id, this.dispatchEvent(new CustomEvent("role-selected", {
      detail: { roleId: e.id, role: e },
      bubbles: !0,
      composed: !0
    }));
  }
  async _createRole() {
    if (!this._formName.trim()) return;
    this._saving = !0;
    const e = await this.api.post(this.rolesUrl, { name: this._formName });
    e.data ? (this._roles = [...this._roles, e.data.role], this._showCreateForm = !1, this._formName = "", this._selectedId = e.data.role.id, this.dispatchEvent(new CustomEvent("role-selected", {
      detail: { roleId: e.data.role.id, role: e.data.role },
      bubbles: !0,
      composed: !0
    })), this._showToast("success", "Role created", `"${e.data.role.name}" has been created.`)) : e.error && this._showToast("error", "Failed to create role", e.error.message), this._saving = !1;
  }
  async _updateRole() {
    if (!this._editingRole || !this._formName.trim()) return;
    this._saving = !0;
    const e = await this.api.put(
      `${this.rolesUrl}/${this._editingRole.id}`,
      { name: this._formName }
    );
    e.data ? (this._roles = this._roles.map(
      (t) => t.id === e.data.role.id ? e.data.role : t
    ), this._editingRole = null, this._formName = "", this._showToast("success", "Role updated", `"${e.data.role.name}" has been updated.`)) : e.error && this._showToast("error", "Failed to update role", e.error.message), this._saving = !1;
  }
  async _deleteRole() {
    if (!this._showDeleteConfirm) return;
    this._saving = !0;
    const e = this._showDeleteConfirm.id, t = await this.api.delete(`${this.rolesUrl}/${e}`);
    t.error ? this._showToast("error", "Failed to delete role", t.error.message) : (this._roles = this._roles.filter((r) => r.id !== e), this._selectedId === e && (this._selectedId = null, this.dispatchEvent(new CustomEvent("role-selected", {
      detail: { roleId: null, role: null },
      bubbles: !0,
      composed: !0
    }))), this._showDeleteConfirm = null, this._showToast("success", "Role deleted", "The role has been deleted.")), this._saving = !1;
  }
  _openEdit(e, t) {
    t.stopPropagation(), this._editingRole = e, this._formName = e.name;
  }
  _openDelete(e, t) {
    t.stopPropagation(), this._showDeleteConfirm = e;
  }
  _showToast(e, t, r) {
    this.dispatchEvent(new CustomEvent("fp-toast", {
      detail: { type: e, title: t, message: r },
      bubbles: !0,
      composed: !0
    }));
  }
  render() {
    return n`
            <div class="header">
                <h3>Roles</h3>
            </div>

            ${this._loading ? n`<div class="loading">Loading roles...</div>` : n`
                ${this._roles.length === 0 ? n`
                    <div class="empty">No roles defined yet.</div>
                ` : n`
                    <div class="role-list">
                        ${this._roles.map((e) => {
      var t;
      return n`
                            <div
                                class="role-card ${this._selectedId === e.id ? "selected" : ""}"
                                @click=${() => this._selectRole(e)}
                            >
                                <div class="role-info">
                                    <div class="role-name">${e.name}</div>
                                    <div class="role-meta">
                                        ${(t = e.permissions) != null && t.length ? `${e.permissions.length} permission(s)` : "No permissions assigned"}
                                    </div>
                                </div>
                                <div class="role-actions">
                                    <button class="btn-icon" @click=${(r) => this._openEdit(e, r)}
                                        title="Edit role">&hellip;</button>
                                    <button class="btn-icon danger" @click=${(r) => this._openDelete(e, r)}
                                        title="Delete role">&times;</button>
                                </div>
                            </div>
                        `;
    })}
                    </div>
                `}
            `}

            <button class="btn btn-primary full-width" @click=${() => {
      this._showCreateForm = !0, this._formName = "";
    }}>
                + Add Role
            </button>

            ${this._showCreateForm ? n`
                <div class="overlay" @click=${(e) => {
      e.target === e.currentTarget && (this._showCreateForm = !1);
    }}>
                    <div class="modal" @click=${(e) => e.stopPropagation()}>
                        <h3>Create Role</h3>
                        <div class="form-group">
                            <label for="role-name-input">Role Name</label>
                            <input
                                id="role-name-input"
                                type="text"
                                .value=${this._formName}
                                @input=${(e) => this._formName = e.target.value}
                                @keydown=${(e) => {
      e.key === "Enter" && this._createRole(), e.key === "Escape" && (this._showCreateForm = !1);
    }}
                                placeholder="e.g. Editor"
                                autofocus
                            />
                        </div>
                        <div class="modal-actions">
                            <button class="btn" @click=${() => this._showCreateForm = !1}>Cancel</button>
                            <button class="btn btn-primary" @click=${this._createRole} ?disabled=${this._saving || !this._formName.trim()}>
                                ${this._saving ? "Creating..." : "Create"}
                            </button>
                        </div>
                    </div>
                </div>
            ` : ""}

            ${this._editingRole ? n`
                <div class="overlay" @click=${(e) => {
      e.target === e.currentTarget && (this._editingRole = null);
    }}>
                    <div class="modal" @click=${(e) => e.stopPropagation()}>
                        <h3>Edit Role</h3>
                        <div class="form-group">
                            <label for="edit-role-name-input">Role Name</label>
                            <input
                                id="edit-role-name-input"
                                type="text"
                                .value=${this._formName}
                                @input=${(e) => this._formName = e.target.value}
                                @keydown=${(e) => {
      e.key === "Enter" && this._updateRole(), e.key === "Escape" && (this._editingRole = null);
    }}
                                autofocus
                            />
                        </div>
                        <div class="modal-actions">
                            <button class="btn" @click=${() => this._editingRole = null}>Cancel</button>
                            <button class="btn btn-primary" @click=${this._updateRole} ?disabled=${this._saving || !this._formName.trim()}>
                                ${this._saving ? "Saving..." : "Save"}
                            </button>
                        </div>
                    </div>
                </div>
            ` : ""}

            ${this._showDeleteConfirm ? n`
                <div class="overlay" @click=${(e) => {
      e.target === e.currentTarget && (this._showDeleteConfirm = null);
    }}>
                    <div class="modal" @click=${(e) => e.stopPropagation()}>
                        <h3>Delete Role</h3>
                        <p style="margin:0 0 4px;color:var(--fp-muted-color,#64748b);font-size:0.9rem;">
                            Are you sure you want to delete <strong>${this._showDeleteConfirm.name}</strong>?
                        </p>
                        <p style="margin:0 0 16px;color:var(--fp-muted-color,#94a3b8);font-size:0.8rem;">
                            This action cannot be undone. Users with this role will lose its permissions.
                        </p>
                        <div class="modal-actions">
                            <button class="btn" @click=${() => this._showDeleteConfirm = null}>Cancel</button>
                            <button class="btn btn-danger" @click=${this._deleteRole} ?disabled=${this._saving}>
                                ${this._saving ? "Deleting..." : "Delete"}
                            </button>
                        </div>
                    </div>
                </div>
            ` : ""}
        `;
  }
};
X.styles = w`
        :host {
            display: block;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }
        .header h3 {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 600;
        }
        .role-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .role-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border-radius: var(--fp-radius, 6px);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            background: var(--fp-card-bg, #fff);
            cursor: pointer;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .role-card:hover {
            border-color: var(--fp-primary, #6366f1);
            box-shadow: 0 1px 4px rgba(99, 102, 241, 0.1);
        }
        .role-card.selected {
            border-color: var(--fp-primary, #6366f1);
            background: var(--fp-primary-bg, #eef2ff);
        }
        .role-info {
            flex: 1;
            min-width: 0;
        }
        .role-name {
            font-weight: 500;
            font-size: 0.9rem;
            color: var(--fp-text-color, #1e293b);
        }
        .role-meta {
            font-size: 0.78rem;
            color: var(--fp-muted-color, #94a3b8);
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .role-actions {
            display: flex;
            gap: 4px;
            flex-shrink: 0;
        }
        .btn-icon {
            background: none;
            border: 1px solid transparent;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            color: var(--fp-muted-color, #94a3b8);
            transition: all 0.15s;
        }
        .btn-icon:hover {
            background: var(--fp-hover-bg, #f1f5f9);
            color: var(--fp-text-color, #1e293b);
        }
        .btn-icon.danger:hover {
            background: #fef2f2;
            color: #dc2626;
        }
        .btn {
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            background: var(--fp-card-bg, #fff);
            color: var(--fp-text-color, #1e293b);
            transition: all 0.15s;
        }
        .btn-primary {
            background: var(--fp-primary, #6366f1);
            color: #fff;
            border-color: var(--fp-primary, #6366f1);
        }
        .btn-primary:hover {
            opacity: 0.9;
        }
        .btn-danger {
            background: #dc2626;
            color: #fff;
            border-color: #dc2626;
        }
        .btn-danger:hover {
            opacity: 0.9;
        }
        .btn-sm {
            padding: 4px 10px;
            font-size: 0.8rem;
        }
        .full-width {
            width: 100%;
            margin-top: 12px;
        }
        .form-group {
            margin-bottom: 14px;
        }
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 4px;
            color: var(--fp-text-color, #1e293b);
        }
        .form-group input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            font-size: 0.9rem;
            box-sizing: border-box;
            background: var(--fp-input-bg, #fff);
            color: var(--fp-text-color, #1e293b);
        }
        .form-group input:focus {
            outline: none;
            border-color: var(--fp-primary, #6366f1);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        .loading {
            text-align: center;
            padding: 32px;
            color: var(--fp-muted-color, #94a3b8);
        }
        .overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        .modal {
            background: var(--fp-modal-bg, #fff);
            border-radius: var(--fp-radius-lg, 8px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            max-width: 480px;
            width: 90%;
            padding: 24px;
        }
        .modal h3 {
            margin: 0 0 16px;
            font-size: 1.1rem;
        }
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 20px;
        }
        .empty {
            text-align: center;
            padding: 24px;
            color: var(--fp-muted-color, #94a3b8);
            font-size: 0.85rem;
        }
    `;
ue([
  p({ type: String, attribute: "roles-url" })
], X.prototype, "rolesUrl", 2);
ue([
  p({ type: String, attribute: "permissions-url" })
], X.prototype, "permissionsUrl", 2);
ue([
  c()
], X.prototype, "_roles", 2);
ue([
  c()
], X.prototype, "_loading", 2);
ue([
  c()
], X.prototype, "_selectedId", 2);
ue([
  c()
], X.prototype, "_showCreateForm", 2);
ue([
  c()
], X.prototype, "_editingRole", 2);
ue([
  c()
], X.prototype, "_showDeleteConfirm", 2);
ue([
  c()
], X.prototype, "_formName", 2);
ue([
  c()
], X.prototype, "_saving", 2);
X = ue([
  k("fp-roles-manager")
], X);
var Yo = Object.defineProperty, Zo = Object.getOwnPropertyDescriptor, G = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? Zo(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && Yo(t, r, s), s;
};
const ea = [
  { value: "", label: "All actions" },
  { value: "created", label: "Created" },
  { value: "updated", label: "Updated" },
  { value: "deleted", label: "Deleted" },
  { value: "auth.login", label: "Login" },
  { value: "auth.logout", label: "Logout" },
  { value: "auth.login_failed", label: "Login failed" },
  { value: "auth.password_reset", label: "Password reset" }
];
let M = class extends x {
  constructor() {
    super(...arguments), this.api = new ne(), this.activitiesUrl = "", this.recordUrlTemplate = "{resource}/{id}", this.activities = [], this.loading = !0, this.currentPage = 1, this.lastPage = 1, this.total = 0, this.filterResource = "", this.filterAction = "", this.filterFrom = "", this.filterTo = "", this.filterUserId = "", this.expandedId = null;
  }
  connectedCallback() {
    super.connectedCallback(), this.fetchActivities();
  }
  get baseUrl() {
    return this.activitiesUrl || T("/api/activities");
  }
  async fetchActivities() {
    this.loading = !0;
    const e = new URLSearchParams();
    e.set("page", String(this.currentPage)), e.set("per_page", "25"), this.filterResource && e.set("resource", this.filterResource), this.filterAction && e.set("action", this.filterAction), this.filterFrom && e.set("from", this.filterFrom), this.filterTo && e.set("to", this.filterTo), this.filterUserId && e.set("user_id", this.filterUserId);
    const t = await this.api.get(`${this.baseUrl}?${e}`);
    if (t.error) {
      this.activities = [], this.loading = !1;
      return;
    }
    const r = t.data;
    this.activities = (r == null ? void 0 : r.data) ?? [], this.currentPage = (r == null ? void 0 : r.current_page) ?? 1, this.lastPage = (r == null ? void 0 : r.last_page) ?? 1, this.total = (r == null ? void 0 : r.total) ?? 0, this.loading = !1;
  }
  applyFilters() {
    this.currentPage = 1, this.expandedId = null, this.fetchActivities();
  }
  goToPage(e) {
    this.currentPage = e, this.fetchActivities();
  }
  toggleExpand(e) {
    this.expandedId = this.expandedId === e ? null : e;
  }
  badgeClass(e) {
    return e.startsWith("auth.") ? `badge badge-${e}` : `badge badge-${e}`;
  }
  formatDate(e) {
    try {
      return new Date(e).toLocaleString();
    } catch {
      return e;
    }
  }
  userLabel(e) {
    const t = e.user;
    return t != null && t.name ? t.name : t != null && t.email ? t.email : e.user_id != null ? `#${e.user_id}` : "—";
  }
  recordUrl(e) {
    if (e.record_id == null || e.resource_slug === "auth") return null;
    const t = this.recordUrlTemplate.replace("{resource}", e.resource_slug).replace("{id}", String(e.record_id));
    return T(t);
  }
  render() {
    return n`
            <div class="filters" data-fp-activity-filters>
                <div class="field">
                    <label>Resource</label>
                    <input type="text" data-fp-activity-resource placeholder="orders, users…"
                        .value=${this.filterResource}
                        @input=${(e) => {
      this.filterResource = e.target.value;
    }}>
                </div>
                <div class="field">
                    <label>Action</label>
                    <select data-fp-activity-action .value=${this.filterAction}
                        @change=${(e) => {
      this.filterAction = e.target.value;
    }}>
                        ${ea.map((e) => n`<option value=${e.value} ?selected=${this.filterAction === e.value}>${e.label}</option>`)}
                    </select>
                </div>
                <div class="field">
                    <label>From</label>
                    <input type="date" data-fp-activity-from .value=${this.filterFrom}
                        @input=${(e) => {
      this.filterFrom = e.target.value;
    }}>
                </div>
                <div class="field">
                    <label>To</label>
                    <input type="date" data-fp-activity-to .value=${this.filterTo}
                        @input=${(e) => {
      this.filterTo = e.target.value;
    }}>
                </div>
                <div class="field">
                    <label>User ID</label>
                    <input type="number" min="1" data-fp-activity-user placeholder="#"
                        .value=${this.filterUserId}
                        @input=${(e) => {
      this.filterUserId = e.target.value;
    }}>
                </div>
                <button data-fp-activity-apply @click=${this.applyFilters}>Filter</button>
            </div>

            ${this.loading ? n`<div class="empty">Loading...</div>` : ""}
            ${!this.loading && this.activities.length === 0 ? n`<div class="empty">No activity recorded yet.</div>` : ""}

            ${!this.loading && this.activities.length > 0 ? n`
                <div style="overflow-x:auto;" data-fp-activity-table>
                    <table>
                        <thead>
                            <tr>
                                <th>Action</th>
                                <th>Resource</th>
                                <th>Record</th>
                                <th>User</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${this.activities.map((e) => {
      const t = this.recordUrl(e), r = this.expandedId === e.id;
      return n`
                                    <tr class="row" data-fp-activity-row=${e.id}
                                        @click=${() => this.toggleExpand(e.id)}>
                                        <td><span class=${this.badgeClass(e.action)}>${e.action}</span></td>
                                        <td>${e.resource_slug}</td>
                                        <td>
                                            ${e.record_id == null ? n`<span class="muted">—</span>` : t ? n`<a class="record-link" href=${t} @click=${(i) => i.stopPropagation()}>#${e.record_id}</a>` : `#${e.record_id}`}
                                        </td>
                                        <td>${this.userLabel(e)}</td>
                                        <td>${this.formatDate(e.created_at)}</td>
                                    </tr>
                                    ${r ? n`
                                        <tr class="detail" data-fp-activity-detail=${e.id}>
                                            <td colspan="5">
                                                <div class="muted" style="margin-bottom:6px;">Payload</div>
                                                <pre class="payload">${JSON.stringify(e.payload ?? {}, null, 2)}</pre>
                                            </td>
                                        </tr>
                                    ` : m}
                                `;
    })}
                        </tbody>
                    </table>
                </div>
                <div class="pagination">
                    <button ?disabled=${this.currentPage <= 1} @click=${() => this.goToPage(this.currentPage - 1)}>Previous</button>
                    <span>Page ${this.currentPage} of ${this.lastPage} (${this.total} total)</span>
                    <button ?disabled=${this.currentPage >= this.lastPage} @click=${() => this.goToPage(this.currentPage + 1)}>Next</button>
                </div>
            ` : ""}
        `;
  }
};
M.styles = w`
        :host { display: block; font-family: var(--fp-font-family, system-ui, sans-serif); color: var(--fp-text-color, #1e293b); }
        .filters { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; align-items: flex-end; }
        .field { display: flex; flex-direction: column; gap: 4px; }
        .field label { font-size: 0.7rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: var(--fp-muted-color, #94a3b8); }
        .filters input, .filters select { padding: 6px 10px; border: 1px solid var(--fp-border-color, #d1d5db); border-radius: 6px; font-size: 14px; background: var(--fp-card-bg, #fff); color: inherit; font-family: inherit; }
        .filters button { padding: 6px 16px; background: var(--fp-primary-color, #6366f1); color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 0.85rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--fp-border-color, #e5e7eb); font-size: 14px; }
        th { font-weight: 600; color: var(--fp-muted-color, #6b7280); text-transform: uppercase; font-size: 12px; letter-spacing: 0.05em; }
        tr.row { cursor: pointer; }
        tr.row:hover { background: var(--fp-header-bg, #f8fafc); }
        tr.detail td { background: var(--fp-header-bg, #f8fafc); padding: 12px 16px; }
        pre.payload { margin: 0; max-height: 220px; overflow: auto; font-size: 0.75rem; background: var(--fp-card-bg, #fff); border: 1px solid var(--fp-border-color, #e2e8f0); border-radius: 6px; padding: 10px; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 12px; font-weight: 500; }
        .badge-created, .badge-auth.login { background: #dbeafe; color: #1e40af; }
        .badge-updated { background: #fef3c7; color: #92400e; }
        .badge-deleted, .badge-auth.login_failed { background: #fee2e2; color: #991b1b; }
        .badge-auth { background: #e0e7ff; color: #3730a3; }
        .muted { color: var(--fp-muted-color, #6b7280); font-size: 0.8rem; }
        .pagination { display: flex; gap: 8px; margin-top: 16px; align-items: center; }
        .pagination button { padding: 4px 12px; border: 1px solid var(--fp-border-color, #d1d5db); border-radius: 4px; background: var(--fp-card-bg, #fff); cursor: pointer; }
        .pagination button:disabled { opacity: 0.5; cursor: not-allowed; }
        .empty { text-align: center; padding: 48px; color: var(--fp-muted-color, #9ca3af); }
        a.record-link { color: var(--fp-primary-color, #3b82f6); text-decoration: none; }
    `;
G([
  p({ type: String, attribute: "activities-url" })
], M.prototype, "activitiesUrl", 2);
G([
  p({ type: String, attribute: "record-url-template" })
], M.prototype, "recordUrlTemplate", 2);
G([
  c()
], M.prototype, "activities", 2);
G([
  c()
], M.prototype, "loading", 2);
G([
  c()
], M.prototype, "currentPage", 2);
G([
  c()
], M.prototype, "lastPage", 2);
G([
  c()
], M.prototype, "total", 2);
G([
  c()
], M.prototype, "filterResource", 2);
G([
  c()
], M.prototype, "filterAction", 2);
G([
  c()
], M.prototype, "filterFrom", 2);
G([
  c()
], M.prototype, "filterTo", 2);
G([
  c()
], M.prototype, "filterUserId", 2);
G([
  c()
], M.prototype, "expandedId", 2);
M = G([
  k("fp-activity-log")
], M);
var ta = Object.defineProperty, ra = Object.getOwnPropertyDescriptor, fe = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? ra(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && ta(t, r, s), s;
};
let Y = class extends x {
  constructor() {
    super(...arguments), this.roleId = 0, this.permissionsUrl = "/api/permissions/list", this._grouped = {}, this._rolesUrl = "/api/permissions/roles", this._assigned = /* @__PURE__ */ new Set(), this._originalAssigned = /* @__PURE__ */ new Set(), this._loading = !0, this._saving = !1, this._searchQuery = "", this._saveStatus = "", this.api = new ne(), this._actionColumns = ["view_any", "view", "create", "update", "delete"];
  }
  connectedCallback() {
    super.connectedCallback(), this._load();
  }
  updated(e) {
    e.has("roleId") && this.roleId > 0 && this._loadAssignedPermissions();
  }
  async _load() {
    this._loading = !0;
    const [e] = await Promise.all([
      this.api.get(this.permissionsUrl)
    ]);
    e != null && e.data && (this._grouped = e.data.grouped || {}), this.roleId > 0 && await this._loadAssignedPermissions(), this._loading = !1;
  }
  async _loadAssignedPermissions() {
    const e = await this.api.get(
      `${this._rolesUrl}/${this.roleId}/permissions`
    );
    if (e != null && e.data) {
      const t = new Set(e.data.permissions);
      this._assigned = t, this._originalAssigned = new Set(t);
    }
  }
  _isAssigned(e, t) {
    return this._assigned.has(`fastpanel.${e}.${t}`);
  }
  _toggle(e, t) {
    const r = `fastpanel.${e}.${t}`, i = new Set(this._assigned);
    i.has(r) ? i.delete(r) : i.add(r), this._assigned = i, this._saveStatus = "";
  }
  _selectAllRow(e, t) {
    const r = t.every((s) => this._isAssigned(e, s)), i = new Set(this._assigned);
    for (const s of t) {
      const o = `fastpanel.${e}.${s}`;
      r ? i.delete(o) : i.add(o);
    }
    this._assigned = i, this._saveStatus = "";
  }
  _selectAllCol(e) {
    const t = this._filteredResources, r = t.every((s) => this._isAssigned(s, e)), i = new Set(this._assigned);
    for (const s of t) {
      const o = `fastpanel.${s}.${e}`;
      r ? i.delete(o) : i.add(o);
    }
    this._assigned = i, this._saveStatus = "";
  }
  async _save() {
    if (this.roleId <= 0) return;
    this._saving = !0, this._saveStatus = "";
    const e = Array.from(this._assigned);
    (await this.api.put(
      `${this._rolesUrl}/${this.roleId}/permissions`,
      { permissions: e }
    )).data ? (this._originalAssigned = new Set(this._assigned), this._saveStatus = "success", setTimeout(() => {
      this._saveStatus = "";
    }, 2e3)) : this._saveStatus = "error", this._saving = !1;
  }
  _cancel() {
    this._assigned = new Set(this._originalAssigned), this._saveStatus = "";
  }
  get _hasChanges() {
    if (this._assigned.size !== this._originalAssigned.size) return !0;
    for (const e of this._assigned)
      if (!this._originalAssigned.has(e)) return !0;
    return !1;
  }
  get _filteredResources() {
    const e = Object.keys(this._grouped);
    if (!this._searchQuery.trim()) return e;
    const t = this._searchQuery.toLowerCase();
    return e.filter((r) => r.toLowerCase().includes(t));
  }
  render() {
    if (this.roleId <= 0)
      return n`
                <div class="placeholder">
                    <strong>No role selected</strong>
                    <span>Select a role from the list to manage its permissions.</span>
                </div>
            `;
    if (this._loading)
      return n`<div class="loading">Loading permissions...</div>`;
    const e = this._filteredResources, t = this._actionColumns;
    return n`
            <div class="header">
                <h3>Permissions</h3>
                <input
                    class="search-box"
                    type="text"
                    placeholder="Filter resources..."
                    .value=${this._searchQuery}
                    @input=${(r) => this._searchQuery = r.target.value}
                />
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Resource</th>
                            ${t.map((r) => n`
                                <th class="select-all-header" title="Toggle all ${r}">
                                    <label style="cursor:pointer;display:flex;align-items:center;gap:4px;justify-content:center;">
                                        <input
                                            type="checkbox"
                                            .checked=${e.length > 0 && e.every((i) => this._isAssigned(i, r))}
                                            @change=${() => this._selectAllCol(r)}
                                        />
                                        ${r.replace("_", " ")}
                                    </label>
                                </th>
                            `)}
                        </tr>
                    </thead>
                    <tbody>
                        ${e.map((r) => {
      const i = this._grouped[r] || [], s = t.filter((o) => i.includes(o));
      return n`
                                <tr>
                                    <td>
                                        <label style="cursor:pointer;display:flex;align-items:center;gap:6px;font-weight:500;">
                                            <input
                                                type="checkbox"
                                                .checked=${s.length > 0 && s.every((o) => this._isAssigned(r, o))}
                                                @change=${() => this._selectAllRow(r, s)}
                                            />
                                            ${r.charAt(0).toUpperCase() + r.slice(1)}
                                        </label>
                                    </td>
                                    ${t.map((o) => n`
                                        <td class="cell-checkbox">
                                            ${i.includes(o) ? n`
                                                <input
                                                    type="checkbox"
                                                    .checked=${this._isAssigned(r, o)}
                                                    @change=${() => this._toggle(r, o)}
                                                />
                                            ` : n`<span style="color:var(--fp-border-color,#e2e8f0)">&mdash;</span>`}
                                        </td>
                                    `)}
                                </tr>
                            `;
    })}
                        ${e.length === 0 ? n`
                            <tr>
                                <td colspan=${t.length + 1} style="text-align:center;padding:24px;color:var(--fp-muted-color,#94a3b8);">
                                    ${this._searchQuery ? "No resources match your filter." : "No permissions defined. Run <code>php artisan panelume:sync-permissions</code> to create them."}
                                </td>
                            </tr>
                        ` : ""}
                    </tbody>
                </table>
            </div>

            <div class="toolbar">
                <button class="btn btn-primary" @click=${this._save} ?disabled=${this._saving || !this._hasChanges}>
                    ${this._saving ? "Saving..." : "Save Changes"}
                </button>
                <button class="btn btn-secondary" @click=${this._cancel} ?disabled=${!this._hasChanges}>
                    Cancel
                </button>
                ${this._saveStatus === "success" ? n`<span class="save-status success">Saved!</span>` : ""}
                ${this._saveStatus === "error" ? n`<span class="save-status error">Save failed.</span>` : ""}
            </div>
        `;
  }
};
Y.styles = w`
        :host {
            display: block;
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
            gap: 12px;
        }
        .header h3 {
            margin: 0;
            font-size: 1.05rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .search-box {
            flex: 1;
            max-width: 280px;
            padding: 7px 12px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            font-size: 0.85rem;
            background: var(--fp-input-bg, #fff);
            color: var(--fp-text-color, #1e293b);
        }
        .search-box:focus {
            outline: none;
            border-color: var(--fp-primary, #6366f1);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        .placeholder {
            padding: 48px 24px;
            text-align: center;
            color: var(--fp-muted-color, #94a3b8);
            border: 1px dashed var(--fp-border-color, #e2e8f0);
            border-radius: 8px;
        }
        .placeholder strong {
            display: block;
            font-size: 1rem;
            margin-bottom: 4px;
        }
        .placeholder span {
            font-size: 0.85rem;
        }
        .table-wrap {
            overflow-x: auto;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 6px);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        th, td {
            padding: 8px 12px;
            text-align: left;
            border-bottom: 1px solid var(--fp-border-color, #e2e8f0);
            white-space: nowrap;
        }
        th {
            background: var(--fp-header-bg, #f8fafc);
            font-weight: 600;
            color: var(--fp-muted-color, #64748b);
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            position: sticky;
            top: 0;
        }
        th:first-child {
            position: sticky;
            left: 0;
            background: var(--fp-header-bg, #f8fafc);
            z-index: 1;
        }
        tr:hover td {
            background: var(--fp-hover-bg, #f8fafc);
        }
        td:first-child {
            font-weight: 500;
            position: sticky;
            left: 0;
            background: var(--fp-card-bg, #fff);
            z-index: 1;
        }
        tr:hover td:first-child {
            background: var(--fp-hover-bg, #f8fafc);
        }
        .cell-checkbox {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .cell-checkbox input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: var(--fp-primary, #6366f1);
        }
        .select-all-header {
            text-align: center;
        }
        .toolbar {
            display: flex;
            gap: 8px;
            margin-top: 16px;
        }
        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 500;
            cursor: pointer;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            background: var(--fp-card-bg, #fff);
            color: var(--fp-text-color, #1e293b);
            transition: all 0.15s;
        }
        .btn-primary {
            background: var(--fp-primary, #6366f1);
            color: #fff;
            border-color: var(--fp-primary, #6366f1);
        }
        .btn-primary:hover {
            opacity: 0.9;
        }
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .btn-secondary:hover {
            background: var(--fp-hover-bg, #f1f5f9);
        }
        .loading {
            text-align: center;
            padding: 32px;
            color: var(--fp-muted-color, #94a3b8);
        }
        .save-status {
            font-size: 0.8rem;
            color: var(--fp-muted-color, #94a3b8);
            margin-left: 12px;
            align-self: center;
        }
        .save-status.success {
            color: #16a34a;
        }
        .save-status.error {
            color: #dc2626;
        }
    `;
fe([
  p({ type: Number, attribute: "role-id" })
], Y.prototype, "roleId", 2);
fe([
  p({ type: String, attribute: "permissions-url" })
], Y.prototype, "permissionsUrl", 2);
fe([
  c()
], Y.prototype, "_grouped", 2);
fe([
  c()
], Y.prototype, "_rolesUrl", 2);
fe([
  c()
], Y.prototype, "_assigned", 2);
fe([
  c()
], Y.prototype, "_originalAssigned", 2);
fe([
  c()
], Y.prototype, "_loading", 2);
fe([
  c()
], Y.prototype, "_saving", 2);
fe([
  c()
], Y.prototype, "_searchQuery", 2);
fe([
  c()
], Y.prototype, "_saveStatus", 2);
Y = fe([
  k("fp-role-permissions")
], Y);
var ia = Object.defineProperty, sa = Object.getOwnPropertyDescriptor, J = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? sa(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && ia(t, r, s), s;
};
let j = class extends x {
  constructor() {
    super(...arguments), this.rolesUrl = "/api/permissions/roles", this.usersUrl = "/api/users", this._allRoles = [], this._searchResults = [], this._selectedUser = null, this._userRoles = [], this._effectivePermissions = [], this._searchQuery = "", this._showResults = !1, this._searching = !1, this._loadingRoles = !0, this._saving = !1, this._addingRole = !1, this.api = new ne(), this._searchTimer = null;
  }
  connectedCallback() {
    super.connectedCallback(), this._loadRoles();
  }
  async _loadRoles() {
    this._loadingRoles = !0;
    const e = await this.api.get(this.rolesUrl);
    e.data && (this._allRoles = e.data.roles), this._loadingRoles = !1;
  }
  _onSearchInput(e) {
    this._searchQuery = e.target.value, this._searchTimer && clearTimeout(this._searchTimer), this._searchTimer = setTimeout(() => this._searchUsers(), 300);
  }
  async _searchUsers() {
    const e = this._searchQuery.trim();
    if (e.length < 2) {
      this._searchResults = [], this._showResults = !1;
      return;
    }
    this._searching = !0;
    const t = await this.api.get(
      `${this.usersUrl}?search=${encodeURIComponent(e)}`
    );
    t.data && (this._searchResults = t.data.data || [], this._showResults = !0), this._searching = !1;
  }
  _selectUser(e) {
    this._selectedUser = e, this._searchQuery = e.name, this._showResults = !1, this._searchResults = [], this._loadUserRoles(e.id), this._loadUserPermissions(e.id);
  }
  async _loadUserRoles(e) {
    const t = await this.api.get(
      `${this.rolesUrl.replace("/roles", "")}/users/${e}/roles`
    );
    t.data && (this._userRoles = t.data.roles || []);
  }
  async _loadUserPermissions(e) {
    const t = await this.api.get(
      `${this.rolesUrl.replace("/roles", "")}/users/${e}/permissions`
    );
    t.data && (this._effectivePermissions = t.data.permissionNames || []);
  }
  get _availableRoles() {
    return this._allRoles.filter((e) => !this._userRoles.includes(e.name));
  }
  async _addRole(e) {
    const t = e.target, r = t.value;
    if (!r || !this._selectedUser) return;
    const i = [...this._userRoles, r];
    this._addingRole = !0;
    const s = await this.api.post(
      `${this.rolesUrl.replace("/roles", "")}/users/${this._selectedUser.id}/roles`,
      { roles: i }
    );
    s.data && (this._userRoles = s.data.roles || [], this._loadUserPermissions(this._selectedUser.id)), this._addingRole = !1, t.value = "";
  }
  async _removeRole(e) {
    if (!this._selectedUser) return;
    const t = this._userRoles.filter((i) => i !== e);
    this._saving = !0;
    const r = await this.api.post(
      `${this.rolesUrl.replace("/roles", "")}/users/${this._selectedUser.id}/roles`,
      { roles: t }
    );
    r.data && (this._userRoles = r.data.roles || [], this._loadUserPermissions(this._selectedUser.id)), this._saving = !1;
  }
  render() {
    return n`
            <h3 class="header">User Role Assignment</h3>

            ${this._loadingRoles ? n`<div class="empty-state">Loading roles...</div>` : ""}

            <div class="search-row">
                <input
                    type="text"
                    placeholder="Search users by name or email..."
                    .value=${this._searchQuery}
                    @input=${this._onSearchInput}
                    @focus=${() => {
      this._searchResults.length > 0 && (this._showResults = !0);
    }}
                    @blur=${() => setTimeout(() => this._showResults = !1, 200)}
                />
                ${this._showResults && this._searchResults.length > 0 ? n`
                    <div class="search-results">
                        ${this._searchResults.map((e) => n`
                            <div class="search-result-item" @mousedown=${() => this._selectUser(e)}>
                                <span>${e.name}</span>
                                <span class="email">${e.email}</span>
                            </div>
                        `)}
                    </div>
                ` : ""}
                ${this._searching ? n`<div style="position:absolute;right:8px;top:8px;font-size:0.75rem;color:var(--fp-muted-color,#94a3b8);">Searching...</div>` : ""}
            </div>

            ${this._selectedUser ? n`
                <div class="selected-user">
                    <div class="name">${this._selectedUser.name}</div>
                    <div class="email">${this._selectedUser.email}</div>
                </div>

                <div class="section-label">Current Roles</div>
                <div class="roles-list">
                    ${this._userRoles.length === 0 ? n`
                        <span style="font-size:0.85rem;color:var(--fp-muted-color,#94a3b8);">No roles assigned</span>
                    ` : this._userRoles.map((e) => n`
                        <span class="role-badge">
                            ${e}
                            <span class="remove" @click=${() => this._saving ? void 0 : this._removeRole(e)} title="Remove role">&times;</span>
                        </span>
                    `)}
                </div>

                ${this._availableRoles.length > 0 ? n`
                    <div class="add-role-row">
                        <select @change=${this._addRole} ?disabled=${this._addingRole || this._saving || this._loadingRoles}>
                            <option value="">Add a role...</option>
                            ${this._availableRoles.map((e) => n`
                                <option value=${e.name}>${e.name}</option>
                            `)}
                        </select>
                    </div>
                ` : n`
                    <p style="font-size:0.8rem;color:var(--fp-muted-color,#94a3b8);margin:0 0 16px;">
                        User has all available roles.
                    </p>
                `}

                <div class="permissions-section">
                    <div class="section-label">Effective Permissions</div>
                    <div class="perm-list">
                        ${this._effectivePermissions.length === 0 ? n`
                            <span style="font-size:0.85rem;color:var(--fp-muted-color,#94a3b8);">No permissions</span>
                        ` : this._effectivePermissions.map((e) => n`
                            <span class="perm-item">${e}</span>
                        `)}
                    </div>
                </div>
            ` : n`
                <div class="empty-state">
                    Search and select a user to manage their role assignments.
                </div>
            `}
        `;
  }
};
j.styles = w`
        :host {
            display: block;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius-lg, 8px);
            background: var(--fp-card-bg, #fff);
            padding: 20px;
        }
        .header {
            margin: 0 0 16px;
            font-size: 1.05rem;
            font-weight: 600;
        }
        .search-row {
            position: relative;
            margin-bottom: 16px;
        }
        .search-row input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            font-size: 0.9rem;
            box-sizing: border-box;
            background: var(--fp-input-bg, #fff);
            color: var(--fp-text-color, #1e293b);
        }
        .search-row input:focus {
            outline: none;
            border-color: var(--fp-primary, #6366f1);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--fp-card-bg, #fff);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            z-index: 10;
            max-height: 200px;
            overflow-y: auto;
        }
        .search-result-item {
            padding: 8px 12px;
            cursor: pointer;
            font-size: 0.85rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .search-result-item:hover {
            background: var(--fp-hover-bg, #f1f5f9);
        }
        .search-result-item .email {
            color: var(--fp-muted-color, #94a3b8);
            font-size: 0.78rem;
        }
        .selected-user {
            padding: 12px;
            background: var(--fp-primary-bg, #eef2ff);
            border-radius: 6px;
            margin-bottom: 16px;
        }
        .selected-user .name {
            font-weight: 600;
            font-size: 0.9rem;
        }
        .selected-user .email {
            color: var(--fp-muted-color, #64748b);
            font-size: 0.8rem;
        }
        .section-label {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--fp-muted-color, #64748b);
            margin-bottom: 8px;
        }
        .roles-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 16px;
        }
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            background: var(--fp-primary-bg, #eef2ff);
            color: var(--fp-primary, #6366f1);
            border: 1px solid var(--fp-primary, #6366f1);
        }
        .role-badge .remove {
            cursor: pointer;
            font-size: 1rem;
            line-height: 1;
            opacity: 0.7;
        }
        .role-badge .remove:hover {
            opacity: 1;
        }
        .add-role-row {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
        }
        .add-role-row select {
            flex: 1;
            padding: 6px 10px;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: 6px;
            font-size: 0.85rem;
            background: var(--fp-input-bg, #fff);
            color: var(--fp-text-color, #1e293b);
        }
        .btn-sm {
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.8rem;
            cursor: pointer;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            background: var(--fp-card-bg, #fff);
            color: var(--fp-text-color, #1e293b);
            font-weight: 500;
        }
        .btn-sm.primary {
            background: var(--fp-primary, #6366f1);
            color: #fff;
            border-color: var(--fp-primary, #6366f1);
        }
        .btn-sm.primary:hover { opacity: 0.9; }
        .btn-sm:hover { background: var(--fp-hover-bg, #f1f5f9); }
        .btn-sm:disabled { opacity: 0.5; cursor: not-allowed; }

        .permissions-section {
            border-top: 1px solid var(--fp-border-color, #e2e8f0);
            padding-top: 16px;
        }
        .perm-list {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }
        .perm-item {
            font-size: 0.78rem;
            padding: 2px 8px;
            background: var(--fp-hover-bg, #f1f5f9);
            border-radius: 4px;
            color: var(--fp-text-color, #1e293b);
        }
        .loading {
            text-align: center;
            padding: 32px;
            color: var(--fp-muted-color, #94a3b8);
        }
        .empty-state {
            text-align: center;
            padding: 24px;
            color: var(--fp-muted-color, #94a3b8);
            font-size: 0.85rem;
        }
    `;
J([
  p({ type: String, attribute: "roles-url" })
], j.prototype, "rolesUrl", 2);
J([
  p({ type: String, attribute: "users-url" })
], j.prototype, "usersUrl", 2);
J([
  c()
], j.prototype, "_allRoles", 2);
J([
  c()
], j.prototype, "_searchResults", 2);
J([
  c()
], j.prototype, "_selectedUser", 2);
J([
  c()
], j.prototype, "_userRoles", 2);
J([
  c()
], j.prototype, "_effectivePermissions", 2);
J([
  c()
], j.prototype, "_searchQuery", 2);
J([
  c()
], j.prototype, "_showResults", 2);
J([
  c()
], j.prototype, "_searching", 2);
J([
  c()
], j.prototype, "_loadingRoles", 2);
J([
  c()
], j.prototype, "_saving", 2);
J([
  c()
], j.prototype, "_addingRole", 2);
j = J([
  k("fp-user-roles")
], j);
var oa = Object.defineProperty, aa = Object.getOwnPropertyDescriptor, H = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? aa(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && oa(t, r, s), s;
};
const na = {
  pdf: "pdf",
  doc: "doc",
  docx: "doc",
  xls: "xls",
  xlsx: "xls",
  csv: "xls",
  zip: "zip",
  rar: "zip",
  gz: "zip",
  mp4: "video",
  avi: "video",
  mov: "video",
  mp3: "audio",
  wav: "audio",
  default: "generic"
};
function la(e) {
  const t = e.lastIndexOf(".");
  return t >= 0 ? e.slice(t + 1).toLowerCase() : "";
}
function Ur(e) {
  if (e === 0) return "0 B";
  const t = ["B", "KB", "MB", "GB"], r = Math.floor(Math.log(e) / Math.log(1024));
  return `${(e / Math.pow(1024, r)).toFixed(r === 0 ? 0 : 1)} ${t[r]}`;
}
function er() {
  var e;
  return ((e = document.querySelector('meta[name="csrf-token"]')) == null ? void 0 : e.content) ?? "";
}
let L = class extends x {
  constructor() {
    super(...arguments), this.uploadUrl = T("/api/upload"), this.deleteUrl = T("/api/media/"), this.reorderUrl = T("/api/media/reorder"), this.multiple = !1, this.accepted = "", this.maxSizeKb = 0, this.resource = "", this.modelId = 0, this.collection = "", this.existingMedia = [], this._files = [], this._dragover = !1, this._uploading = /* @__PURE__ */ new Map(), this._lightboxUrl = null, this._sortableInstance = null;
  }
  connectedCallback() {
    super.connectedCallback(), this._files = [...this.existingMedia];
  }
  willUpdate(e) {
    var t, r;
    e.has("existingMedia") && !((t = e.get("existingMedia")) != null && t.length) && ((r = this.existingMedia) != null && r.length) && !this._files.length && (this._files = [...this.existingMedia]);
  }
  firstUpdated() {
    this._initSortable();
  }
  disconnectedCallback() {
    var e, t;
    (t = (e = this._sortableInstance) == null ? void 0 : e.destroy) == null || t.call(e), this._sortableInstance = null, super.disconnectedCallback();
  }
  async _initSortable() {
    var e;
    try {
      const t = (await import("./sortable.esm-_q_rP9Ug.js")).default, r = (e = this.shadowRoot) == null ? void 0 : e.querySelector(".gallery");
      if (!r) return;
      this._sortableInstance = t.create(r, {
        animation: 200,
        ghostClass: "sortable-ghost",
        handle: ".gallery-item",
        onEnd: () => {
          this._syncOrderFromDom();
        }
      });
    } catch {
    }
  }
  _syncOrderFromDom() {
    var i;
    const e = (i = this.shadowRoot) == null ? void 0 : i.querySelector(".gallery");
    if (!e) return;
    const t = e.querySelectorAll(".gallery-item"), r = [];
    t.forEach((s) => {
      const o = Number(s.dataset.index);
      !isNaN(o) && this._files[o] && r.push({ ...this._files[o], order: r.length });
    }), r.length > 0 && (this._files = r, this._persistOrder(r), this._dispatchUpdate());
  }
  /**
   * Persist the new order for items that have real server ids. Gallery
   * entries without one (basic driver) are skipped — there is nothing to
   * reorder server-side.
   */
  _persistOrder(e) {
    const t = e.map((r) => Number(r.id)).filter((r) => Number.isFinite(r) && r > 0);
    t.length < 2 || fetch(this.reorderUrl, {
      method: "PUT",
      credentials: "include",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-Requested-With": "XMLHttpRequest",
        "X-CSRF-TOKEN": er()
      },
      body: JSON.stringify({ ids: t })
    });
  }
  _onInput(e) {
    const t = e.target;
    t.files && this._uploadFiles(Array.from(t.files)), t.value = "";
  }
  _onDrop(e) {
    var t;
    e.preventDefault(), this._dragover = !1, (t = e.dataTransfer) != null && t.files && this._uploadFiles(Array.from(e.dataTransfer.files));
  }
  async _uploadFiles(e) {
    const t = this.multiple ? e.length : 1, r = e.slice(0, t);
    for (const i of r) {
      if (this.maxSizeKb && i.size > this.maxSizeKb * 1024) {
        this._emitError(`File "${i.name}" exceeds ${Ur(this.maxSizeKb * 1024)} limit.`, i);
        continue;
      }
      const s = crypto.randomUUID(), o = URL.createObjectURL(i), a = {
        pendingId: s,
        url: o,
        name: i.name,
        size: i.size,
        type: i.type || void 0,
        uploading: !0,
        progress: 0
      };
      this._files = [...this._files, a], this._uploading.set(s, 0), this.requestUpdate();
      try {
        const l = await this._uploadSingle(i, s);
        l && (this._files = this._files.map(
          (d) => d.pendingId === s ? { ...l, uploading: !1, progress: 100, url: l.url, thumbUrl: l.thumb_url } : d
        ));
      } catch (l) {
        this._files = this._files.filter((d) => d.pendingId !== s), this._emitError(l.message || `Upload failed for "${i.name}".`, i);
      }
      this._uploading.delete(s), this._dispatchUpdate();
    }
  }
  _uploadSingle(e, t) {
    return new Promise((r, i) => {
      const s = new FormData();
      s.append("file", e), this.resource && s.append("resource", this.resource), this.modelId > 0 && s.append("model_id", String(this.modelId)), this.collection && s.append("collection", this.collection);
      const o = new XMLHttpRequest();
      o.upload.addEventListener("progress", (a) => {
        if (a.lengthComputable) {
          const l = Math.round(a.loaded / a.total * 100);
          this._uploading.set(t, l), this._files = this._files.map(
            (d) => d.pendingId === t ? { ...d, progress: l } : d
          ), this.requestUpdate();
        }
      }), o.addEventListener("load", () => {
        if (o.status >= 200 && o.status < 300)
          try {
            const a = JSON.parse(o.responseText);
            r({
              id: a.id,
              pendingId: a.pending_id,
              url: a.url,
              thumbUrl: a.thumb_url,
              name: a.name,
              size: a.size,
              type: a.type,
              order: a.order
            });
          } catch {
            i(new Error("Invalid server response."));
          }
        else {
          let a = "Upload failed.";
          try {
            const l = JSON.parse(o.responseText);
            a = l.message || Object.values(l.errors || {}).flat().join(", ") || a;
          } catch {
          }
          i(new Error(a));
        }
      }), o.addEventListener("error", () => i(new Error("Network error during upload."))), o.addEventListener("abort", () => i(new Error("Upload aborted."))), o.open("POST", this.uploadUrl), o.setRequestHeader("X-CSRF-TOKEN", er()), o.setRequestHeader("X-Requested-With", "XMLHttpRequest"), o.send(s);
    });
  }
  async _deleteFile(e, t) {
    if (t.stopPropagation(), e.id)
      try {
        const r = await fetch(`${this.deleteUrl}${e.id}`, {
          method: "DELETE",
          credentials: "include",
          headers: {
            "X-CSRF-TOKEN": er(),
            "X-Requested-With": "XMLHttpRequest"
          }
        });
        if (!r.ok) {
          const i = await r.json().catch(() => ({}));
          this._emitError(i.message || "Failed to delete file.");
          return;
        }
      } catch {
        this._emitError("Network error during delete.");
        return;
      }
    this._files = this._files.filter((r) => r !== e), this._dispatchUpdate();
  }
  _openLightbox(e, t) {
    t.stopPropagation(), this._lightboxUrl = e;
  }
  _closeLightbox() {
    this._lightboxUrl = null;
  }
  _isImage(e) {
    return e.type ? e.type.startsWith("image/") : /\.(png|jpe?g|gif|svg|webp|avif|bmp)$/i.test(e.name);
  }
  _fileTypeIcon(e) {
    const t = la(e.name), r = na[t] || "generic";
    return n`
      <div class="file-icon ${"icon-" + r}">
        ${this._renderSvgIcon(r)}
        <span>${e.name}</span>
      </div>
    `;
  }
  _renderSvgIcon(e) {
    const t = {
      pdf: '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="16" x2="16" y2="16"/><line x1="8" y1="12" x2="12" y2="12"/></svg>',
      doc: '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>',
      xls: '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="8" y1="16" x2="12" y2="12"/><line x1="12" y1="16" x2="8" y2="12"/></svg>',
      zip: '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="12" x2="12" y2="18"/><line x1="9" y1="15" x2="15" y2="15"/></svg>',
      video: '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>',
      audio: '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>',
      generic: '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>'
    };
    return n`<span .innerHTML=${t[e] || t.generic}></span>`;
  }
  _emitError(e, t) {
    this.dispatchEvent(
      new CustomEvent("upload:error", {
        bubbles: !0,
        composed: !0,
        detail: { error: e, file: t }
      })
    );
  }
  _dispatchUpdate() {
    this.dispatchEvent(
      new CustomEvent("detail:update", {
        bubbles: !0,
        composed: !0,
        detail: { files: this._files }
      })
    );
  }
  /** Public method: get current files */
  getFiles() {
    return this._files;
  }
  /** Form value: JSON array of uploaded media ids. */
  get value() {
    return JSON.stringify(
      this._files.map((e) => e.id).filter((e) => Number.isFinite(e) && Number(e) > 0)
    );
  }
  /** Public method: set files externally */
  setFiles(e) {
    this._files = e, this._dispatchUpdate(), this.requestUpdate();
  }
  /** Public method: clear all files */
  clearFiles() {
    this._files = [], this._dispatchUpdate(), this.requestUpdate();
  }
  render() {
    const e = this._files.length > 0, t = this.accepted ? `Accepted: ${this.accepted}` : "", r = this.maxSizeKb ? `Max: ${Ur(this.maxSizeKb * 1024)}` : "";
    return n`
      <!-- Lightbox -->
      ${this._lightboxUrl ? n`
            <div class="lightbox" @click=${this._closeLightbox} @keydown=${(i) => i.key === "Escape" && this._closeLightbox()}>
              <img src=${this._lightboxUrl} alt="Preview" @click=${(i) => i.stopPropagation()} />
            </div>
          ` : m}

      <div
        class="dropzone ${this._dragover ? "dragover" : ""} ${e ? "has-files" : ""}"
        @dragover=${(i) => {
      i.preventDefault(), this._dragover = !0;
    }}
        @dragleave=${() => this._dragover = !1}
        @drop=${this._onDrop}
        @click=${() => {
      var i, s;
      return (s = (i = this.shadowRoot) == null ? void 0 : i.querySelector('input[type="file"]')) == null ? void 0 : s.click();
    }}
        role="button"
        tabindex="0"
        @keydown=${(i) => {
      var s, o;
      (i.key === "Enter" || i.key === " ") && (i.preventDefault(), (o = (s = this.shadowRoot) == null ? void 0 : s.querySelector('input[type="file"]')) == null || o.click());
    }}
      >
        ${e ? n`
          <div class="dropzone-text">Click to add more files</div>
          <div class="dropzone-hint">${[t, r].filter(Boolean).join(" — ")}</div>
        ` : n`
          <div class="dropzone-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
          </div>
          <div class="dropzone-text">Drop files here or click to upload</div>
          <div class="dropzone-hint">${[t, r].filter(Boolean).join(" — ")}</div>
        `}
      </div>

      <input
        type="file"
        @change=${this._onInput}
        accept=${this.accepted}
        ?multiple=${this.multiple}
        style="display:none;"
      />

      ${e ? n`
        <div class="gallery">
          ${this._files.map((i, s) => n`
            <div class="gallery-item" data-index=${s} data-id=${i.id ?? ""} role="listitem">
              <!-- Delete button -->
              <button
                class="delete-btn"
                @click=${(o) => this._deleteFile(i, o)}
                title="Delete ${i.name}"
                aria-label="Delete ${i.name}"
              >✕</button>

              <!-- Uploading overlay & progress -->
              ${i.uploading ? n`
                <div class="uploading-overlay"></div>
                <div class="progress-wrap">
                  <div class="progress-bar" style="width:${i.progress ?? 0}%"></div>
                </div>
              ` : m}

              <!-- Preview -->
              ${this._isImage(i) && i.url ? n`<img
                    src=${i.thumbUrl || i.url}
                    alt=${i.name}
                    @click=${(o) => this._openLightbox(i.url, o)}
                    loading="lazy"
                  />` : this._fileTypeIcon(i)}
            </div>
          `)}
        </div>
      ` : m}
    `;
  }
};
L.styles = w`
    :host { display: block; }

    .dropzone {
      border: 2px dashed var(--fp-border-color, #e2e8f0);
      border-radius: var(--fp-radius, 6px);
      padding: 28px 24px;
      text-align: center;
      cursor: pointer;
      transition: all 0.2s;
      color: var(--fp-muted-color, #94a3b8);
      font-size: 0.875rem;
      position: relative;
    }
    .dropzone:hover,
    .dropzone.dragover {
      border-color: var(--fp-primary-color, #3b82f6);
      background: rgba(59, 130, 246, 0.05);
    }
    .dropzone.dragover {
      border-style: solid;
      background: rgba(59, 130, 246, 0.08);
    }
    .dropzone.has-files {
      border-style: solid;
      border-color: var(--fp-border-color, #e2e8f0);
      padding: 16px;
    }
    .dropzone-icon {
      font-size: 2rem;
      margin-bottom: 8px;
      opacity: 0.4;
    }
    .dropzone-text { margin-bottom: 4px; }
    .dropzone-hint { font-size: 0.75rem; opacity: 0.6; }

    /* Gallery grid */
    .gallery {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
      gap: 10px;
      margin-top: 12px;
    }
    .gallery-item {
      position: relative;
      border-radius: var(--fp-radius, 6px);
      overflow: hidden;
      border: 1px solid var(--fp-border-color, #e2e8f0);
      background: var(--fp-card-bg, #fff);
      aspect-ratio: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      cursor: grab;
      transition: box-shadow 0.15s;
    }
    .gallery-item:hover {
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    .gallery-item img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }
    .gallery-item .file-icon {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 4px;
      padding: 12px;
    }
    .gallery-item .file-icon svg {
      width: 36px;
      height: 36px;
    }
    .gallery-item .file-icon span {
      font-size: 0.65rem;
      color: var(--fp-muted-color, #94a3b8);
      text-align: center;
      word-break: break-all;
      line-height: 1.2;
    }

    /* Delete button */
    .delete-btn {
      position: absolute;
      top: 4px;
      right: 4px;
      width: 22px;
      height: 22px;
      border-radius: 50%;
      background: rgba(0, 0, 0, 0.55);
      color: #fff;
      border: none;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 12px;
      line-height: 1;
      opacity: 0;
      transition: opacity 0.15s;
      z-index: 2;
      padding: 0;
    }
    .gallery-item:hover .delete-btn { opacity: 1; }
    .delete-btn:hover { background: rgba(220, 38, 38, 0.85); }

    /* Progress bar */
    .progress-wrap {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 4px;
      background: var(--fp-border-color, #e2e8f0);
      z-index: 2;
    }
    .progress-bar {
      height: 100%;
      background: var(--fp-primary-color, #3b82f6);
      transition: width 0.2s;
    }

    /* Uploading overlay */
    .uploading-overlay {
      position: absolute;
      inset: 0;
      background: rgba(255, 255, 255, 0.7);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 1;
    }

    /* Lightbox */
    .lightbox {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.85);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 1000;
      cursor: pointer;
    }
    .lightbox img {
      max-width: 90vw;
      max-height: 90vh;
      object-fit: contain;
      border-radius: 4px;
    }

    /* Sortable placeholder */
    .sortable-ghost {
      opacity: 0.4;
      border: 2px dashed var(--fp-primary-color, #3b82f6);
    }

    /* Non-image file type icons (inline SVGs) */
    .icon-pdf { color: #dc2626; }
    .icon-doc { color: #2563eb; }
    .icon-xls { color: #16a34a; }
    .icon-zip { color: #d97706; }
    .icon-video { color: #7c3aed; }
    .icon-audio { color: #0891b2; }
    .icon-generic { color: var(--fp-muted-color, #94a3b8); }
  `;
H([
  p({ type: String })
], L.prototype, "uploadUrl", 2);
H([
  p({ type: String })
], L.prototype, "deleteUrl", 2);
H([
  p({ type: String })
], L.prototype, "reorderUrl", 2);
H([
  p({ type: Boolean })
], L.prototype, "multiple", 2);
H([
  p({ type: String })
], L.prototype, "accepted", 2);
H([
  p({ type: Number })
], L.prototype, "maxSizeKb", 2);
H([
  p({ type: String })
], L.prototype, "resource", 2);
H([
  p({ type: Number })
], L.prototype, "modelId", 2);
H([
  p({ type: String })
], L.prototype, "collection", 2);
H([
  p({ type: Array })
], L.prototype, "existingMedia", 2);
H([
  c()
], L.prototype, "_files", 2);
H([
  c()
], L.prototype, "_dragover", 2);
H([
  c()
], L.prototype, "_uploading", 2);
H([
  c()
], L.prototype, "_lightboxUrl", 2);
L = H([
  k("fp-file-upload")
], L);
var da = Object.defineProperty, ca = Object.getOwnPropertyDescriptor, hr = (e, t, r, i) => {
  for (var s = i > 1 ? void 0 : i ? ca(t, r) : t, o = e.length - 1, a; o >= 0; o--)
    (a = e[o]) && (s = (i ? a(t, r, s) : a(s)) || s);
  return i && s && da(t, r, s), s;
};
const fi = ["default", "emerald", "violet", "amber"];
let Et = class extends x {
  constructor() {
    super(...arguments), this._open = !1, this._theme = pa();
  }
  render() {
    return n`
            <button
                class="theme-trigger"
                title="Color theme"
                aria-haspopup="menu"
                aria-expanded=${this._open ? "true" : "false"}
                @click=${() => {
      this._open = !this._open;
    }}
            >
                &#127912;
            </button>
            ${this._open ? n`
                    <div class="theme-menu" role="menu">
                        ${fi.map(
      (e) => n`
                                <button
                                    role="menuitem"
                                    class="theme-option ${e === this._theme ? "active" : ""}"
                                    data-theme=${e}
                                    @click=${() => this._select(e)}
                                >
                                    <span class="swatch swatch-${e}"></span>${e}
                                </button>
                            `
    )}
                    </div>
                ` : ""}
        `;
  }
  _select(e) {
    this._theme = e, this._open = !1, localStorage.setItem("fp-theme", e), this.dispatchEvent(new CustomEvent("theme-changed", { detail: { theme: e } }));
  }
};
Et.styles = w`
        :host {
            position: relative;
            display: inline-block;
        }
        .theme-trigger {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1rem;
            padding: 6px;
            line-height: 1;
            border-radius: var(--fp-radius, 6px);
            color: inherit;
        }
        .theme-trigger:hover {
            background: var(--fp-color-hover, rgba(0, 0, 0, 0.06));
        }
        .theme-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            display: flex;
            flex-direction: column;
            min-width: 140px;
            padding: 4px;
            z-index: 60;
            background: var(--fp-color-surface, #fff);
            border: 1px solid var(--fp-color-border, #e5e7eb);
            border-radius: var(--fp-radius, 6px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }
        .theme-option {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border: none;
            background: none;
            text-align: left;
            cursor: pointer;
            font-size: 0.85rem;
            color: inherit;
            border-radius: calc(var(--fp-radius, 6px) - 2px);
            text-transform: capitalize;
        }
        .theme-option:hover {
            background: var(--fp-color-hover, rgba(0, 0, 0, 0.06));
        }
        .theme-option.active {
            font-weight: 600;
        }
        .theme-option .swatch {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            flex: none;
            border: 1px solid rgba(0, 0, 0, 0.15);
        }
        .swatch-default { background: #2563eb; }
        .swatch-emerald { background: #10b981; }
        .swatch-violet { background: #8b5cf6; }
        .swatch-amber { background: #f59e0b; }
    `;
hr([
  c()
], Et.prototype, "_open", 2);
hr([
  c()
], Et.prototype, "_theme", 2);
Et = hr([
  k("fp-theme-selector")
], Et);
function pa() {
  const e = localStorage.getItem("fp-theme");
  return fi.includes(e ?? "") ? e : "default";
}
typeof document < "u" && mi(document);
export {
  m as A,
  ve as B,
  _e as C,
  Pe as D,
  Jr as E,
  L as F,
  x as G,
  w as H,
  jr as I,
  p as J,
  Me as K,
  Rs as L,
  K as M,
  je as N,
  O,
  z as P,
  c as Q,
  ye as R,
  hi as S,
  re as T,
  j as U,
  T as V,
  Ae as W,
  k as X,
  M as a,
  ne as b,
  pt as c,
  oe as d,
  ae as e,
  N as f,
  Q as g,
  g as h,
  U as i,
  be as j,
  ct as k,
  Et as l,
  Re as m,
  Te as n,
  $i as o,
  Y as p,
  X as q,
  ie as r,
  B as s,
  se as t,
  ze as u,
  ut as v,
  ht as w,
  n as x,
  nt as y,
  q as z
};
