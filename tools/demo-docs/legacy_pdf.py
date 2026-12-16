#!/usr/bin/env python3
"""Extract, edit and re-render the legacy ("generation 2") demo PDFs.

The 78 legacy PDFs (``<Brand>_<SKU>_{User-Manual_Multilingual_v1.0,
Installation-Guide_Multilingual_v1.0, 2D-Drawing_mm_A4_R01,
Sicherheitsnachtrag_de-DE_v1.0}.pdf``) come from one ReportLab template.
This tool turns one of them into an editable JSON file and renders the JSON
back into a PDF with the same look.  Output is deterministic (ReportLab
``invariant=1``).  Only reportlab, matplotlib (DejaVu font), pymupdf and pillow
are needed; there is no network access.

CLI
---
    legacy_pdf.py extract  IN.pdf  OUT.json [--assets-dir DIR]
    legacy_pdf.py render   IN.json OUT.pdf
    legacy_pdf.py selftest [--orig-dir DIR] [--only SUBSTRING] [--keep-dir DIR]

Fonts
-----
The original look is Helvetica (PDF base font).  Characters that Helvetica
(WinAnsi) cannot show (for example U+2212 minus, ohm, <=, >=) are drawn
automatically with the bundled DejaVu Sans from matplotlib, run by run.

JSON schema (``"schema": "legacy_pdf/1"``)
------------------------------------------
Top level::

    {"schema": "legacy_pdf/1",
     "doc_type": "user_manual" | "installation_guide" | "safety_addendum" | "drawing",
     "layout":   "standard" | "kit",      # "kit" = the 4 SPK-* spare part kits
     "source_file": "NordHeat_HP-ECO-45K_User-Manual_Multilingual_v1.0.pdf",
     "meta":   {...},                      # facts shown on cover/footer/title block
     "pages":  [{"blocks": [...]}, ...],   # manual, guide, addendum
     "drawing": {...}}                     # drawing only

``meta`` is the ONLY source for these texts (they are generated from it):
cover titles ``title_en``/``title_de`` + ``"<sku> <name_en>"`` + ``"<sku> <name_de>"``,
the document-ID table, the footer ``"<brand> Documentation Library"``
(override with ``footer_text``) and, for drawings, the header, title block and
the kit ``TITLE:``/``SKU:`` lines::

    "meta": {"brand": "NordHeat", "sku": "HP-ECO-45K",
             "name_en": "High-Efficiency Heat Pump 45kW",   # without SKU
             "name_de": "High-Efficiency Heat Pump 45kW",
             "title_en": "User Manual", "title_de": "Benutzerhandbuch",
             "document_id": "NordHeat-HP-ECO-45K-UM-001",
             "document_type": "User Manual", "applies_to": "Model HP-ECO-45K",
             "language": "Multilingual", "version": "v1.0",
             "release_date": "2026-02-11", "owner": "Technical Publications",
             "confidentiality": "Public demo content",
             "tagline": "Operation, maintenance, safety, and troubleshooting",
             "tagline_note": "Enthaelt auch deutsche Inhalte / Includes German content"}

Kit layout uses ``subtitle`` (instead of tagline) and no ``owner``; the
"Brand/Owner" cell shows ``brand``.  For drawings ``version`` is the revision
and ``document_id`` the drawing number.  ``pages[0].blocks`` holds what follows
the cover block on page 1 (usually nothing for manuals); each following page
starts on a new page.  Blocks::

    {"type": "heading", "level": 1|2, "text": "English"}
    {"type": "paragraph", "text": "Intended use: ..."}   # wraps automatically
    {"type": "item", "marker": "•" | "1.", "text": "..."}
    {"type": "note", "text": "...", "size": 8|9, "color": "#808080"|"#333333"}
    {"type": "table", "size": 9|10, "columns_mm": [45, 60, 65],
     "header": ["Symptom", "Possible cause", "Remedy"],
     "rows": [["Leakage", "Seal wear", "Replace seals"]]}   # cells never wrap

Every block may carry ``"gap_before": <points>`` (space above it).  The extractor
writes it only where the original differs from the built-in default spacing.
``extract --assets-dir`` also stores the saved PNG names in ``"assets"``
(embedded images, and a page image of each drawing sheet); render ignores it.

Drawing (``doc_type`` "drawing")::

    "drawing": {
      "title": "2D Dimensional Drawing", "info_line": "Units: mm   Scale: ...",
      "notes_title": "Notes", "notes": ["Material: Stainless Steel", ...],
      "sheet": "1/1",
      # kit only: "tolerance": "ISO 2768 mK", "footer_note": "Public demo ...",
      "dimension_text": {"format": "{value}" | "{label} = {value} {unit}",
                         "size": 9, "h_offset": 28.35, "v_offset": 11.34,
                         "rotate_vertical": false},
      "dimensions": [{"label": "horizontal", "value": "144", "unit": "mm",
                      "line": [136.06, 496.06, 544.25, 496.06],   # x1,y1,x2,y2
                      "line_width": 1.0, "tick_len": 17.01}],
      "shapes": [{"kind": "rect",    "box": [x0, y0, x1, y1], "width": 1.0,
                  "role": "sheet_frame"},
                 {"kind": "line",    "points": [x1, y1, x2, y2], "width": 1.0},
                 {"kind": "ellipse", "box": [x0, y0, x1, y1], "width": 1.0}]}

Coordinates are PDF points (1/72 in) from the TOP-LEFT of the A4 sheet.  The
dimension label text is built from ``label``/``value``/``unit`` with the
``format``; the dimension line and its two end ticks are drawn from ``line``.
Change a ``value`` and the printed number changes; the line length is
geometry only (schematic drawing, "do not scale").
"""

from __future__ import annotations

import argparse
import json
import os
import re
import sys
import tempfile
from dataclasses import dataclass, field
from pathlib import Path
from typing import Any, Sequence

SCHEMA = "legacy_pdf/1"
MM = 72.0 / 25.4
A4_W, A4_H = 595.2755905511812, 841.8897637795277
CELL_PAD = 6.0  # left padding of table cells (points)
GREY = "#808080"
DARK = "#333333"

# --------------------------------------------------------------------------
# Fonts: Helvetica first, DejaVu Sans for glyphs that WinAnsi does not have.
# --------------------------------------------------------------------------

_FALLBACK = {
    "Helvetica": "DejaVuSans",
    "Helvetica-Bold": "DejaVuSans-Bold",
    "Helvetica-Oblique": "DejaVuSans-Oblique",
}
_FONTS_READY = False


def register_fonts() -> None:
    """Register the DejaVu fallback fonts once (TTF files of matplotlib)."""
    global _FONTS_READY
    if _FONTS_READY:
        return
    import matplotlib
    from reportlab.pdfbase import pdfmetrics
    from reportlab.pdfbase.ttfonts import TTFont

    font_dir = Path(matplotlib.get_data_path()) / "fonts" / "ttf"
    for name in ("DejaVuSans", "DejaVuSans-Bold", "DejaVuSans-Oblique"):
        pdfmetrics.registerFont(TTFont(name, str(font_dir / f"{name}.ttf")))
    _FONTS_READY = True


def _winansi(ch: str) -> bool:
    """True when Helvetica (WinAnsi, cp1252) can draw the character."""
    try:
        ch.encode("cp1252")
    except UnicodeEncodeError:
        return False
    return True


def split_runs(text: str, font: str) -> list[tuple[str, str]]:
    """Split text into (font, chunk) runs; unsupported glyphs use DejaVu."""
    runs: list[tuple[str, str]] = []
    for ch in text:
        name = font if _winansi(ch) else _FALLBACK.get(font, "DejaVuSans")
        if runs and runs[-1][0] == name:
            runs[-1] = (name, runs[-1][1] + ch)
        else:
            runs.append((name, ch))
    return runs


