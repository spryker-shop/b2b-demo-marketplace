#!/usr/bin/env python3
"""spec_pdf.py - extract / edit / render the "technical specifications" PDFs of the demo products.

Dependencies: reportlab, matplotlib, pymupdf, pillow. No network. Output is byte-stable
(ReportLab ``invariant=1``, no PNG timestamps), so the same JSON always gives the same PDF.

README
======

Workflow (one product)::

    spec_pdf.py extract  IN.pdf  spec.json --assets-dir assets/    # PDF -> editable JSON + original figures
    # 1. look at assets/fig1.png fig2.png fig3.png (Read tool) and fill every "__TODO__" in the figures
    # 2. fix facts in spec.json (text, table cells, figure data)
    spec_pdf.py render   spec.json  OUT.pdf                         # refuses while a "__TODO__" is left (exit 2)
    spec_pdf.py render   spec.json  OUT.pdf --keep-with-next        # opt-in: no heading alone at a page bottom
    spec_pdf.py preview  spec.json  --assets-dir assets/            # figN_render.png + figN_compare.png (orig | new)
    spec_pdf.py selftest [--dir DIR] [--all] [--keep OUTDIR]        # round-trip gate on original PDFs

--keep-with-next (default OFF, output of the default mode never changes): a heading or subheading never ends a
page. It is kept together with the first 2 lines of a paragraph, the table header row + first 2 rows, the whole
figure or the first 2 bullets (ReportLab CondPageBreak). SKU-like tokens ([A-Z0-9]+(-[A-Z0-9]+)+) are never cut in
table cells: ReportLab does not break at hyphens, it only cuts a token wider than its column, so the columns are
widened to the longest token (other columns shrink; explicit "col_widths" are respected). Paragraph lines are
wide enough for every token. Text extraction keeps the plain hyphen.

Exit codes: 0 ok, 1 selftest failure / runtime error, 2 unresolved "__TODO__" (or invalid JSON for render).

JSON layout (all text values may use inline markup, see below)::

    {
      "format": "spec_pdf/1",
      "source": "product-bisp-7001-technical-specifications.pdf",
      "meta":   {"title": "...", "author": "...", "subject": "Abstract SKU BISP-7001"},
      "title": "Boiler Inspection Service Package \u2014 Technical Specifications",
      "subtitle": "Demo document for the Spryker demo shop. All details are illustrative.",
      "intro":    [ {"type": "paragraph", "text": "..."} ],           # blocks before the first heading
      "sections": [
        {"number": "1.", "heading": "Identification", "blocks": [ ... ]},
        {"number": null, "heading": "Figures", "page_break_after": true, "blocks": [ {figure}, ... ]},
        {"number": null, "heading": "Annex A \u2014 Example day plan", "blocks": [ ... ]}
      ],
      "header": null,              # optional {"text": "...", "align": "left|center|right"}; "{page}" = page number
      "footer": null
    }

Block types (inside "intro" and in each section's "blocks")::

    {"type": "paragraph",  "text": "..."}
    {"type": "subheading", "text": "..."}                           # 10.5 pt bold sub-title
    {"type": "bullets",    "items": ["...", "..."], "numbered": false}   # numbered: true = 1. 2. 3.
    {"type": "table",      "header": ["Item", "Value"], "rows": [["a", "b"], ...],
                           "col_widths": null}                      # null = automatic (original algorithm)
    {"type": "figure",     "figure": "type_plate|connection_diagram|chart|image",
                           "caption": "Type plate of the X.",       # numbered "Figure N." automatically
                           "asset": "fig1.png", "data": {...}}      # data: see "Figure data" below

Inline markup in every text value: ``**bold**``, ``*italic*``, ```code``` (Courier). Escape a literal
``* ` \\`` with a backslash. Tables that run over a page break are ONE table in the JSON (the header
row is repeated automatically). Characters like \u2212 \u00b0 \u00bd \u00b7 \u00b2 \u00b3 \u00b5 \u03a9 \u2264 \u2265 are
fine in normal text (DejaVu Sans); inside ``code`` only Latin-1 is available (Courier).

Figure data (all strings; replace every "__TODO__")
---------------------------------------------------

type_plate  (rating label, 1000x560 image)::

    {"title": "RATING LABEL",                      # optional, default "RATING LABEL"
     "model": "Boiler Inspection Service Package", # printed under "Model" (cut to 40 chars + "\u2026" automatically)
     "rows": [ {"label": "Serial No.",        "value": "S/N TW-4340-MWW"},
               {"label": "Lot",               "value": "LOT 4RXGY"},
               {"label": "Protection class",  "value": "IP30"},          # or "Protection"
               {"label": "Max. storage temp.","value": "26 \u00b0C"},    # or "Max. ambient temp."
               {"label": "Packed / issued",   "value": "2020-05"} ],     # or "Manufactured" / "Rated input"
     "barcode": "TW-4340-MWW",                     # optional: text that seeds the (decorative) barcode
     "symbols": ["double_insulation", "weee"]}     # optional, this is the default

  Up to 5 rows are drawn. The label/value rows are where torque-like or rating facts appear (IP class,
  rated input "5.15 V DC, 78.6 W", max temperature, dates).

connection_diagram  (centre box = the product, 6 peripheral boxes, service tool with cable)::

    {"title": "Connection diagram \u2014 Boiler Inspection Service Package",
     "center": "Boiler Inspection Service Package",   # wrapped / cut at 55 chars automatically
     "nodes": [ {"pos": "top_left",     "label": "Customer request", "wire": "ticket"},
                {"pos": "top",          "label": "Service desk",     "wire": "dispatch"},
                {"pos": "top_right",    "label": "Scheduler",        "wire": "appointment"},
                {"pos": "left",         "label": "Invoice",          "wire": "billing"},
                {"pos": "bottom_left",  "label": "Technician",       "wire": "work order"},
                {"pos": "bottom_right", "label": "Spare parts store","wire": "parts"} ],
     "service": {"label": "Service tool", "port": "SVC-2V8", "cable": "turquoise"}}

  "nodes" may hold 1 to 7 entries: any subset of the positions top_left, top, top_right, left,
  bottom_left, bottom_right plus a 7th "bottom" (below the centre box); missing positions are not drawn.
  "service" is optional: leave it out (or null) for products without a service tool/port and the diagram
  shows only the centre box and the nodes (the centre box stays in the middle).
  "wire" is the small italic text on the arrow (can be a fact such as "400 V" or "DN inlet").
  "cable" is a colour name (teal, turquoise, violet, orange, pink, magenta, brown, olive, red, blue,
  green, yellow, grey, black, purple, cyan, navy, lime) or "#rrggbb"; the label "<cable> cable" is printed.
  Every "pos" may appear once.

chart  (vertical bar chart, value on top of every bar)::

    {"title": "Response time by priority \u2014 Boiler Inspection Service Package",
     "x_label": "Priority", "y_label": "Response time (h)",
     "categories": ["Critical", "High", "Normal", "Low"],     # 4 or 5 bars in the originals
     "values": [2.1, 11.7, 37.3, 46.0],                       # numbers (not strings)
     "decimals": 1,                                           # decimals of the printed value labels
     "highlight": [0]}                                        # 0-based bar indices drawn in red (often the rated point)

image  (fallback for an unknown figure kind): ``{"src": "fig4.png"}`` (path relative to the JSON file or
``--assets-dir``) - the raster is placed unchanged.

Layout facts of the originals (kept by the renderer): A4, margins 1.8 cm left/right and 1.6 cm top/bottom,
body DejaVu Sans 9/12.5, tables DejaVu Sans 8, grid #9aa0a7 0.4 pt, header row bold on #e6e9ee, "Figures" heading
followed by images 15 cm wide (centred) with an italic caption, page break after the figures.
"""
from __future__ import annotations