def draw_runs(c: Any, x: float, y: float, text: str, font: str, size: float) -> float:
    """Draw one line of text run by run; return its width."""
    from reportlab.pdfbase.pdfmetrics import stringWidth

    for name, chunk in split_runs(text, font):
        c.setFont(name, size)
        c.drawString(x, y, chunk)
        x += stringWidth(chunk, name, size)
    return x


def text_width(text: str, font: str, size: float) -> float:
    from reportlab.pdfbase.pdfmetrics import stringWidth

    return sum(stringWidth(chunk, name, size) for name, chunk in split_runs(text, font))


def para_markup(text: str, font: str) -> str:
    """Escape text for a ReportLab Paragraph and add fallback font tags."""
    out: list[str] = []
    for name, chunk in split_runs(text, font):
        chunk = chunk.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")
        chunk = re.sub(r" {2,}", lambda m: " " + "&nbsp;" * (len(m.group()) - 1), chunk)
        out.append(chunk if name == font else f'<font name="{name}">{chunk}</font>')
    return "".join(out)


# --------------------------------------------------------------------------
# Small helpers
# --------------------------------------------------------------------------

DOC_TYPES = {
    "User-Manual": "user_manual",
    "Installation-Guide": "installation_guide",
    "2D-Drawing": "drawing",
    "Sicherheitsnachtrag": "safety_addendum",
}
STD_TITLES = {  # doc_type -> (title_en, title_de)
    "user_manual": ("User Manual", "Benutzerhandbuch"),
    "installation_guide": ("Installation Guide", "Installationsanleitung"),
    "safety_addendum": ("Sicherheitsnachtrag", None),
}
# Leading (line pitch) by font size, used to join wrapped lines into paragraphs.
LEADING = {22: 26.0, 16: 20.0, 15: 18.0, 12: 16.0, 10.5: 14.0, 9: 12.0, 8: 10.7}


def mm(value: float) -> float:
    return round(value / MM, 2)


def r2(value: float) -> float:
    return round(float(value), 2)


def doc_type_of(name: str) -> str:
    for key, doc_type in DOC_TYPES.items():
        if key in name:
            return doc_type
    raise ValueError(f"unknown legacy document type: {name}")


def name_parts(name: str) -> tuple[str, str]:
    """Return (brand, sku) from '<Brand>_<SKU>_<type>.pdf'."""
    parts = Path(name).name.split("_")
    return parts[0], parts[1]


def hex_color(value: int) -> str:
    return f"#{value:06x}"


def rgb(color: Any) -> Any:
    from reportlab.lib import colors

    return colors.HexColor(color)


# --------------------------------------------------------------------------
# Extraction: reading the PDF
# --------------------------------------------------------------------------


@dataclass
class Line:
    x: float
    y: float  # baseline, from top of the page
    size: float
    font: str
    color: int
    text: str
    direction: tuple[float, float] = (1.0, 0.0)
    chars: list[tuple[str, float]] = field(default_factory=list)  # (char, x origin)

    @property
    def bold(self) -> bool:
        return "Bold" in self.font


@dataclass
class Item:
    """One flowing element of a page with its vertical extent (for analysis)."""

    kind: str  # title, h1, h2, para, item, note, table
    top: float = 0.0
    bottom: float = 0.0
    data: dict[str, Any] = field(default_factory=dict)


def page_lines(page: Any) -> list[Line]:
    lines: list[Line] = []
    for block in page.get_text("rawdict")["blocks"]:
        for ln in block.get("lines", []):
            spans = [s for s in ln["spans"] if s["chars"]]
            if not spans:
                continue
            chars = [(c["c"], c["origin"][0]) for s in spans for c in s["chars"]]
            first = spans[0]
            lines.append(
                Line(first["origin"][0], first["origin"][1], round(first["size"], 1),
                     first["font"], first["color"], "".join(c for c, _ in chars),
                     tuple(ln["dir"]), chars)
            )
    lines.sort(key=lambda l: (round(l.y, 1), l.x))
    return lines


def _segments(page: Any) -> tuple[list[dict], list[dict]]:
    """Return (filled rectangles, straight horizontal/vertical lines)."""
    fills: list[dict] = []
    segs: list[dict] = []
    for d in page.get_drawings():
        for item in d["items"]:
            if item[0] == "re" and d.get("fill") is not None:
                r = item[1]
                fills.append({"box": (r.x0, r.y0, r.x1, r.y1), "fill": d["fill"]})
            elif item[0] == "l":
                a, b = item[1], item[2]
                segs.append({"p": (a.x, a.y, b.x, b.y), "width": d.get("width") or 0.0,
                             "color": d.get("color")})
    return fills, segs


def _is_white(color: Sequence[float]) -> bool:
    return all(c > 0.99 for c in color)


def find_tables(page: Any) -> list[dict]:
    """Find tables by their header fill rectangle and ruling lines."""
    fills, segs = _segments(page)
    tables: list[dict] = []
    for f in fills:
        x0, y0, x1, y1 = f["box"]
        if _is_white(f["fill"]) or x1 - x0 < 300:
            continue
        horiz = [s for s in segs if abs(s["p"][1] - s["p"][3]) < 0.01
                 and abs(min(s["p"][0], s["p"][2]) - x0) < 0.5
                 and abs(max(s["p"][0], s["p"][2]) - x1) < 0.5]
        black = sorted(s["p"][1] for s in horiz if s["color"] and sum(s["color"]) < 0.01)
        bottom = [y for y in black if y > y0 + 1]
        if not bottom:
            continue
        y_bottom = bottom[0]
        inner_h = sorted(s["p"][1] for s in horiz if y0 + 1 < s["p"][1] < y_bottom - 0.5
                         and not (s["color"] and sum(s["color"]) < 0.01))
        inner_v = sorted(s["p"][0] for s in segs if abs(s["p"][0] - s["p"][2]) < 0.01
                         and x0 + 1 < s["p"][0] < x1 - 1
                         and abs(min(s["p"][1], s["p"][3]) - y0) < 0.5
                         and abs(max(s["p"][1], s["p"][3]) - y_bottom) < 0.5)
        tables.append({"x0": x0, "x1": x1, "y0": y0, "y1": y_bottom,
                       "rows": [y0] + inner_h + [y_bottom],
                       "cols": [x0] + sorted(set(round(v, 2) for v in inner_v)) + [x1]})
    return sorted(tables, key=lambda t: t["y0"])


def line_cells(ln: Line, cols: list[float]) -> list[tuple[int, str]]:
    """Split a line into (column, text) parts.

    A long cell text can touch the next cell, and PyMuPDF then returns both as
    one line; the next cell is recognised by its text starting at column x + 6.
    """
    starts = [c + CELL_PAD for c in cols[:-1]]
    parts: list[tuple[int, str]] = []
    for i, (ch, x) in enumerate(ln.chars):
        hit = next((c for c, sx in enumerate(starts) if abs(x - sx) < 0.05), None)
        if not parts or (hit is not None and i > 0):
            col = hit if hit is not None else max(c for c, sx in enumerate(starts) if sx - 0.5 <= x)
            parts.append((col, ""))
        parts[-1] = (parts[-1][0], parts[-1][1] + ch)
    return parts


def table_cells(table: dict, lines: list[Line]) -> list[list[str]]:
    rows, cols = table["rows"], table["cols"]
    grid = [["" for _ in range(len(cols) - 1)] for _ in range(len(rows) - 1)]
    for ln in lines:
        for r in range(len(rows) - 1):
            if rows[r] < ln.y <= rows[r + 1]:
                for col, text in line_cells(ln, cols):
                    grid[r][col] = (grid[r][col] + " " + text).strip()
    return grid


def in_table(ln: Line, tables: list[dict]) -> bool:
    return any(t["y0"] <= ln.y <= t["y1"] for t in tables)


def group_paragraphs(lines: list[Line]) -> list[list[Line]]:
    """Join wrapped lines (same style, same x, one leading apart)."""
    groups: list[list[Line]] = []
    for ln in lines:
        if groups:
            prev = groups[-1][-1]
            lead = LEADING.get(ln.size, ln.size * 1.2)
            if (prev.size == ln.size and prev.font == ln.font and prev.color == ln.color
                    and abs(prev.x - ln.x) < 0.5 and abs(ln.y - prev.y - lead) < 0.6):
                groups[-1].append(ln)
                continue
        groups.append([ln])
    return groups


MARKER = re.compile(r"^(•|\d+\.)\s+(.*)$", re.S)


def classify(group: list[Line]) -> Item:
    first = group[0]
    text = " ".join(l.text for l in group)
    lead = LEADING.get(first.size, first.size * 1.2)
    top = first.y - first.size
    bottom = top + lead * len(group)
    if first.bold and first.size == 22:
        return Item("title", top, bottom, {"text": text})
    if first.bold and first.size == 16:
        return Item("title16", top, bottom, {"text": text})
    if first.bold and first.size == 15:
        return Item("h1", top, bottom, {"type": "heading", "level": 1, "text": text})
    if first.bold and first.size == 12:
        return Item("h2", top, bottom, {"type": "heading", "level": 2, "text": text})
    if first.size == 10.5:
        m = MARKER.match(text)
        if m:
            return Item("item", top, bottom,
                        {"type": "item", "marker": m.group(1), "text": m.group(2)})
        return Item("para", top, bottom, {"type": "paragraph", "text": text})
    return Item("note", top, bottom,
                {"type": "note", "text": text, "size": first.size, "color": hex_color(first.color)})


def table_item(table: dict, lines: list[Line]) -> Item:
    grid = table_cells(table, [l for l in lines if table["y0"] <= l.y <= table["y1"]])
    inner = [l for l in lines if table["y0"] <= l.y <= table["y1"]]
    size = inner[0].size if inner else 9
    data = {"type": "table", "size": size,
            "columns_mm": [mm(b - a) for a, b in zip(table["cols"], table["cols"][1:])],
            "header": grid[0], "rows": grid[1:]}
    return Item("table", table["y0"], table["y1"], data)


def page_items(page: Any, skip_footer: bool = True) -> list[Item]:
    """Ordered flowing items of a page (header/footer lines removed)."""
    lines = page_lines(page)
    if skip_footer:
        lines = [l for l in lines if not (l.y > 800 and l.size == 9 and l.color == 0x808080)]
    tables = find_tables(page)
    free = [l for l in lines if not in_table(l, tables)]
    items = [classify(g) for g in group_paragraphs(free)]
    items += [table_item(t, lines) for t in tables]
    return sorted(items, key=lambda i: i.top)


# ---- document level -------------------------------------------------------

ID_LABELS = {
    "Document ID": "document_id", "Document type": "document_type", "Document Type": "document_type",
    "Applies to": "applies_to", "Language": "language", "Version": "version",
    "Release date": "release_date", "Owner": "owner", "Brand": "brand",
    "Brand/Owner": "brand", "Confidentiality": "confidentiality",
}


def read_id_table(grid: list[list[str]]) -> dict[str, str]:
    meta: dict[str, str] = {}
    for row in [grid[0]] + grid[1:]:
        for i in range(0, len(row) - 1, 2):
            if row[i] in ID_LABELS:
                meta[ID_LABELS[row[i]]] = row[i + 1]
    return meta


def _name_without_sku(text: str, sku: str) -> str:
    return text[len(sku) + 1:] if text.startswith(sku + " ") else text


def read_cover_standard(items: list[Item], doc_type: str, sku: str) -> tuple[dict, list[Item]]:
    """Consume the cover (title lines .. id table) of a standard layout."""
    meta: dict[str, Any] = {}
    title_en, title_de = STD_TITLES[doc_type]
    table_at = next(i for i, it in enumerate(items) if it.kind == "table")
    head, rest = items[:table_at], items[table_at:]
    titles = [it for it in head if it.kind == "title"]
    # Title lines were merged into one item; they are plain paragraphs, so split again.
    lines = titles[0].data["lines"] if titles else []
    if title_de and title_de in lines:
        cut = lines.index(title_de)
        en_name, de_name = lines[1:cut], lines[cut + 1:]
    else:
        en_name, de_name = lines[1:], []
    meta["title_en"], meta["title_de"] = lines[0], title_de
    meta["name_en"] = _name_without_sku(" ".join(en_name), sku)
    if title_de:
        meta["name_de"] = _name_without_sku(" ".join(de_name), sku)
    others = [it for it in head if it.kind not in ("title",)]
    texts = [it for it in others if it.kind in ("para", "note")]
    para = [t for t in texts if t.kind == "para"]
    note = [t for t in texts if t.kind == "note"]
    if para:
        meta["tagline"] = para[0].data["text"]
    if note:
        meta["tagline_note"] = note[0].data["text"]
    table = rest[0]
    meta.update(read_id_table([table.data["header"]] + table.data["rows"]))
    rest = rest[1:]
    if rest and rest[0].kind == "note" and rest[0].data["text"].startswith("Confidentiality:"):
        meta["confidentiality"] = rest[0].data["text"].split(":", 1)[1].strip()
        rest = rest[1:]
    return meta, rest


def read_cover_kit(items: list[Item], sku: str) -> tuple[dict, list[Item]]:
    table_at = next(i for i, it in enumerate(items) if it.kind == "table")
    head, rest = items[:table_at], items[table_at:]
    titles = [it for it in head if it.kind == "title16"]
    meta: dict[str, Any] = {}
    en, de = titles[1].data["text"].split(" / ")
    meta["title_en"], meta["title_de"] = en, de
    sub = next(it for it in head if it.kind == "para").data["text"]
    meta["subtitle"] = sub
    meta["name_en"] = re.sub(r"\s*\(" + re.escape(sku) + r"\)$", "", sub)
    meta.update(read_id_table([rest[0].data["header"]] + rest[0].data["rows"]))
    return meta, rest[1:]


def split_title_lines(page: Any, items: list[Item]) -> None:
    """Replace merged 22 pt title items by their individual lines (in item data)."""
    lines = [l.text for l in page_lines(page) if l.bold and l.size == 22]
    for it in items:
        if it.kind == "title":
            it.data["lines"] = lines


def extract_document(path: Path) -> dict[str, Any]:
    import pymupdf

    doc = pymupdf.open(str(path))
    brand_f, sku = name_parts(path.name)
    doc_type = doc_type_of(path.name)
    if doc_type == "drawing":
        return extract_drawing(doc, path)
    kit = "SPK-" in sku
    layout = "kit" if kit else "standard"
    skip = not kit
    first_items = page_items(doc[0], skip_footer=skip)
    split_title_lines(doc[0], first_items)
    if kit:
        meta, rest = read_cover_kit(first_items, sku)
    else:
        meta, rest = read_cover_standard(first_items, doc_type, sku)
    meta = {"brand": meta.pop("brand", brand_f), "sku": sku, **meta}
    cover_bottom = first_items[len(first_items) - len(rest) - 1].bottom
    pages = [{"blocks": blocks_with_gaps(rest, layout, cover_last_kind(meta, layout), cover_bottom)}]
    for page in list(doc)[1:]:
        pages.append({"blocks": blocks_with_gaps(page_items(page, skip), layout, None)})
    footer = next((l.text for l in page_lines(doc[0]) if l.y > 800 and l.size == 9), None)
    if footer and footer != f"{meta['brand']} Documentation Library":
        meta["footer_text"] = footer
    return {"schema": SCHEMA, "doc_type": doc_type, "layout": layout,
            "source_file": path.name, "meta": ordered_meta(meta), "pages": pages}