import argparse
import io
import json
import os
import re
import sys
from pathlib import Path
from typing import Any, Iterable

sys.path.insert(0, str(Path(__file__).resolve().parent))

DEBUG_CUTS = bool(os.environ.get("SPEC_PDF_DEBUG_CUTS"))
TODO = "__TODO__"
FORMAT = "spec_pdf/1"

# ----------------------------------------------------------------------------- layout constants

PAGE_W, PAGE_H = 595.2755905511812, 841.8897637795277  # A4
MARGIN_X = 51.02362204724409  # 1.8 cm
MARGIN_Y = 45.35433070866142  # 1.6 cm
FRAME_PAD = 6.0
TEXT_RIGHT = PAGE_W - MARGIN_X - FRAME_PAD  # right edge of the text column
TABLE_W = PAGE_W - 2 * MARGIN_X  # tables use the full frame width (they overhang the text column by the padding)
FIG_W = 425.19685039370083  # 15 cm
CELL_PAD_X = 6.0
BULLET = "\u2022"

GRID = (0.6039220094680786, 0.6274510025978088, 0.6549019813537598)
HEAD_BG = (0.9019610285758972, 0.9137250185012817, 0.9333329796791077)

FIGURE_KINDS = {  # caption prefix -> figure kind
    "Type plate": "type_plate",
    "Connection diagram": "connection_diagram",
    "Spec chart": "chart",
}

# ----------------------------------------------------------------------------- inline markup

_TOKEN = re.compile(r"\\(.)|(\*\*)|(\*)|(`)", re.S)


def _xml(text: str) -> str:
    return text.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")


def inline_to_rl(text: str) -> str:
    """Convert the JSON inline markup to ReportLab paragraph XML."""
    out: list[str] = []
    state = {"b": False, "i": False, "c": False}
    tags = {"b": ("<b>", "</b>"), "i": ("<i>", "</i>"), "c": ('<font name="Courier">', "</font>")}
    pos = 0
    for m in _TOKEN.finditer(text):
        out.append(_xml(text[pos:m.start()]))
        pos = m.end()
        if m.group(1) is not None:
            out.append(_xml(m.group(1)))
            continue
        key = "b" if m.group(2) else ("i" if m.group(3) else "c")
        state[key] = not state[key]
        if key == "c" and state[key]:  # Courier only has Latin-1; use DejaVu Sans Mono for other characters
            nxt = _TOKEN.search(text, pos)
            run = text[pos:nxt.start() if nxt else len(text)]
            font = "Courier" if _latin1(run) else "DejaVuSansMono"
            out.append(f'<font name="{font}">')
        else:
            out.append(tags[key][0] if state[key] else tags[key][1])
    out.append(_xml(text[pos:]))
    for key, on in state.items():  # close unbalanced tags so a typo never crashes the render
        if on:
            out.append(tags[key][1])
    return "".join(out)


def _latin1(text: str) -> bool:
    try:
        text.encode("cp1252")
    except UnicodeEncodeError:
        return False
    return True


def _escape_literal(text: str) -> str:
    return re.sub(r"([\\*`])", r"\\\1", text)


def spans_to_inline(spans: list[dict[str, Any]], base_bold: bool = False, base_italic: bool = False) -> str:
    """Convert pymupdf spans to the inline markup (bold/italic/code runs)."""
    runs: list[tuple[str, str]] = []  # (style, text)
    for span in spans:
        font = span["font"]
        style = "c" if "Courier" in font else ("b" if "Bold" in font and not base_bold else
                                                ("i" if ("Oblique" in font or "Italic" in font) and not base_italic else ""))
        if runs and runs[-1][0] == style:
            runs[-1] = (style, runs[-1][1] + span["text"])
        else:
            runs.append((style, span["text"]))
    out = []
    for style, text in runs:
        if not style or not text.strip():
            out.append(_escape_literal(text))
            continue
        lead = text[: len(text) - len(text.lstrip())]
        trail = text[len(text.rstrip()):]
        mark = {"b": "**", "i": "*", "c": "`"}[style]
        out.append(f"{lead}{mark}{_escape_literal(text.strip())}{mark}{trail}")
    return "".join(out)


def plain_text(markup: str) -> str:
    """Markup -> plain visible text (for comparisons)."""
    return re.sub(r"\\(.)|\*\*|\*|`", lambda m: m.group(1) or "", markup)


# ----------------------------------------------------------------------------- extract

def _lines(page: Any) -> list[dict[str, Any]]:
    out = []
    for block in page.get_text("dict")["blocks"]:
        if block["type"] != 0:
            continue
        for line in block["lines"]:
            spans = [s for s in line["spans"] if s["text"] != ""]
            if not spans or not "".join(s["text"] for s in spans).strip():
                continue
            x0, y0, x1, y1 = line["bbox"]
            out.append({"spans": spans, "x0": x0, "y0": y0, "x1": x1, "y1": y1,
                        "base": spans[0]["origin"][1], "size": round(spans[0]["size"], 1),
                        "font": spans[0]["font"], "text": "".join(s["text"] for s in spans)})
    return out


def _page_images(page: Any) -> list[dict[str, Any]]:
    out = []
    for block in page.get_text("dict")["blocks"]:
        if block["type"] == 1:
            out.append({"bbox": block["bbox"], "ext": block["ext"], "bytes": block["image"],
                        "w": block["width"], "h": block["height"]})
    return out


def _in_rect(line: dict[str, Any], rect: Iterable[float]) -> bool:
    rx0, ry0, rx1, ry1 = rect
    cx, cy = (line["x0"] + line["x1"]) / 2, (line["y0"] + line["y1"]) / 2
    return rx0 - 1 <= cx <= rx1 + 1 and ry0 - 1 <= cy <= ry1 + 1


_WORDS: set[str] = set()
_DOC_WORDS: set[str] = set()


def _two_words(first: str, second: str) -> bool:
    """True when both pieces are known words and their concatenation is not (a normal wrap, not a cut word)."""
    if not _WORDS:
        path = Path("/usr/share/dict/words")
        if path.exists():
            _WORDS.update(w.strip().lower() for w in path.read_text(errors="ignore").splitlines())
        _WORDS.add("")
    known = _WORDS | _DOC_WORDS
    a, b = first.lower(), second.lower()
    return a in known and b in known and (a + b) not in known


def _learn_words(doc: Any) -> None:
    """Collect complete words of this document (tokens inside a line are never cut)."""
    _DOC_WORDS.clear()
    for page in doc:
        for line in _lines(page):
            tokens = line["text"].split()
            for token in tokens[1:-1]:
                if token.isalpha():
                    _DOC_WORDS.add(token.lower())