def blocks_with_gaps(items: list[Item], layout: str, prev_kind: str | None,
                     prev_bottom: float | None = None) -> list[dict]:
    """Items -> JSON blocks; "gap_before" is written only if it differs from the default."""
    blocks: list[dict] = []
    for it in items:
        block = dict(it.data)
        if prev_kind is not None:
            default = default_gap(layout, prev_kind, it.kind)
            if prev_bottom is not None and abs((it.top - prev_bottom) - default) > 0.2:
                block["gap_before"] = r2(it.top - prev_bottom)
        blocks.append(block)
        prev_kind, prev_bottom = it.kind, it.bottom
    return blocks


META_ORDER = ["brand", "sku", "name_en", "name_de", "title_en", "title_de", "document_id",
              "document_type", "applies_to", "language", "version", "release_date", "owner",
              "confidentiality", "tagline", "tagline_note", "subtitle", "footer_text"]


def ordered_meta(meta: dict[str, Any]) -> dict[str, Any]:
    return {k: meta[k] for k in META_ORDER if k in meta and meta[k] is not None}


# ---- drawings ---------------------------------------------------------------

DIM_TEXT = {
    "standard": {"format": "{value}", "size": 9.0, "h_offset": 28.35, "v_offset": 11.34,
                 "rotate_vertical": False},
    "kit": {"format": "{label} = {value} {unit}", "size": 8.5, "h_offset": -4.25,
            "v_offset": 5.67, "rotate_vertical": True},
}


def _drawing_primitives(page: Any) -> list[dict]:
    prims: list[dict] = []
    for d in page.get_drawings():
        w = r2(d.get("width") or 1.0)
        items = d["items"]
        if len(items) == 1 and items[0][0] == "re":
            r = items[0][1]
            prims.append({"kind": "rect", "box": [r2(r.x0), r2(r.y0), r2(r.x1), r2(r.y1)], "width": w})
        elif len(items) == 1 and items[0][0] == "l":
            a, b = items[0][1], items[0][2]
            prims.append({"kind": "line", "points": [r2(a.x), r2(a.y), r2(b.x), r2(b.y)], "width": w})
        elif items and all(i[0] == "c" for i in items):
            xs = [p.x for i in items for p in i[1:]]
            ys = [p.y for i in items for p in i[1:]]
            prims.append({"kind": "ellipse", "box": [r2(min(xs)), r2(min(ys)), r2(max(xs)), r2(max(ys))],
                          "width": w})
        else:
            raise ValueError(f"unsupported drawing item {[i[0] for i in items]}")
    return prims


def _is_tick(prim: dict, x: float, y: float, vertical_main: bool) -> bool:
    if prim["kind"] != "line":
        return False
    x1, y1, x2, y2 = prim["points"]
    length = abs(y2 - y1) if not vertical_main else abs(x2 - x1)
    straight = abs(x1 - x2) < 0.01 if not vertical_main else abs(y1 - y2) < 0.01
    cx, cy = (x1 + x2) / 2, (y1 + y2) / 2
    return straight and 16 < length < 18 and abs(cx - x) < 0.02 and abs(cy - y) < 0.02


def split_dimensions(prims: list[dict]) -> tuple[list[dict], list[dict]]:
    """Find (line + two end ticks) groups; return (dimension geometry, other shapes)."""
    used: set[int] = set()
    dims: list[dict] = []
    for i, p in enumerate(prims):
        if p["kind"] != "line" or i in used:
            continue
        x1, y1, x2, y2 = p["points"]
        horizontal, vertical = abs(y1 - y2) < 0.01, abs(x1 - x2) < 0.01
        if not (horizontal or vertical) or max(abs(x2 - x1), abs(y2 - y1)) < 30:
            continue
        ticks = []
        for end in ((x1, y1), (x2, y2)):
            hit = next((j for j, q in enumerate(prims)
                        if j not in used and j != i and _is_tick(q, end[0], end[1], vertical)), None)
            ticks.append(hit)
        if None in ticks:
            continue
        used.update([i, *ticks])
        tick = prims[ticks[0]]["points"]
        dims.append({"line": p["points"], "line_width": p["width"],
                     "tick_len": r2(abs(tick[3] - tick[1]) if horizontal else abs(tick[2] - tick[0]))})
    shapes = [p for i, p in enumerate(prims) if i not in used]
    return dims, shapes


def dim_text_pos(dim: dict, cfg: dict) -> tuple[float, float, bool]:
    """Return (x, y, rotated) of the dimension text anchor (center for horizontal)."""
    x1, y1, x2, y2 = dim["line"]
    if abs(y1 - y2) < 0.01:
        return (x1 + x2) / 2, y1 + cfg["h_offset"], False
    return x1 + cfg["v_offset"], (y1 + y2) / 2, cfg["rotate_vertical"]


def tag_roles(layout: str, shapes: list[dict]) -> None:
    """Add a descriptive role to the sheet frame, views and title block."""
    if not shapes:
        return
    shapes[0]["role"] = "sheet_frame"
    rects = [s for s in shapes if s["kind"] == "rect"]
    if layout == "standard":
        for s in shapes[1:]:
            s["role"] = "title_block" if s is rects[-1] else "view"
    else:
        shapes[0]["role"] = "sheet_border"
        for s in shapes[1:]:
            s["role"] = "sheet_frame" if s is shapes[1] else "view"
        for s in rects[-1:]:
            s["role"] = "title_block"


def extract_drawing(doc: Any, path: Path) -> dict[str, Any]:
    page = doc[0]
    brand_f, sku = name_parts(path.name)
    lines = page_lines(page)
    kit = any(l.text == "NOTES" for l in lines)
    layout = "kit" if kit else "standard"
    cfg = dict(DIM_TEXT[layout])
    dims_geo, shapes = split_dimensions(_drawing_primitives(page))
    tag_roles(layout, shapes)
    dims: list[dict] = []
    for geo in dims_geo:
        match = _match_dimension_text(geo, lines, cfg)
        dims.append(_dimension(geo, match.text, kit))
    horizontal_first = sorted(dims, key=lambda d: 0 if d["line"][1] == d["line"][3] else 1)
    if not kit:
        names = iter(["horizontal", "vertical"])
        for d in horizontal_first:
            d["label"] = next(names, "extra")
    drawing, meta = (_read_drawing_kit(lines, brand_f, sku) if kit
                     else _read_drawing_standard(lines, brand_f, sku))
    drawing["dimension_text"] = cfg
    drawing["dimensions"] = dims
    drawing["shapes"] = shapes
    return {"schema": SCHEMA, "doc_type": "drawing", "layout": layout, "source_file": path.name,
            "meta": ordered_meta(meta), "drawing": drawing}


def _match_dimension_text(geo: dict, lines: list[Line], cfg: dict) -> Line:
    """Find the printed label of a dimension: the text nearest to its anchor."""
    ax, ay, rotated = dim_text_pos(geo, cfg)
    horizontal = abs(geo["line"][1] - geo["line"][3]) < 0.01

    def distance(l: Line) -> float:
        w = text_width(l.text, FONT_REG, l.size)
        if rotated:
            return abs(l.x - ax) + abs(l.y - (ay + w / 2)) if l.direction[1] == -1 else 1e9
        if horizontal:
            return abs(l.y - ay) + abs(l.x - (ax - w / 2))
        return abs(l.x - ax) + abs(l.y - ay)

    cands = [l for l in lines if l.size == cfg["size"] and DIM_TEXT_RE.fullmatch(l.text)]
    best = min(cands, key=distance)
    if distance(best) > 2.0:
        raise ValueError(f"no label found for dimension {geo['line']}")
    return best


DIM_TEXT_RE = re.compile(r"(?:\w+ = )?[\d.,]+(?: \w+)?")


DIM_PARTS_RE = re.compile(r"(?:(\w+) = )?([\d.,]+)(?: (\w+))?")


def _dimension(geo: dict, text: str, kit: bool) -> dict:
    m = DIM_PARTS_RE.fullmatch(text)
    label, value, unit = m.group(1) or "", m.group(2), m.group(3) or "mm"
    return {"label": label, "value": value, "unit": unit, "line": geo["line"],
            "line_width": geo["line_width"], "tick_len": geo["tick_len"]}


def _find(lines: list[Line], prefix: str) -> str:
    for l in lines:
        if l.text.startswith(prefix):
            return l.text[len(prefix):].strip()
    return ""


def _read_drawing_standard(lines: list[Line], brand_f: str, sku: str) -> tuple[dict, dict]:
    title = next(l.text for l in lines if l.bold and l.size == 16)
    sub = next(l.text for l in lines if l.size == 12)
    brand, sku_s, name = re.match(r"^(.*?)  (.*?)  (.*)$", sub).groups()
    info = next(l.text for l in lines if l.size == 9 and l.color == 0x808080)
    notes = [l.text for l in lines if l.size == 9 and l.color == 0 and abs(l.x - 136.06) < 0.5]
    notes_title = next(l.text for l in lines if l.bold and l.size == 10)
    meta = {"brand": brand, "sku": sku_s, "name_en": name,
            "document_id": _find(lines, "Drawing No:"), "version": _find(lines, "Rev:"),
            "release_date": _find(lines, "Date:")}
    drawing = {"title": title, "info_line": info, "notes_title": notes_title, "notes": notes,
               "sheet": _find(lines, "Sheet:")}
    return drawing, meta


def _read_drawing_kit(lines: list[Line], brand_f: str, sku: str) -> tuple[dict, dict]:
    head = next(l.text for l in lines if l.bold and l.size == 14)
    brand, sku_s = head.split(" - ", 1)
    title = next(l.text for l in lines if l.size == 11)
    notes_title = next(l.text for l in lines if l.text == "NOTES")
    notes = [l.text for l in lines if l.size == 8.8]
    name = _find(lines, "TITLE:")
    name = re.sub(r" - 2D Dimensional Drawing$", "", name)
    meta = {"brand": brand, "sku": sku_s, "name_en": name,
            "document_id": _find(lines, "DWG NO.:"), "version": _find(lines, "REV:"),
            "release_date": _find(lines, "DATE:")}
    drawing = {"title": title, "notes_title": notes_title, "notes": notes,
               "tolerance": _find(lines, "Tolerance:"), "sheet": _find(lines, "SHEET:"),
               "footer_note": next((l.text for l in lines if "Oblique" in l.font), "")}
    return drawing, meta


# --------------------------------------------------------------------------
# Extraction: assets
# --------------------------------------------------------------------------


def save_assets(pdf: Path, assets_dir: Path, data: dict[str, Any]) -> list[str]:
    """Save embedded images and, for drawings, a PNG of the sheet."""
    import pymupdf

    assets_dir.mkdir(parents=True, exist_ok=True)
    saved: list[str] = []
    doc = pymupdf.open(str(pdf))
    for page in doc:
        for n, img in enumerate(page.get_images(full=True), 1):
            pix = pymupdf.Pixmap(doc, img[0])
            if pix.n - pix.alpha >= 4:
                pix = pymupdf.Pixmap(pymupdf.csRGB, pix)
            out = assets_dir / f"{pdf.stem}_p{page.number + 1}_img{n}.png"
            pix.save(str(out))
            saved.append(out.name)
    if data["doc_type"] == "drawing":
        out = assets_dir / f"{pdf.stem}_sheet.png"
        doc[0].get_pixmap(dpi=100).save(str(out))
        saved.append(out.name)
    return saved


# --------------------------------------------------------------------------
# Rendering
# --------------------------------------------------------------------------


@dataclass(frozen=True)
class LayoutSpec:
    left: float
    right: float
    top: float
    bottom: float
    pad_v: float  # table cell top/bottom padding
    box_width: float
    grid_width: float
    grid_color: Any
    header_fill: str
    id_widths_mm: tuple[float, ...]
    footer: bool


LAYOUTS = {
    "standard": LayoutSpec(18 * MM, 18 * MM, 18 * MM, 18 * MM, 3, 0.6, 0.3, (0.502, 0.502, 0.502),
                           "#F5F5F5", (25, 60, 25, 60), True),
    "kit": LayoutSpec(18 * MM, 18 * MM, 16 * MM, 12 * MM, 4, 0.8, 0.4, (0.4, 0.4, 0.4),
                      "#F2F4F7", (28, 62, 28, 62), False),
}

# Vertical gap (points) between the bottom of one flowable and the top of the
# next one, by (previous kind, next kind).  Measured from the 78 originals; a
# block may override it with "gap_before" (the extractor writes that field only
# where the original differs from this table).
GAPS: dict[str, dict[tuple[str, str], float]] = {
    "standard": {
        ("title", "title"): 0, ("title", "tagline"): 10, ("tagline", "tagnote"): 6,
        ("tagline", "idtable"): 8, ("tagnote", "idtable"): 8, ("idtable", "conf"): 16,
        ("idtable", "h1"): 20, ("idtable", "note"): 16,
        ("h1", "h2"): 8, ("h1", "item"): 6, ("h1", "para"): 6, ("h1", "table"): 6,
        ("h2", "item"): 4, ("h2", "para"): 4, ("h2", "table"): 2,
        ("item", "h1"): 18, ("item", "h2"): 16, ("item", "item"): 6,
        ("para", "h1"): 18, ("para", "h2"): 8, ("para", "para"): 12, ("para", "note"): 12,
        ("table", "h1"): 20, ("table", "h2"): 18,
    },
    "kit": {
        ("title16", "title16"): 8, ("title16", "tagline"): 8, ("tagline", "idtable"): 8,
        ("idtable", "h2"): 18, ("h2", "item"): 5, ("h2", "para"): 5, ("h2", "table"): 3,
        ("item", "h2"): 8, ("item", "item"): 6, ("item", "note"): 16, ("para", "h2"): 8,
        ("table", "h2"): 8, ("table", "note"): 16,
    },
}
DEFAULT_GAP = 6.0


def default_gap(layout: str, prev: str, nxt: str) -> float:
    return GAPS[layout].get((prev, nxt), DEFAULT_GAP)


def block_kind(block: dict[str, Any]) -> str:
    """Kind of a JSON block, as used in the GAPS table."""
    t = block["type"]
    if t == "heading":
        return "h1" if block.get("level", 2) == 1 else "h2"
    return {"paragraph": "para", "item": "item", "note": "note", "table": "table"}[t]