def _is_split_word(line: dict[str, Any], nxt: dict[str, Any], right_edge: float) -> bool:
    """True when ``nxt`` continues a word that ReportLab cut because it did not fit the line.

    A cut word fills its line until the next character no longer fits; a normal wrap leaves
    room for at least the first character of the next line.
    """
    from reportlab.pdfbase import pdfmetrics

    last_token = line["text"].split()[-1] if line["text"].split() else ""
    if " " in line["text"].strip() and len(last_token) < 20:  # only a very long word fills the rest of a line
        return False
    first = nxt["spans"][0]
    char = first["text"].lstrip()[:1]
    if not char or (line["text"].rstrip()[-1:].islower() and char.isupper()):  # "Recommended" / "SKU"
        return False
    register_fonts()
    head = re.match(r"[A-Za-z]+", first["text"].lstrip())
    tail = re.search(r"[A-Za-z]+$", line["text"].strip())
    if head and tail and last_token == tail.group(0) and _two_words(tail.group(0), head.group(0)):
        return False
    name = first["font"] if first["font"] in pdfmetrics.getRegisteredFontNames() else "Courier"
    return right_edge - line["x1"] < pdfmetrics.stringWidth(char, name, first["size"]) + 0.3


def _join_lines(lines: list[dict[str, Any]], right_edge: float, base_bold: bool = False,
                base_italic: bool = False) -> str:
    """Join wrapped lines with a space; lines of a cut long word are joined without one."""
    parts: list[str] = []
    for i, line in enumerate(lines):
        parts.append(spans_to_inline(line["spans"], base_bold, base_italic))
        if i < len(lines) - 1:
            cut = _is_split_word(line, lines[i + 1], right_edge)
            if cut and DEBUG_CUTS:
                print("CUT:", line["text"], "|", lines[i + 1]["text"], file=sys.stderr)
            parts.append("" if cut else " ")
    return re.sub(r"[ \t]{2,}", " ", "".join(parts)).strip()


def _cell_text(lines: list[dict[str, Any]], cell: tuple[float, float, float, float], bold: bool) -> str:
    own = sorted((l for l in lines if _in_rect(l, cell)), key=lambda l: (round(l["base"], 1), l["x0"]))
    return _join_lines(own, cell[2] - CELL_PAD_X, bold)


def _near(a: Iterable[float], b: Iterable[float], tol: float = 0.01) -> bool:
    return all(abs(x - y) <= tol for x, y in zip(a, b))


def _segments(page: Any) -> tuple[list[tuple[float, float, float]], list[tuple[float, float, float]], list[Any]]:
    """Return horizontal (y, x0, x1), vertical (x, y0, y1) line segments and header-fill rectangles."""
    horiz: list[tuple[float, float, float]] = []
    vert: list[tuple[float, float, float]] = []
    heads: list[Any] = []
    for drawing in page.get_drawings():
        fill = drawing.get("fill")
        if fill and _near(fill, HEAD_BG, 0.01):
            heads.append(drawing["rect"])
        for item in drawing["items"]:
            if item[0] != "l":
                continue
            p1, p2 = item[1], item[2]
            if abs(p1.y - p2.y) < 0.01:
                horiz.append((p1.y, min(p1.x, p2.x), max(p1.x, p2.x)))
            elif abs(p1.x - p2.x) < 0.01:
                vert.append((p1.x, min(p1.y, p2.y), max(p1.y, p2.y)))
    return horiz, vert, heads


def _merged_end(vert: list[tuple[float, float, float]], x: float, start: float) -> float:
    """End y of the connected vertical border at x that starts at y=start."""
    spans = sorted((y0, y1) for vx, y0, y1 in vert if abs(vx - x) < 0.3)
    end = start
    for y0, y1 in spans:
        if y0 <= end + 0.5 and y1 > end:
            end = y1
    return end


def _extract_tables(page: Any, lines: list[dict[str, Any]]) -> list[dict[str, Any]]:
    """Detect the ruled tables from the vector grid (header fill + border lines)."""
    horiz, vert, heads = _segments(page)
    found = []
    for head in sorted(heads, key=lambda r: r.y0):
        x0, y0, x1, y1 = head
        bottom = _merged_end(vert, x0, y0)
        ys = sorted({round(y, 1) for y, a, b in horiz if y0 - 0.3 <= y <= bottom + 0.3 and a <= x0 + 1 and b >= x1 - 1})
        xs = sorted({round(x, 1) for x, a, b in vert if x0 + 1 < x < x1 - 1 and a <= y0 + 1 and b >= y1 - 1})
        cols = [x0] + xs + [x1]
        if len(ys) < 2:
            continue
        texts = []
        for r in range(len(ys) - 1):
            texts.append([_cell_text(lines, (cols[c], ys[r], cols[c + 1], ys[r + 1]), r == 0)
                          for c in range(len(cols) - 1)])
        widths = [round(cols[c + 1] - cols[c], 1) for c in range(len(cols) - 1)]
        found.append({"bbox": (x0, y0, x1, ys[-1]), "header": texts[0], "rows": texts[1:], "widths": widths})
    return found


def _classify(line: dict[str, Any]) -> str:
    size, font = line["size"], line["font"]
    if size == 17.0 and "Bold" in font:
        return "title"
    if size == 13.0 and "Bold" in font:
        return "heading"
    if size == 10.5 and "Bold" in font:
        return "subheading"
    if size == 8.5 and "Oblique" in font:
        return "caption"
    if size == 8.0 and line["x0"] < 57 and (line["text"].strip() == BULLET or line["text"].strip().isdigit()):
        return "bullet_mark"
    if size == 9.0 and line["x0"] > 66 and line["x0"] < 72:
        return "bullet_text"
    return "paragraph"


def _group_text(lines: list[dict[str, Any]], kind: str) -> list[tuple[str, list[dict[str, Any]]]]:
    """Group classified consecutive lines of one page into (kind, lines) blocks."""
    blocks: list[tuple[str, list[dict[str, Any]]]] = []
    for line in lines:
        k = _classify(line)
        last = blocks[-1] if blocks else None
        if last and last[0] == k and k in ("title", "heading", "subheading", "caption", "paragraph", "bullet_text"):
            gap = line["base"] - last[1][-1]["base"]
            limit = {"title": 25, "heading": 18, "subheading": 15, "caption": 13, "paragraph": 14.5,
                     "bullet_text": 14.5}[k]
            if 0 < gap <= limit and abs(line["x0"] - last[1][-1]["x0"]) < 40:
                last[1].append(line)
                continue
        blocks.append((k, [line]))
    return blocks


def _figure_template(kind: str, name: str | None) -> dict[str, Any]:
    model = name or TODO
    if kind == "type_plate":
        return {"title": "RATING LABEL", "model": model,
                "rows": [{"label": TODO, "value": TODO} for _ in range(5)]}
    if kind == "connection_diagram":
        pos = ["top_left", "top", "top_right", "left", "bottom_left", "bottom_right"]
        return {"title": f"Connection diagram \u2014 {name}" if name else TODO, "center": model,
                "nodes": [{"pos": p, "label": TODO, "wire": TODO} for p in pos],
                "service": {"label": "Service tool", "port": TODO, "cable": TODO}}
    if kind == "chart":
        return {"title": f"{TODO} \u2014 {name}" if name else TODO, "x_label": TODO, "y_label": TODO,
                "categories": [TODO] * 5, "values": [TODO] * 5, "decimals": 1, "highlight": []}
    return {"src": TODO}