def cover_last_kind(meta: dict[str, Any], layout: str) -> str:
    return "conf" if layout == "standard" and meta.get("confidentiality") else "idtable"


FONT_BOLD, FONT_REG, FONT_OBL = "Helvetica-Bold", "Helvetica", "Helvetica-Oblique"


def make_grid_class() -> type:
    """Build the GridTable flowable (needs reportlab, so it is created lazily)."""
    from reportlab.platypus import Flowable

    class GridTable(Flowable):
        """Ruled table; cell text is one line that never wraps or clips (like the originals)."""

        def __init__(self, spec: LayoutSpec, widths: list[float], header: list[str] | None,
                     rows: list[list[str]], size: float, shade_rest: bool = False) -> None:
            super().__init__()
            self.hAlign = "CENTER"
            self.spec, self.widths, self.size, self.shade_rest = spec, widths, size, shade_rest
            self.rows = ([header] if header is not None else []) + rows
            self.has_header = header is not None
            self.row_h = size * 1.2 + 2 * spec.pad_v

        def wrap(self, avail_w: float, avail_h: float) -> tuple[float, float]:
            self.width, self.height = sum(self.widths), self.row_h * len(self.rows)
            return self.width, self.height

        def draw(self) -> None:
            c, sp, h = self.canv, self.spec, self.height
            c.setFillColor(rgb(sp.header_fill))
            c.rect(0, h - self.row_h, self.width, self.row_h, stroke=0, fill=1)
            if self.shade_rest and len(self.rows) > 1:
                c.setFillColor(rgb("#FFFFFF"))
                c.rect(0, 0, self.width, h - self.row_h, stroke=0, fill=1)
            c.setStrokeColor(rgb("#000000"))
            c.setLineWidth(sp.box_width)
            c.rect(0, 0, self.width, h, stroke=1, fill=0)
            c.setStrokeColor(sp.grid_color)
            c.setLineWidth(sp.grid_width)
            for r in range(1, len(self.rows)):
                c.line(0, h - r * self.row_h, self.width, h - r * self.row_h)
            x = 0.0
            for w in self.widths[:-1]:
                x += w
                c.line(x, 0, x, h)
            self.draw_text()

        def draw_text(self) -> None:
            c = self.canv
            c.setFillColor(rgb("#000000"))
            for r, row in enumerate(self.rows):
                font = FONT_BOLD if (r == 0 and self.has_header) else FONT_REG
                y = self.height - r * self.row_h - self.spec.pad_v - self.size
                x = 0.0
                for text, w in zip(row, self.widths):
                    draw_runs(c, x + CELL_PAD, y, text, font, self.size)
                    x += w

    return GridTable


@dataclass
class Piece:
    """A flowable with the kind used to look up the gap before it."""

    kind: str
    flowable: Any
    gap: float | None = None  # explicit gap before this piece (from "gap_before")


class DocBuilder:
    def __init__(self, data: dict[str, Any]) -> None:
        register_fonts()
        self.data = data
        self.meta = data["meta"]
        self.layout = data["layout"]
        self.spec = LAYOUTS[self.layout]
        self.GridTable = make_grid_class()

    # -- styles -----------------------------------------------------------
    def style(self, font: str, size: float, leading: float, align: int = 0,
              color: str = "#000000") -> Any:
        from reportlab.lib.styles import ParagraphStyle

        return ParagraphStyle(f"s{font}{size}{align}{color}", fontName=font, fontSize=size,
                              leading=leading, alignment=align, textColor=rgb(color),
                              spaceBefore=0, spaceAfter=0)

    def para(self, kind: str, text: str, font: str, size: float, align: int = 0,
             color: str = "#000000") -> Piece:
        from reportlab.platypus import Paragraph

        lead = LEADING.get(size, size * 1.2)
        st = self.style(font, size, lead, align, color)
        return Piece(kind, Paragraph(para_markup(text, font), st))

    # -- table ---------------------------------------------------------------
    def table(self, kind: str, header: list[str] | None, rows: list[list[str]], widths_mm: list[float],
              size: float) -> Piece:
        widths = [w * MM for w in widths_mm]
        shade_rest = self.layout == "kit" and kind == "idtable"
        return Piece(kind, self.GridTable(self.spec, widths, header, rows, size, shade_rest))

    # -- cover --------------------------------------------------------------
    def id_rows(self) -> list[list[str]]:
        m = self.meta
        g = lambda k: str(m.get(k, ""))  # noqa: E731
        if self.layout == "kit":
            return [["Document ID", g("document_id"), "Document Type", g("document_type")],
                    ["Applies to", g("applies_to"), "Language", g("language")],
                    ["Version", g("version"), "Release date", g("release_date")],
                    ["Brand/Owner", g("brand"), "Confidentiality", g("confidentiality")]]
        return [["Document ID", g("document_id"), "Document type", g("document_type")],
                ["Applies to", g("applies_to"), "Language", g("language")],
                ["Version", g("version"), "Release date", g("release_date")],
                ["Owner", g("owner"), "Brand", g("brand")]]

    def cover(self) -> list[Piece]:
        m, sku = self.meta, self.meta["sku"]
        pieces: list[Piece] = []
        if self.layout == "kit":
            pieces.append(self.para("title16", m["brand"], FONT_BOLD, 16))
            pieces.append(self.para("title16", f"{m['title_en']} / {m['title_de']}", FONT_BOLD, 16))
            pieces.append(self.para("tagline", m["subtitle"], FONT_REG, 10.5))
        else:
            pieces.append(self.para("title", m["title_en"], FONT_BOLD, 22, align=1))
            pieces.append(self.para("title", f"{sku} {m['name_en']}", FONT_BOLD, 22, align=1))
            if m.get("title_de"):
                pieces.append(self.para("title", m["title_de"], FONT_BOLD, 22, align=1))
                pieces.append(self.para("title", f"{sku} {m.get('name_de', m['name_en'])}",
                                        FONT_BOLD, 22, align=1))
            if m.get("tagline"):
                pieces.append(self.para("tagline", m["tagline"], FONT_REG, 10.5))
            if m.get("tagline_note"):
                pieces.append(self.para("tagnote", m["tagline_note"], FONT_REG, 9, color=GREY))
        pieces.append(self.table("idtable", None, self.id_rows(), list(self.spec.id_widths_mm), 9))
        if self.layout == "standard" and m.get("confidentiality"):
            pieces.append(self.para("conf", f"Confidentiality: {m['confidentiality']}", FONT_REG, 9,
                                    color=GREY))
        return pieces

    # -- blocks -------------------------------------------------------------
    def block(self, b: dict[str, Any]) -> Piece:
        piece = self._block(b)
        piece.gap = b.get("gap_before")
        return piece

    def _block(self, b: dict[str, Any]) -> Piece:
        t = b["type"]
        if t == "heading":
            level = b.get("level", 2)
            return self.para("h1" if level == 1 else "h2", b["text"], FONT_BOLD, 15 if level == 1 else 12)
        if t == "paragraph":
            return self.para("para", b["text"], FONT_REG, 10.5)
        if t == "item":
            return self.para("item", f"{b['marker']} {b['text']}", FONT_REG, 10.5)
        if t == "note":
            return self.para("note", b["text"], FONT_REG, b.get("size", 9), color=b.get("color", GREY))
        if t == "table":
            return self.table("table", b["header"], b["rows"], b["columns_mm"], b.get("size", 9))
        raise ValueError(f"unknown block type: {t}")

    # -- story --------------------------------------------------------------
    def with_gaps(self, pieces: list[Piece]) -> list[Any]:
        from reportlab.platypus import Spacer

        out: list[Any] = []
        prev: str | None = None
        for p in pieces:
            if prev is not None:
                gap = p.gap if p.gap is not None else default_gap(self.layout, prev, p.kind)
                out.append(Spacer(1, gap))
            out.append(p.flowable)
            prev = p.kind
        return out

    def story(self) -> list[Any]:
        from reportlab.platypus import PageBreak

        out: list[Any] = []
        for n, page in enumerate(self.data["pages"]):
            pieces = (self.cover() if n == 0 else []) + [self.block(b) for b in page["blocks"]]
            if n:
                out.append(PageBreak())
            out.extend(self.with_gaps(pieces))
        return out

    # -- page furniture -----------------------------------------------------
    def on_page(self, canv: Any, doc: Any) -> None:
        if not self.spec.footer:
            return
        text = self.meta.get("footer_text") or f"{self.meta['brand']} Documentation Library"
        canv.setFillColor(rgb(GREY))
        draw_runs(canv, 18 * MM, 12 * MM, text, FONT_REG, 9)
        label = f"Page {canv.getPageNumber()}"
        draw_runs(canv, A4_W - 18 * MM - text_width(label, FONT_REG, 9), 12 * MM, label, FONT_REG, 9)

    def build(self, out: Path) -> None:
        from reportlab.lib.pagesizes import A4
        from reportlab.platypus import SimpleDocTemplate

        sp = self.spec
        doc = SimpleDocTemplate(str(out), pagesize=A4, leftMargin=sp.left, rightMargin=sp.right,
                                topMargin=sp.top, bottomMargin=sp.bottom, invariant=1)
        story = self.story()
        doc.build(story, onFirstPage=self.on_page, onLaterPages=self.on_page)
        expected = len(self.data["pages"])
        if doc.page != expected:
            print(f"warning: {out.name}: content needs {doc.page} pages, JSON has {expected}",
                  file=sys.stderr)