def _make_figure(caption_lines: list[dict[str, Any]], asset: str) -> dict[str, Any]:
    caption = _join_lines(caption_lines, TEXT_RIGHT, False, True)
    caption = re.sub(r"^Figure\s+\d+\.\s*", "", plain_text(caption))
    kind = next((v for k, v in FIGURE_KINDS.items() if caption.startswith(k)), "image")
    m = re.search(r" of the (.*)\.$", caption)
    name = m.group(1) if m else None
    fig: dict[str, Any] = {"type": "figure", "figure": kind, "caption": caption, "asset": asset}
    if kind == "image":
        fig["data"] = {"src": asset}
    else:
        fig["data"] = _figure_template(kind, name)
        fig["instructions"] = (f"Look at {asset} (the original picture) and replace every placeholder in 'data' "
                               "with what the picture shows. Keep the field names; add or remove list entries "
                               "to match the picture. Then delete this note.")
    return fig


def _save_image(img: dict[str, Any], dest: Path) -> None:
    from PIL import Image

    Image.open(io.BytesIO(img["bytes"])).convert("RGB").save(dest, format="PNG")


def _flat_items(doc: Any, assets_dir: Path | None) -> tuple[list[dict[str, Any]], dict[str, Any]]:
    """Return the ordered page items: text blocks, tables and images, plus header/footer info."""
    items: list[dict[str, Any]] = []
    margins: dict[str, list[tuple[int, str]]] = {"header": [], "footer": []}
    n_img = 0
    for page in doc:
        lines = _lines(page)
        tables = _extract_tables(page, lines)
        free = [l for l in lines if not any(_in_rect(l, t["bbox"]) for t in tables)]
        for l in list(free):
            if l["y1"] < MARGIN_Y - 8:
                margins["header"].append((page.number, l["text"])); free.remove(l)
            elif l["y0"] > PAGE_H - MARGIN_Y + 6:
                margins["footer"].append((page.number, l["text"])); free.remove(l)
        for kind, blines in _group_text(sorted(free, key=lambda l: (l["base"], l["x0"])), ""):
            items.append({"page": page.number, "y": blines[0]["y0"], "kind": kind, "lines": blines})
        for t in tables:
            items.append({"page": page.number, "y": t["bbox"][1], "kind": "table", "table": t})
        for img in _page_images(page):
            items.append({"page": page.number, "y": img["bbox"][1], "kind": "image", "img": img})
    items.sort(key=lambda it: (it["page"], it["y"]))
    for it in items:
        if it["kind"] == "image":
            n_img += 1
            it["asset"] = f"fig{n_img}.png"
            if assets_dir is not None:
                assets_dir.mkdir(parents=True, exist_ok=True)
                _save_image(it["img"], assets_dir / it["asset"])
    return items, margins


def _merge_table_continuations(items: list[dict[str, Any]]) -> list[dict[str, Any]]:
    out: list[dict[str, Any]] = []
    for it in items:
        prev = out[-1] if out else None
        if (it["kind"] == "table" and prev and prev["kind"] == "table" and it["page"] == prev["last_page"] + 1
                and it["table"]["bbox"][1] < MARGIN_Y + 8 and it["table"]["header"] == prev["table"]["header"]):
            prev["table"]["rows"].extend(it["table"]["rows"])
            prev["last_page"] = it["page"]
            continue
        if it["kind"] == "table":
            it["last_page"] = it["page"]
        out.append(it)
    return out


def _header_footer(margins: dict[str, list[tuple[int, str]]]) -> tuple[Any, Any]:
    def build(entries: list[tuple[int, str]]) -> dict[str, str] | None:
        if len({p for p, _ in entries}) < 2:
            return None
        text = re.sub(r"\d+", "{page}", entries[0][1])
        return {"text": text, "align": "center"}
    return build(margins["header"]), build(margins["footer"])


def extract_pdf(pdf_path: Path, assets_dir: Path | None) -> dict[str, Any]:
    """Convert a spec PDF to the editable JSON structure."""
    import pymupdf

    doc = pymupdf.open(pdf_path)
    _learn_words(doc)
    items, margins = _flat_items(doc, assets_dir)
    items = _merge_table_continuations(items)
    header, footer = _header_footer(margins)
    spec: dict[str, Any] = {"format": FORMAT, "source": pdf_path.name,
                            "meta": {k: doc.metadata.get(k, "") for k in ("title", "author", "subject")},
                            "title": "", "subtitle": "", "intro": [], "sections": [],
                            "header": header, "footer": footer}
    state = {"section": None, "figures": None}

    def blocks() -> list[dict[str, Any]]:
        return state["section"]["blocks"] if state["section"] else spec["intro"]

    for idx, it in enumerate(items):
        kind = it["kind"]
        if kind != "caption" and kind != "image":
            state["figures"] = None
        if kind == "title":
            spec["title"] = _join_lines(it["lines"], TEXT_RIGHT, True)
        elif kind == "paragraph" and not spec["subtitle"] and spec["title"] and not spec["intro"] \
                and not spec["sections"] and all("Oblique" in s["font"] for l in it["lines"] for s in l["spans"]):
            spec["subtitle"] = _join_lines(it["lines"], TEXT_RIGHT, False, True)
        elif kind == "paragraph":
            blocks().append({"type": "paragraph", "text": _join_lines(it["lines"], TEXT_RIGHT)})
        elif kind == "heading":
            text = _join_lines(it["lines"], TEXT_RIGHT, True)
            m = re.match(r"^(\d+\.)\s+(.*)$", text, re.S)
            state["section"] = {"number": m.group(1) if m else None, "heading": m.group(2) if m else text,
                                "blocks": []}
            spec["sections"].append(state["section"])
        elif kind == "subheading":
            blocks().append({"type": "subheading", "text": _join_lines(it["lines"], TEXT_RIGHT, True)})
        elif kind in ("bullet_mark", "bullet_text"):
            if kind == "bullet_mark":
                current = blocks()
                mark = it["lines"][0]["text"].strip()
                numbered = mark.isdigit()
                last = current[-1] if current else None
                if not last or last.get("type") != "bullets" or last.get("numbered", False) != numbered \
                        or (numbered and mark == "1"):
                    current.append({"type": "bullets", "items": []})
                    if numbered:
                        current[-1]["numbered"] = True
                current[-1]["items"].append("")
            else:
                current = blocks()[-1]
                text = _join_lines(it["lines"], TEXT_RIGHT)
                current["items"][-1] = (current["items"][-1] + " " + text).strip()
        elif kind == "table":
            t = it["table"]
            block: dict[str, Any] = {"type": "table", "header": t["header"], "rows": t["rows"], "col_widths": None}
            auto = auto_col_widths(t["header"], t["rows"])
            if auto is None or any(abs(a - b) > 1.5 for a, b in zip(auto, t["widths"])):
                block["col_widths"] = t["widths"]
            blocks().append(block)
        elif kind == "image":
            state["pending_asset"] = it["asset"]
            fig = {"type": "figure", "asset": it["asset"], "_lines": []}
            blocks().append(fig)
            state["figures"] = fig
        elif kind == "caption" and state["figures"] is not None:
            state["figures"]["_lines"].extend(it["lines"])
        else:
            blocks().append({"type": "paragraph", "text": _join_lines(it["lines"], TEXT_RIGHT)})
    _finish_figures(spec, items)
    return spec