# ---- drawing renderer ----------------------------------------------------------


class DrawingCanvas:
    """Draw with top-left coordinates on an A4 ReportLab canvas."""

    def __init__(self, canv: Any) -> None:
        self.c = canv

    def y(self, y: float) -> float:
        return A4_H - y

    def text(self, x: float, y: float, text: str, font: str, size: float, color: str = "#000000",
             center: bool = False, rotate: bool = False) -> None:
        c = self.c
        c.saveState()
        c.setFillColor(rgb(color))
        width = text_width(text, font, size)
        if rotate:
            c.translate(x, self.y(y))
            c.rotate(90)
            draw_runs(c, -width / 2 if center else 0, 0, text, font, size)
        else:
            draw_runs(c, x - width / 2 if center else x, self.y(y), text, font, size)
        c.restoreState()

    def line(self, x1: float, y1: float, x2: float, y2: float, width: float) -> None:
        self.c.setLineWidth(width)
        self.c.line(x1, self.y(y1), x2, self.y(y2))

    def shape(self, s: dict[str, Any]) -> None:
        c = self.c
        c.setLineWidth(s.get("width", 1.0))
        if s["kind"] == "rect":
            x0, y0, x1, y1 = s["box"]
            c.rect(x0, self.y(y1), x1 - x0, y1 - y0, stroke=1, fill=0)
        elif s["kind"] == "ellipse":
            x0, y0, x1, y1 = s["box"]
            c.ellipse(x0, self.y(y1), x1, self.y(y0), stroke=1, fill=0)
        elif s["kind"] == "line":
            self.line(*s["points"], s.get("width", 1.0))
        else:
            raise ValueError(f"unknown shape kind: {s['kind']}")

    def dimension(self, d: dict[str, Any], cfg: dict[str, Any]) -> None:
        x1, y1, x2, y2 = d["line"]
        w, tick = d.get("line_width", 1.0), d.get("tick_len", 17.01) / 2
        self.line(x1, y1, x2, y2, w)
        horizontal = abs(y1 - y2) < 0.01
        for px, py in ((x1, y1), (x2, y2)):
            if horizontal:
                self.line(px, py + tick, px, py - tick, w)
            else:
                self.line(px - tick, py, px + tick, py, w)
        label = cfg["format"].format(label=d.get("label", ""), value=d["value"], unit=d.get("unit", ""))
        if horizontal:
            self.text((x1 + x2) / 2, y1 + cfg["h_offset"], label, FONT_REG, cfg["size"], center=True)
        elif cfg["rotate_vertical"]:
            self.text(x1 + cfg["v_offset"], (y1 + y2) / 2, label, FONT_REG, cfg["size"], center=True,
                      rotate=True)
        else:
            self.text(x1 + cfg["v_offset"], (y1 + y2) / 2, label, FONT_REG, cfg["size"])


def render_drawing(data: dict[str, Any], out: Path) -> None:
    from reportlab.lib.pagesizes import A4
    from reportlab.pdfgen import canvas

    register_fonts()
    m, d = data["meta"], data["drawing"]
    c = canvas.Canvas(str(out), pagesize=A4, invariant=1)
    dc = DrawingCanvas(c)
    c.setStrokeColor(rgb("#000000"))
    kit = data["layout"] == "kit"
    (_drawing_header_kit if kit else _drawing_header_standard)(dc, m, d)
    for s in d["shapes"]:
        dc.shape(s)
    for dim in d["dimensions"]:
        dc.dimension(dim, d["dimension_text"])
    (_drawing_body_kit if kit else _drawing_body_standard)(dc, m, d)
    c.showPage()
    c.save()


def _drawing_header_standard(dc: DrawingCanvas, m: dict, d: dict) -> None:
    dc.text(51.02, 56.69, d["title"], FONT_BOLD, 16)
    dc.text(51.02, 79.37, f"{m['brand']}  {m['sku']}  {m['name_en']}", FONT_REG, 12)
    dc.text(51.02, 99.21, d["info_line"], FONT_REG, 9, color=GREY)


def _drawing_body_standard(dc: DrawingCanvas, m: dict, d: dict) -> None:
    dc.text(136.06, 623.62, d["notes_title"], FONT_BOLD, 10)
    for n, line in enumerate(d["notes"]):
        dc.text(136.06, 646.3 + n * 12.756, line, FONT_REG, 9)
    block = [f"Drawing No: {m['document_id']}", f"Rev: {m['version']}",
             f"Date: {m['release_date']}", f"Sheet: {d['sheet']}"]
    for n, line in enumerate(block):
        dc.text(297.64, 651.97 + n * 17.01, line, FONT_REG, 8)


def _drawing_header_kit(dc: DrawingCanvas, m: dict, d: dict) -> None:
    dc.text(51.02, 62.36, f"{m['brand']} - {m['sku']}", FONT_BOLD, 14)
    dc.text(51.02, 82.2, d["title"], FONT_REG, 11)


def _drawing_body_kit(dc: DrawingCanvas, m: dict, d: dict) -> None:
    dc.text(334.49, 130.39, d["notes_title"], FONT_BOLD, 10)
    for n, line in enumerate(d["notes"]):
        dc.text(334.49, 147.4 + n * 14.74, line, FONT_REG, 8.8)
    dc.text(62.36, 709.37, f"TITLE: {m['name_en']} - 2D Dimensional Drawing", FONT_BOLD, 10)
    dc.text(62.36, 737.72, f"SKU: {m['sku']}", FONT_REG, 9)
    dc.text(62.36, 760.39, f"Tolerance: {d['tolerance']}", FONT_REG, 9)
    dc.text(368.16, 709.37, f"DWG NO.: {m['document_id']}", FONT_REG, 9)
    dc.text(368.16, 737.72, f"REV: {m['version']}", FONT_REG, 9)
    dc.text(368.16, 760.39, f"DATE: {m['release_date']}", FONT_REG, 9)
    dc.text(368.16, 779.53, f"SHEET: {d['sheet']}", FONT_REG, 9)
    dc.text(51.02, 813.54, d["footer_note"], FONT_OBL, 8)