def _finish_figures(spec: dict[str, Any], items: list[dict[str, Any]]) -> None:
    """Turn the collected image+caption pairs into figure blocks; set page_break_after."""
    groups = [spec["intro"]] + [s["blocks"] for s in spec["sections"]]
    for group in groups:
        for i, b in enumerate(group):
            if b.get("type") == "figure" and "_lines" in b:
                group[i] = _make_figure(b["_lines"], b["asset"])
    page_of_next: dict[int, int] = {}
    heading_items = [it for it in items if it["kind"] == "heading"]
    for section in spec["sections"]:
        if not any(b.get("type") == "figure" for b in section["blocks"]):
            continue
        idx = spec["sections"].index(section)
        if idx + 1 < len(spec["sections"]):
            nxt = heading_items[idx + 1]
            section["page_break_after"] = bool(nxt["y"] < MARGIN_Y + 20)
        page_of_next[idx] = 1


# ----------------------------------------------------------------------------- render: fonts and styles

def register_fonts() -> None:
    import matplotlib
    from reportlab.pdfbase import pdfmetrics
    from reportlab.pdfbase.ttfonts import TTFont

    if "DejaVuSans" in pdfmetrics.getRegisteredFontNames():
        return
    ttf = Path(matplotlib.get_data_path()) / "fonts" / "ttf"
    for name in ("DejaVuSans", "DejaVuSans-Bold", "DejaVuSans-Oblique", "DejaVuSans-BoldOblique", "DejaVuSansMono"):
        pdfmetrics.registerFont(TTFont(name, str(ttf / f"{name}.ttf")))
    pdfmetrics.registerFontFamily("DejaVuSans", normal="DejaVuSans", bold="DejaVuSans-Bold",
                                  italic="DejaVuSans-Oblique", boldItalic="DejaVuSans-BoldOblique")


def make_styles() -> dict[str, Any]:
    from reportlab.lib.enums import TA_CENTER
    from reportlab.lib.styles import ParagraphStyle

    base = dict(fontName="DejaVuSans", textColor=(0, 0, 0))
    return {
        "title": ParagraphStyle("title", fontName="DejaVuSans-Bold", fontSize=17, leading=21, spaceAfter=8),
        "subtitle": ParagraphStyle("subtitle", fontName="DejaVuSans-Oblique", fontSize=9, leading=12.5, spaceAfter=4),
        "body": ParagraphStyle("body", fontSize=9, leading=12.5, spaceAfter=4, **base),
        "h2": ParagraphStyle("h2", fontName="DejaVuSans-Bold", fontSize=13, leading=16, spaceBefore=10, spaceAfter=5),
        "h3": ParagraphStyle("h3", fontName="DejaVuSans-Bold", fontSize=10.5, leading=13, spaceBefore=7, spaceAfter=4),
        "bullet": ParagraphStyle("bullet", fontSize=9, leading=12.5, spaceAfter=4, leftIndent=12, bulletIndent=-2,
                                 bulletFontName="DejaVuSans", bulletFontSize=8, bulletOffsetY=1, **base),
        "cell": ParagraphStyle("cell", fontSize=8, leading=10, **base),
        "cell_head": ParagraphStyle("cell_head", fontName="DejaVuSans-Bold", fontSize=8, leading=10),
        "caption": ParagraphStyle("caption", fontName="DejaVuSans-Oblique", fontSize=8.5, leading=11,
                                  alignment=TA_CENTER, spaceBefore=3, spaceAfter=10),
    }


# ----------------------------------------------------------------------------- render: tables

def auto_col_widths(header: list[str], rows: list[list[str]], styles: dict[str, Any] | None = None) -> list[float] | None:
    """Column widths of the originals: proportional to (longest cell text, capped at 60 chars) + 4, full frame width.

    The length is measured on the markup text (markers of bold / code spans count, as in the markdown source).
    """
    n = len(header)
    longest = [0] * n
    for row in [header] + rows:
        for i in range(n):
            text = re.sub(r"\\(.)", r"\1", row[i] if i < len(row) else "")
            longest[i] = max(longest[i], len(text))
    weights = [min(length, 60) + 4 for length in longest]
    return [w * TABLE_W / sum(weights) for w in weights]


SKU_TOKEN = re.compile(r"[A-Z0-9]+(?:-[A-Z0-9]+)+")


def _widen_for_tokens(widths: list[float], header: list[str], rows: list[list[str]]) -> list[float]:
    """Keep-whole mode: give each column at least the width of its longest SKU-like token (+ padding).

    ReportLab never breaks at a hyphen; it only cuts a token that is wider than its line. So a token
    stays in one piece when its column is wide enough. Other columns shrink proportionally.
    """
    from reportlab.pdfbase.pdfmetrics import stringWidth

    register_fonts()
    need = [0.0] * len(widths)
    for r, row in enumerate([header] + rows):
        face = "DejaVuSans-Bold" if r == 0 else "DejaVuSans"
        for i, cell in enumerate(row):
            for token in SKU_TOKEN.findall(plain_text(cell)):
                width = max(stringWidth(token, "Courier", 8), stringWidth(token, face, 8))
                need[i] = max(need[i], width + 2 * CELL_PAD_X + 1)
    fixed: set[int] = set()
    out = list(widths)
    for _ in range(len(out)):
        short = [i for i in range(len(out)) if i not in fixed and out[i] < need[i]]
        if not short:
            break
        fixed.update(short)
        for i in short:
            out[i] = need[i]
        free = [i for i in range(len(out)) if i not in fixed]
        rest = TABLE_W - sum(out[i] for i in fixed)
        base = sum(widths[i] for i in free)
        if not free or rest <= 0 or base <= 0:
            break
        for i in free:
            out[i] = widths[i] * rest / base
    return out


def build_table(block: dict[str, Any], styles: dict[str, Any], keep_tokens: bool = False) -> Any:
    from reportlab.lib import colors
    from reportlab.platypus import Paragraph, Table, TableStyle

    header, rows = block["header"], block["rows"]
    n = len(header)
    for row in rows:
        if len(row) != n:
            raise ValueError(f"table row has {len(row)} cells, header has {n}: {row}")
    widths = block.get("col_widths") or auto_col_widths(header, rows, styles)
    if keep_tokens and not block.get("col_widths"):
        widths = _widen_for_tokens(widths, header, rows)
    data = [[Paragraph(inline_to_rl(h), styles["cell_head"]) for h in header]]
    data += [[Paragraph(inline_to_rl(c), styles["cell"]) for c in row] for row in rows]
    table = Table(data, colWidths=widths, repeatRows=1, hAlign="LEFT")
    table.setStyle(TableStyle([
        ("BACKGROUND", (0, 0), (-1, 0), colors.Color(*HEAD_BG)),
        ("GRID", (0, 0), (-1, -1), 0.4, colors.Color(*GRID)),
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), CELL_PAD_X), ("RIGHTPADDING", (0, 0), (-1, -1), CELL_PAD_X),
        ("TOPPADDING", (0, 0), (-1, -1), 2), ("BOTTOMPADDING", (0, 0), (-1, -1), 2),
    ]))
    return table


# ----------------------------------------------------------------------------- figures