def render_document(data: dict[str, Any], out: Path) -> None:
    if data.get("schema") != SCHEMA:
        raise ValueError(f"unsupported schema: {data.get('schema')}")
    if data["doc_type"] == "drawing":
        render_drawing(data, out)
    else:
        DocBuilder(data).build(out)


# --------------------------------------------------------------------------
# Self test
# --------------------------------------------------------------------------


def page_texts(pdf: Path) -> list[str]:
    import pymupdf

    return [p.get_text() for p in pymupdf.open(str(pdf))]


def span_origins(pdf: Path) -> list[list[tuple[float, float]]]:
    import pymupdf

    result = []
    for page in pymupdf.open(str(pdf)):
        pts = [(s["origin"][0], s["origin"][1]) for b in page.get_text("dict")["blocks"]
               for l in b.get("lines", []) for s in l["spans"] if s["text"].strip()]
        result.append(sorted(pts, key=lambda p: (round(p[1], 1), p[0])))
    return result


def max_shift(a: list[list[tuple]], b: list[list[tuple]]) -> float:
    worst = 0.0
    for pa, pb in zip(a, b):
        if len(pa) != len(pb):
            return 999.0
        for (x1, y1), (x2, y2) in zip(pa, pb):
            worst = max(worst, abs(x1 - x2), abs(y1 - y2))
    return worst


def is_legacy(name: str) -> bool:
    return bool(re.fullmatch(
        r"[^_]+_[^_]+_(User-Manual_Multilingual_v1\.0|Installation-Guide_Multilingual_v1\.0|"
        r"2D-Drawing_mm_A4_R01|Sicherheitsnachtrag_de-DE_v1\.0)\.pdf", name))


def selftest(orig_dir: Path, only: str | None, keep: Path | None, verbose: bool = False) -> int:
    files = sorted(f for f in orig_dir.glob("*.pdf") if is_legacy(f.name) and (not only or only in f.name))
    ok = 0
    worst: list[tuple[float, str]] = []
    with tempfile.TemporaryDirectory() as tmp:
        work = keep or Path(tmp)
        work.mkdir(parents=True, exist_ok=True)
        for f in files:
            problem = check_one(f, work)
            if problem is None:
                ok += 1
            else:
                print(f"FAIL {f.name}: {problem}")
            shift = _last_shift.get(f.name, 0.0)
            worst.append((shift, f.name))
    worst.sort(reverse=True)
    if verbose:
        for shift, name in worst:
            print(f"  shift {shift:6.2f} pt  {name}")
    print(f"selftest: {ok}/{len(files)} ok (page count + exact page text + deterministic bytes)")
    if worst:
        print(f"largest text-origin shift vs original: {worst[0][0]:.2f} pt ({worst[0][1]})")
    return 0 if ok == len(files) else 1


_last_shift: dict[str, float] = {}


def check_one(pdf: Path, work: Path) -> str | None:
    data = extract_document(pdf)
    data = json.loads(json.dumps(data, ensure_ascii=False))
    out1, out2 = work / ("a_" + pdf.name), work / ("b_" + pdf.name)
    render_document(data, out1)
    render_document(data, out2)
    if out1.read_bytes() != out2.read_bytes():
        return "output is not deterministic"
    ta, tb = page_texts(pdf), page_texts(out1)
    if len(ta) != len(tb):
        return f"page count {len(ta)} != {len(tb)}"
    for n, (x, y) in enumerate(zip(ta, tb), 1):
        if x != y:
            return f"text differs on page {n}: {first_diff(x, y)}"
    _last_shift[pdf.name] = max_shift(span_origins(pdf), span_origins(out1))
    return None


def first_diff(a: str, b: str) -> str:
    la, lb = a.split("\n"), b.split("\n")
    for i, (x, y) in enumerate(zip(la, lb)):
        if x != y:
            return f"line {i}: {x!r} != {y!r}"
    return f"length {len(la)} != {len(lb)}"


# --------------------------------------------------------------------------
# CLI
# --------------------------------------------------------------------------


def write_atomic(path: Path, payload: bytes) -> None:
    """Write via a temp file in the same folder, then rename."""
    tmp = path.with_name(path.name + ".tmp")
    tmp.write_bytes(payload)
    tmp.replace(path)


def dumps(value: Any, indent: int = 0) -> str:
    """JSON text: 2-space indent, but lists of plain values stay on one line."""
    pad = "  " * (indent + 1)
    if isinstance(value, dict):
        if not value:
            return "{}"
        body = ",\n".join(f"{pad}{json.dumps(k)}: {dumps(v, indent + 1)}" for k, v in value.items())
        return "{\n" + body + "\n" + "  " * indent + "}"
    if isinstance(value, list):
        if all(not isinstance(v, (dict, list)) or (isinstance(v, list) and all(
                not isinstance(x, (dict, list)) for x in v)) for v in value) and len(value) <= 6 \
                and all(not isinstance(v, list) for v in value):
            return json.dumps(value, ensure_ascii=False)
        body = ",\n".join(pad + dumps(v, indent + 1) for v in value)
        return "[\n" + body + "\n" + "  " * indent + "]"
    return json.dumps(value, ensure_ascii=False)


def cmd_extract(args: argparse.Namespace) -> int:
    pdf = Path(args.input)
    data = extract_document(pdf)
    if args.assets_dir:
        data["assets"] = save_assets(pdf, Path(args.assets_dir), data)
    write_atomic(Path(args.output), (dumps(data) + "\n").encode("utf-8"))
    return 0


def cmd_render(args: argparse.Namespace) -> int:
    data = json.loads(Path(args.input).read_text(encoding="utf-8"))
    out = Path(args.output)
    tmp = out.with_name(out.name + ".tmp")
    render_document(data, tmp)
    tmp.replace(out)
    return 0


def cmd_selftest(args: argparse.Namespace) -> int:
    if not args.orig_dir:
        print("error: selftest needs --orig-dir DIR (or env LEGACY_PDF_ORIG_DIR)", file=sys.stderr)
        return 2
    return selftest(Path(args.orig_dir), args.only, Path(args.keep_dir) if args.keep_dir else None,
                    args.verbose)


def main(argv: Sequence[str] | None = None) -> int:
    ap = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    sub = ap.add_subparsers(dest="cmd", required=True)
    e = sub.add_parser("extract", help="PDF -> editable JSON")
    e.add_argument("input")
    e.add_argument("output")
    e.add_argument("--assets-dir")
    e.set_defaults(func=cmd_extract)
    r = sub.add_parser("render", help="JSON -> PDF")
    r.add_argument("input")
    r.add_argument("output")
    r.set_defaults(func=cmd_render)
    s = sub.add_parser("selftest", help="round trip all legacy PDFs")
    s.add_argument("--orig-dir", default=os.environ.get("LEGACY_PDF_ORIG_DIR"),
                   help="folder with the original legacy PDFs (or env LEGACY_PDF_ORIG_DIR)")
    s.add_argument("--only")
    s.add_argument("--keep-dir", help="keep the re-rendered PDFs here")
    s.add_argument("--verbose", action="store_true", help="print the layout shift of every file")
    s.set_defaults(func=cmd_selftest)
    args = ap.parse_args(argv)
    return args.func(args)


if __name__ == "__main__":
    sys.exit(main())