def find_todos(node: Any, path: str = "") -> list[str]:
    """Return JSON paths of every string that contains the TODO marker."""
    found: list[str] = []
    if isinstance(node, str):
        if TODO in node:
            found.append(path or "$")
    elif isinstance(node, dict):
        for k, v in node.items():
            if k != "instructions":
                found += find_todos(v, f"{path}.{k}" if path else k)
    elif isinstance(node, list):
        for i, v in enumerate(node):
            found += find_todos(v, f"{path}[{i}]")
    return found


def fill_todo_defaults(node: Any, key: str = "") -> Any:
    """Replace every TODO by a dummy value (selftest / --allow-todo only)."""
    if isinstance(node, str):
        return "teal" if key == "cable" and TODO in node else node.replace(TODO, "TODO")
    if isinstance(node, dict):
        return {k: fill_todo_defaults(v, k) for k, v in node.items()}
    if isinstance(node, list):
        if node and all(v == TODO for v in node):  # numeric placeholder lists (chart values)
            return [float(i + 1) for i in range(len(node))]
        return [fill_todo_defaults(v) for v in node]
    return node


def validate_figures(spec: dict[str, Any]) -> list[str]:
    """Check the figure data of every figure block; return readable problems."""
    import spec_pdf_figures as figs

    problems: list[str] = []
    number = 0
    for group in [spec.get("intro", [])] + [sec["blocks"] for sec in spec["sections"]]:
        for block in group:
            if block.get("type") == "figure":
                number += 1
                problems += [f"figure {number}: {p}" for p in figs.validate(block.get("figure", ""), block.get("data", {}))]
    return problems


def draw_figure(fig: dict[str, Any], base_dir: Path) -> bytes:
    """PNG bytes of a figure block (drawn from data, or the raster given by data.src)."""
    import spec_pdf_figures as figs

    kind, data = fig["figure"], fig["data"]
    if kind == "image":
        return (base_dir / data["src"]).read_bytes()
    if kind not in figs.DRAWERS:
        raise ValueError(f"unknown figure kind '{kind}'")
    return figs.DRAWERS[kind](data)


def build_figure(fig: dict[str, Any], number: int, styles: dict[str, Any], base_dir: Path) -> Any:
    from PIL import Image as PilImage
    from reportlab.platypus import Image, KeepTogether, Paragraph

    png = draw_figure(fig, base_dir)
    width, height = PilImage.open(io.BytesIO(png)).size
    image = Image(io.BytesIO(png), width=FIG_W, height=FIG_W * height / width)
    caption = Paragraph(inline_to_rl(f"Figure {number}. {fig['caption']}"), styles["caption"])
    return KeepTogether([image, caption])


# ----------------------------------------------------------------------------- render: document

AVAIL_W = PAGE_W - 2 * MARGIN_X - 2 * FRAME_PAD  # width of the text column


def _height(flowable: Any) -> float:
    """Height of a flowable incl. its space before / after."""
    _, h = flowable.wrap(AVAIL_W, 100000)
    return h + getattr(flowable, "style", None).spaceBefore + getattr(flowable, "style", None).spaceAfter


def _lead_height(flowable: Any, lines: int = 2) -> float:
    """Height of the first ``lines`` lines of a paragraph."""
    flowable.wrap(AVAIL_W, 100000)
    return min(lines, len(flowable.blPara.lines)) * flowable.style.leading


def _table_lead(table: Any) -> float:
    """Height of the header row plus the first two rows."""
    table.wrap(TABLE_W, 100000)
    return sum(table._rowHeights[:3])


def _with_keep_together(flow: list[Any], marks: list[tuple[str, float]]) -> list[Any]:
    """Insert a CondPageBreak before every heading so it stays with the start of the next block."""
    from reportlab.platypus import CondPageBreak

    out: list[Any] = []
    for i, item in enumerate(flow):
        if marks[i][0] == "h":
            total, j = _height(item), i + 1
            while j < len(flow) and marks[j][0] == "h":
                total += _height(flow[j])
                j += 1
            if j < len(flow) and marks[j][0] == "b":
                total += marks[j][1]
            out.append(CondPageBreak(total + 1))
        out.append(item)
    return out


def _section_flowables(spec: dict[str, Any], styles: dict[str, Any], base_dir: Path,
                       keep_with_next: bool = False) -> list[Any]:
    from reportlab.platypus import PageBreak, Paragraph, Spacer

    flow: list[Any] = [Paragraph(inline_to_rl(spec["title"]), styles["title"])]
    marks: list[tuple[str, float]] = [("x", 0.0)]
    if spec.get("subtitle"):
        flow.append(Paragraph(inline_to_rl(spec["subtitle"]), styles["subtitle"]))
        marks.append(("x", 0.0))
    counter = {"fig": 0}

    def add(item: Any, role: str = "x", need: float = 0.0) -> None:
        flow.append(item)
        marks.append((role, need))

    def add_blocks(blocks: list[dict[str, Any]]) -> None:
        for b in blocks:
            kind = b["type"]
            if kind == "paragraph":
                para = Paragraph(inline_to_rl(b["text"]), styles["body"])
                add(para, "b", _lead_height(para) if keep_with_next else 0.0)
            elif kind == "subheading":
                add(Paragraph(inline_to_rl(b["text"]), styles["h3"]), "h")
            elif kind == "bullets":
                marks_ = [str(i + 1) for i in range(len(b["items"]))] if b.get("numbered") else [BULLET] * len(b["items"])
                items = [Paragraph(inline_to_rl(t), styles["bullet"], bulletText=m) for t, m in zip(b["items"], marks_)]
                lead = sum(_height(p) for p in items[:2]) if keep_with_next else 0.0
                for k, item in enumerate(items):
                    add(item, "b" if k == 0 else "x", lead)
            elif kind == "table":
                table = build_table(b, styles, keep_tokens=keep_with_next)
                add(table, "b", _table_lead(table) if keep_with_next else 0.0)
                add(Spacer(1, 6))
            elif kind == "figure":
                counter["fig"] += 1
                fig = build_figure(b, counter["fig"], styles, base_dir)
                add(fig, "b", sum(c.wrap(AVAIL_W, 100000)[1] for c in fig._content) + 3 if keep_with_next else 0.0)
            else:
                raise ValueError(f"unknown block type '{kind}'")

    add_blocks(spec.get("intro", []))
    for section in spec["sections"]:
        number = section.get("number")
        heading = f"{number} {section['heading']}" if number else section["heading"]
        add(Paragraph(inline_to_rl(heading), styles["h2"]), "h")
        add_blocks(section["blocks"])
        if section.get("page_break_after"):
            add(PageBreak())
    return _with_keep_together(flow, marks) if keep_with_next else flow


def _draw_margin_text(canvas: Any, doc: Any, spec: dict[str, Any]) -> None:
    for key, y in (("header", PAGE_H - MARGIN_Y + 14), ("footer", MARGIN_Y - 22)):
        cfg = spec.get(key)
        if not cfg:
            continue
        canvas.setFont("DejaVuSans", 8)
        text = cfg["text"].replace("{page}", str(canvas.getPageNumber()))
        align = cfg.get("align", "center")
        x = {"left": MARGIN_X + FRAME_PAD, "center": PAGE_W / 2, "right": PAGE_W - MARGIN_X - FRAME_PAD}[align]
        {"left": canvas.drawString, "center": canvas.drawCentredString, "right": canvas.drawRightString}[align](x, y, text)


def validate_spec(spec: dict[str, Any]) -> None:
    if spec.get("format") != FORMAT:
        raise ValueError(f"unsupported json format {spec.get('format')!r}, expected {FORMAT!r}")
    for key in ("title", "sections"):
        if key not in spec:
            raise ValueError(f"missing key '{key}'")


def render_spec(spec: dict[str, Any], out_path: Path, base_dir: Path, allow_todo: bool = False,
                keep_with_next: bool = False) -> None:
    """Render the spec to a PDF. Raises TodoLeft when a TODO marker remains and allow_todo is False."""
    from reportlab.lib.pagesizes import A4
    from reportlab.platypus import SimpleDocTemplate

    validate_spec(spec)
    todos = find_todos(spec)
    if todos and not allow_todo:
        raise TodoLeft(todos)
    if todos:
        spec = fill_todo_defaults(spec)
    problems = validate_figures(spec)
    if problems:
        raise ValueError("; ".join(problems))
    register_fonts()
    styles = make_styles()
    meta = spec.get("meta", {})
    doc = SimpleDocTemplate(str(out_path), pagesize=A4, leftMargin=MARGIN_X, rightMargin=MARGIN_X,
                            topMargin=MARGIN_Y, bottomMargin=MARGIN_Y, title=meta.get("title") or spec["title"],
                            author=meta.get("author", ""), subject=meta.get("subject", ""), invariant=1,
                            creator="spec_pdf.py", keywords="")
    flow = _section_flowables(spec, styles, base_dir, keep_with_next)
    on_page = lambda c, d: _draw_margin_text(c, d, spec)  # noqa: E731
    doc.build(flow, onFirstPage=on_page, onLaterPages=on_page)


class TodoLeft(Exception):
    def __init__(self, paths: list[str]) -> None:
        super().__init__(paths)
        self.paths = paths


# ----------------------------------------------------------------------------- selftest

def pdf_text(path: Path) -> list[str]:
    import pymupdf

    return [re.sub(r"\s+", "", page.get_text("text")) for page in pymupdf.open(path)]


def layout_lines(path: Path) -> list[tuple[int, float, float, str]]:
    import pymupdf

    out = []
    for page in pymupdf.open(path):
        for l in _lines(page):
            out.append((page.number, round(l["base"], 1), round(l["x0"], 1), l["text"]))
    return out


def compare_pdfs(orig: Path, new: Path) -> dict[str, Any]:
    """Page count, text equality, and max layout deviation of the text lines."""
    a, b = pdf_text(orig), pdf_text(new)
    text_equal = "".join(a) == "".join(b)
    result: dict[str, Any] = {"pages": (len(a), len(b)), "pages_ok": abs(len(a) - len(b)) <= 1,
                              "text_equal": text_equal}
    la, lb = layout_lines(orig), layout_lines(new)
    if len(la) == len(lb):
        dev = max((max(abs(x[1] - y[1]), abs(x[2] - y[2])) if x[0] == y[0] else 999.0)
                  for x, y in zip(la, lb)) if la else 0.0
    else:
        dev = 999.0
    result["max_layout_dev_pt"] = round(dev, 1)
    result["same_page_per_line"] = dev < 900
    if not text_equal:
        sa, sb = "".join(a), "".join(b)
        i = next((k for k in range(min(len(sa), len(sb))) if sa[k] != sb[k]), min(len(sa), len(sb)))
        result["first_diff"] = {"orig": sa[max(0, i - 40): i + 40], "new": sb[max(0, i - 40): i + 40]}
    return result


def roundtrip(pdf: Path, workdir: Path) -> dict[str, Any]:
    stem = pdf.stem
    spec = extract_pdf(pdf, workdir / "assets" / stem)
    json_path = workdir / f"{stem}.json"
    json_path.write_text(json.dumps(spec, ensure_ascii=False, indent=2), encoding="utf-8")
    out = workdir / f"{stem}.rt.pdf"
    render_spec(json.loads(json_path.read_text(encoding="utf-8")), out, json_path.parent, allow_todo=True)
    res = compare_pdfs(pdf, out)
    res["file"] = pdf.name
    res["todo_count"] = len(find_todos(spec))
    # byte-stability: second render must be identical
    out2 = workdir / f"{stem}.rt2.pdf"
    render_spec(json.loads(json_path.read_text(encoding="utf-8")), out2, json_path.parent, allow_todo=True)
    res["stable"] = out.read_bytes() == out2.read_bytes()
    out2.unlink()
    res.update(keep_with_next_check(pdf, json_path, workdir))
    return res


LAYOUT_TOL = 3.0  # pt, max baseline / x deviation of any text line (image rounding only)
def _page_ends_with_heading(path: Path) -> list[int]:
    import pymupdf

    bad = []
    for page in pymupdf.open(path):
        lines = _lines(page)
        if lines and _classify(max(lines, key=lambda l: l["base"])) in ("heading", "subheading"):
            bad.append(page.number + 1)
    return bad


def _sku_cuts(path: Path) -> int:
    """Count lines that end in the middle of a SKU-like token (cut at a hyphen or inside)."""
    import pymupdf

    count = 0
    for page in pymupdf.open(path):
        for line in _lines(page):
            if re.search(r"[A-Z0-9]-$", line["text"].strip()):
                count += 1
    return count


def keep_with_next_check(pdf: Path, json_path: Path, workdir: Path) -> dict[str, Any]:
    """Render with --keep-with-next: text must stay equal, no page may end with a heading, no SKU cut."""
    out = workdir / f"{pdf.stem}.kwn.pdf"
    render_spec(json.loads(json_path.read_text(encoding="utf-8")), out, json_path.parent, allow_todo=True,
                keep_with_next=True)
    heading_pages = _page_ends_with_heading(out)
    cuts = _sku_cuts(out)
    spec = json.loads(json_path.read_text(encoding="utf-8"))
    headers = sorted({re.sub(r"\s+", "", "".join(plain_text(h) for h in b["header"]))
                      for sec in spec["sections"] for b in sec["blocks"] if b["type"] == "table"}, key=len, reverse=True)

    def body(path: Path) -> str:  # repeated table header rows differ when page breaks move
        text = "".join(pdf_text(path))
        for header in headers:
            text = text.replace(header, "")
        return text
    same_text = body(pdf) == body(out)
    return {"kwn_ok": same_text and not heading_pages and cuts == 0, "kwn_text_equal": same_text,
            "kwn_heading_pages": heading_pages, "kwn_sku_cuts": cuts, "kwn_orig_heading_pages": _page_ends_with_heading(pdf)}


PREFERRED = ["bisp-7001", "m1024601", "spk-blr-ign", "cbl-3x15-shield", "hp-eco-45k", "m88181", "ssv-dn40-225"]


def pick_samples(files: list[Path], count: int) -> list[Path]:
    chosen = [f for p in PREFERRED for f in files if f"product-{p}-" in f.name][:count]
    rest = [f for f in files if f not in chosen]
    step = max(1, len(rest) // max(1, count - len(chosen)))
    chosen += rest[::step][: count - len(chosen)]
    return chosen[:count]


def figure_selftest() -> list[str]:
    """Check the optional-service / 1-7 node connection diagrams; return failure messages."""
    import spec_pdf_figures as figs

    def diagram(positions: list[str], service: dict[str, str] | None) -> dict[str, Any]:
        data: dict[str, Any] = {"title": "Connection diagram \u2014 X", "center": "X",
                                "nodes": [{"pos": p, "label": f"Node {p}", "wire": "w"} for p in positions]}
        if service is not None:
            data["service"] = service
        return data

    svc = {"label": "Service tool", "port": "SVC-1", "cable": "teal"}
    six = list(figs.NODE_POSITIONS[:6])
    cases = {"4 nodes, no service": diagram(six[:4], None), "7 nodes, no service": diagram(list(figs.NODE_POSITIONS), None),
             "7 nodes + service": diagram(list(figs.NODE_POSITIONS), svc), "1 node, service null": diagram(["bottom"], None)}
    problems, sizes = [], set()
    for name, data in cases.items():
        errs = figs.validate("connection_diagram", data)
        data_png = None if errs else figs.draw_connection_diagram(data)
        if errs or not data_png or data_png[:4] != b"\x89PNG":
            problems.append(f"figure selftest '{name}': {errs or 'no PNG'}")
        else:
            sizes.add(hash(data_png))
    if len(sizes) != len(cases):
        problems.append("figure selftest: different diagrams gave identical images")
    if not figs.validate("connection_diagram", diagram(["top", "top"], None)):
        problems.append("figure selftest: duplicate pos was not rejected")
    return problems


def cmd_selftest(args: argparse.Namespace) -> int:
    import tempfile

    src = Path(args.dir)
    files = sorted(src.glob("product-*-technical-specifications.pdf"))
    if not files:
        print(f"no spec PDFs in {src}", file=sys.stderr)
        return 1
    files = files if args.all else pick_samples(files, args.count)
    work = Path(args.keep) if args.keep else Path(tempfile.mkdtemp(prefix="spec_pdf_selftest_"))
    work.mkdir(parents=True, exist_ok=True)
    failures = 0
    fig_problems = figure_selftest()
    for message in fig_problems:
        print(f"FAIL {message}")
    for pdf in files:
        try:
            res = roundtrip(pdf, work)
            ok = res["pages_ok"] and res["text_equal"] and res["stable"] and res["max_layout_dev_pt"] <= LAYOUT_TOL \
                and res["kwn_ok"]
            note = "" if ok else f"  {res.get('first_diff', '')}"
            print(f"{'OK  ' if ok else 'FAIL'} {pdf.name}: pages {res['pages'][0]}->{res['pages'][1]}, "
                  f"text_equal={res['text_equal']}, layout_dev={res['max_layout_dev_pt']}pt, "
                  f"todo={res['todo_count']}, stable={res['stable']}, keep_with_next="
                  f"{'ok' if res['kwn_ok'] else 'FAIL ' + str({k: v for k, v in res.items() if k.startswith('kwn_')})}"
                  f" (orig had heading-last pages: {res['kwn_orig_heading_pages']}){note}")
        except Exception as exc:  # report and continue with the next file
            ok = False
            print(f"FAIL {pdf.name}: {type(exc).__name__}: {exc}")
        failures += 0 if ok else 1
    print(f"selftest: {len(files) - failures}/{len(files)} passed (work dir {work})"
          + (f"; {len(fig_problems)} figure check(s) FAILED" if fig_problems else "; figure checks ok"))
    return 0 if failures == 0 and not fig_problems else 1


# ----------------------------------------------------------------------------- preview

def cmd_preview(args: argparse.Namespace) -> int:
    from PIL import Image

    json_path = Path(args.json)
    spec = json.loads(json_path.read_text(encoding="utf-8"))
    assets = Path(args.assets_dir) if args.assets_dir else json_path.parent
    assets.mkdir(parents=True, exist_ok=True)
    work = fill_todo_defaults(spec)
    n = 0
    for section in work["sections"]:
        for b in section["blocks"]:
            if b["type"] != "figure":
                continue
            n += 1
            png = draw_figure(b, json_path.parent)
            new = assets / f"fig{n}_render.png"
            new.write_bytes(png)
            orig = assets / b.get("asset", f"fig{n}.png")
            if orig.exists():
                a, c = Image.open(orig).convert("RGB"), Image.open(new).convert("RGB")
                sheet = Image.new("RGB", (a.width + c.width + 20, max(a.height, c.height)), "white")
                sheet.paste(a, (0, 0)); sheet.paste(c, (a.width + 20, 0))
                sheet.save(assets / f"fig{n}_compare.png")
            print(f"wrote {new}")
    return 0


# ----------------------------------------------------------------------------- CLI

def cmd_extract(args: argparse.Namespace) -> int:
    spec = extract_pdf(Path(args.pdf), Path(args.assets_dir) if args.assets_dir else None)
    Path(args.json).write_text(json.dumps(spec, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    todos = find_todos(spec)
    print(f"wrote {args.json} ({len(todos)} __TODO__ markers in figure data)")
    return 0


def cmd_render(args: argparse.Namespace) -> int:
    json_path = Path(args.json)
    try:
        spec = json.loads(json_path.read_text(encoding="utf-8"))
        render_spec(spec, Path(args.pdf), json_path.parent, allow_todo=args.allow_todo,
                    keep_with_next=args.keep_with_next)
    except TodoLeft as exc:
        print(f"ERROR: {len(exc.paths)} unresolved {TODO} marker(s); fill them from the figure PNGs, "
              "or pass --allow-todo for a throw-away test render:", file=sys.stderr)
        for p in exc.paths[:40]:
            print(f"  {p}", file=sys.stderr)
        return 2
    except (ValueError, KeyError, json.JSONDecodeError) as exc:
        print(f"ERROR: invalid spec: {type(exc).__name__}: {exc}", file=sys.stderr)
        return 2
    print(f"wrote {args.pdf}")
    return 0


def build_parser() -> argparse.ArgumentParser:
    parser = argparse.ArgumentParser(description=__doc__.split("\n")[0])
    sub = parser.add_subparsers(dest="cmd", required=True)
    p = sub.add_parser("extract", help="PDF -> editable JSON (+ original figures)")
    p.add_argument("pdf"); p.add_argument("json"); p.add_argument("--assets-dir")
    p.set_defaults(func=cmd_extract)
    p = sub.add_parser("render", help="JSON -> PDF (refuses '__TODO__')")
    p.add_argument("json"); p.add_argument("pdf")
    p.add_argument("--allow-todo", action="store_true", help="test only: draw dummy values for __TODO__")
    p.add_argument("--keep-with-next", action="store_true",
                   help="opt-in: headings stay with the start of the next block (paragraph 2 lines, table header + 2 "
                        "rows, whole figure, 2 bullets); table columns are widened so SKU-like tokens are not cut")
    p.set_defaults(func=cmd_render)
    p = sub.add_parser("preview", help="draw the figures of a JSON next to the original PNGs")
    p.add_argument("json"); p.add_argument("--assets-dir")
    p.set_defaults(func=cmd_preview)
    p = sub.add_parser("selftest", help="round trip extract -> render -> compare on original PDFs")
    p.add_argument("--dir", default=os.environ.get("SPEC_PDF_ORIG_DIR", "."))
    p.add_argument("--all", action="store_true"); p.add_argument("--count", type=int, default=5)
    p.add_argument("--keep", help="keep the work files in this directory")
    p.set_defaults(func=cmd_selftest)
    return parser


def main(argv: list[str] | None = None) -> int:
    args = build_parser().parse_args(argv)
    return int(args.func(args))


if __name__ == "__main__":
    sys.exit(main())
