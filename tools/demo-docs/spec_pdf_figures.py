"""Figure drawing for spec_pdf.py: type plate, connection diagram, bar chart.

Every function takes the figure ``data`` dict (schema: see the docstring of
spec_pdf.py) and returns PNG bytes. Output is deterministic: no timestamps,
no random state except a seeded generator for the barcode.
"""
from __future__ import annotations

import hashlib
import io
import random
import textwrap
from typing import Any

import matplotlib

matplotlib.use("Agg")
import matplotlib.pyplot as plt  # noqa: E402
from matplotlib.patches import FancyBboxPatch, Polygon, Rectangle  # noqa: E402

TODO = "__TODO__"

PNG_META = {"Software": None}

CABLE_COLORS: dict[str, str] = {
    "teal": "#16707a",
    "turquoise": "#1fb5ac",
    "violet": "#7b3fbf",
    "orange": "#f08a24",
    "pink": "#e75b9b",
    "magenta": "#c2189c",
    "brown": "#8b5a2b",
    "olive": "#7d8b2a",
    "red": "#d62728",
    "blue": "#1f5fbf",
    "green": "#2e8b3d",
    "yellow": "#d9b300",
    "grey": "#808080",
    "gray": "#808080",
    "black": "#222222",
    "purple": "#6a2c91",
    "cyan": "#17a2b8",
    "navy": "#1b2a6b",
    "lime": "#6fbf1f",
}

NODE_POSITIONS = ("top_left", "top", "top_right", "left", "bottom_left", "bottom_right", "bottom")

# ---------------------------------------------------------------- helpers


def _to_png(fig: plt.Figure, tight: bool = False) -> bytes:
    buf = io.BytesIO()
    kwargs: dict[str, Any] = {"format": "png", "dpi": 100, "metadata": PNG_META}
    if tight:
        kwargs.update(bbox_inches="tight", pad_inches=0.1)
    fig.savefig(buf, **kwargs)
    plt.close(fig)
    return buf.getvalue()


def _fit_fontsize(fig: plt.Figure, text: str, size: float, max_px: float, **kw: Any) -> float:
    """Return a font size (pt) <= size so that ``text`` is at most max_px wide."""
    renderer = fig.canvas.get_renderer()
    probe = fig.text(0, 0, text, fontsize=size, **kw)
    width = probe.get_window_extent(renderer).width
    probe.remove()
    if width <= max_px:
        return size
    return max(5.0, size * max_px / width)


def _truncate(text: str, limit: int) -> str:
    return text if len(text) <= limit else text[:limit] + "…"


def _px(value: float) -> float:
    """Pixels at 100 dpi to points."""
    return value * 0.72


def _pixel_axes(fig: plt.Figure, width: int, height: int) -> plt.Axes:
    ax = fig.add_axes([0, 0, 1, 1])
    ax.set_xlim(0, width)
    ax.set_ylim(height, 0)
    ax.axis("off")
    return ax


# ------------------------------------------------------------- type plate


def _draw_screw(ax: plt.Axes, cx: float, cy: float) -> None:
    ax.add_patch(plt.Circle((cx, cy), 11, fc="#aeb2b8", ec="#4b4f55", lw=_px(2)))
    ax.plot([cx - 7, cx + 7], [cy, cy], color="#4b4f55", lw=_px(2.5), solid_capstyle="round")


def _draw_class2_symbol(ax: plt.Axes) -> None:
    ax.add_patch(Rectangle((812, 242), 87, 87, fc="none", ec="#111111", lw=_px(4)))
    ax.add_patch(Rectangle((832, 262), 47, 47, fc="none", ec="#111111", lw=_px(4)))


def _draw_weee_symbol(ax: plt.Axes) -> None:
    bin_pts = [(828, 372), (884, 372), (876, 438), (836, 438)]
    ax.add_patch(Polygon(bin_pts, closed=True, fc="none", ec="#111111", lw=_px(4)))
    ax.plot([815, 896], [360, 450], color="#111111", lw=_px(4))
    ax.plot([896, 815], [360, 450], color="#111111", lw=_px(4))


def _draw_barcode(ax: plt.Axes, seed_text: str) -> None:
    rng = random.Random(hashlib.sha256(seed_text.encode("utf-8")).hexdigest())
    x, x_end = 90.0, 700.0
    while x < x_end:
        bar = rng.choice((1, 2, 2, 3, 4, 5))
        gap = rng.choice((1, 2, 3))
        ax.add_patch(Rectangle((x, 468), bar, 41, fc="#111111", ec="none"))
        x += bar + gap


SYMBOLS = {"double_insulation": _draw_class2_symbol, "weee": _draw_weee_symbol}


def draw_type_plate(data: dict[str, Any]) -> bytes:
    """Rating label: model name, label/value rows, symbols, barcode."""
    fig = plt.figure(figsize=(10, 5.6), dpi=100)
    ax = _pixel_axes(fig, 1000, 560)
    ax.add_patch(FancyBboxPatch((12, 12), 976, 536, boxstyle="round,pad=0,rounding_size=24",
                                fc="#c9ccd1", ec="#55595f", lw=_px(4.5)))
    ax.add_patch(FancyBboxPatch((31, 31), 938, 498, boxstyle="round,pad=0,rounding_size=18",
                                fc="none", ec="#7a7f86", lw=_px(2)))
    for cx, cy in ((52, 52), (948, 52), (52, 508), (948, 508)):
        _draw_screw(ax, cx, cy)
    ax.text(500, 72, data.get("title", "RATING LABEL"), ha="center", va="center",
            fontsize=_px(30), fontweight="bold", color="#2a2d31")
    ax.plot([80, 920], [101, 101], color="#55595f", lw=_px(2))
    ax.text(90, 142, "Model", ha="left", va="center", fontsize=_px(19), color="#2a2d31")
    ax.text(90, 172, _truncate(str(data["model"]), 40), ha="left", va="center",
            fontsize=_px(30), fontweight="bold", color="#111111")
    rows = data.get("rows", [])
    for i, row in enumerate(rows[:5]):
        cy = 238 + 50 * i
        ax.text(90, cy, row["label"], ha="left", va="center", fontsize=_px(24.5), color="#3a3f45")
        ax.text(370, cy, row["value"], ha="left", va="center", fontsize=_px(26.5),
                fontweight="bold", color="#111111")
        ax.plot([90, 760], [cy + 22, cy + 22], color="#a3a8ae", lw=_px(1.5))
    for name in data.get("symbols", ["double_insulation", "weee"]):
        SYMBOLS[name](ax)
    _draw_barcode(ax, str(data.get("barcode") or data["model"]))
    return _to_png(fig)


# ------------------------------------------------------- connection diagram

_BOX = {
    "top_left": (130, 119), "top": (437, 102), "top_right": (744, 119),
    "left": (130, 297), "bottom_left": (130, 475), "bottom_right": (744, 475), "bottom": (437, 475),
}
_ARROW_FROM_TO = {  # outer end, inner end (touching the centre box)
    "top_left": ((210, 160), (367, 242)), "top": ((437, 148), (437, 235)),
    "top_right": ((664, 160), (508, 242)), "left": ((210, 297), (367, 297)),
    "bottom_left": ((210, 434), (367, 352)), "bottom_right": ((664, 434), (508, 352)),
    "bottom": ((437, 430), (437, 360)),
}
_LABEL_AT = {
    "top_left": (283, 191), "top": (437, 183), "top_right": (590, 191),
    "left": (283, 280), "bottom_left": (284, 369), "bottom_right": (590, 369), "bottom": (437, 395),
}


def _node_box(ax: plt.Axes, cx: float, cy: float, w: float, h: float, fc: str, lw: float = 2.0) -> None:
    ax.add_patch(FancyBboxPatch((cx - w / 2, cy - h / 2), w, h, boxstyle="round,pad=0,rounding_size=6",
                                fc=fc, ec="#333333", lw=_px(lw)))


def _arrow(ax: plt.Axes, start: tuple[float, float], end: tuple[float, float], style: str,
           color: str = "#333333", lw: float = 2.3) -> None:
    ax.annotate("", xy=end, xytext=start, arrowprops=dict(arrowstyle=style, color=color,
                                                           lw=_px(lw), shrinkA=0, shrinkB=0,
                                                           mutation_scale=14))


def _cable_hex(name: str) -> str:
    if name.startswith("#"):
        return name
    key = name.lower().replace(" cable", "").strip()
    if key not in CABLE_COLORS:
        raise ValueError(f"unknown cable colour '{name}'; use one of {sorted(CABLE_COLORS)} or '#rrggbb'")
    return CABLE_COLORS[key]


def _center_label(text: str) -> tuple[str, float]:
    lines = textwrap.wrap(_truncate(text, 55), width=22)
    return "\n".join(lines), (10.5 if len(lines) <= 2 else 8.5)


def _text_width_px(text: str, size: float, **kw: Any) -> float:
    fig = plt.figure(figsize=(1, 1), dpi=100)
    probe = fig.text(0, 0, text, fontsize=size, **kw)
    width = probe.get_window_extent(fig.canvas.get_renderer()).width
    plt.close(fig)
    return width


def draw_connection_diagram(data: dict[str, Any]) -> bytes:
    """Centre box (the product), 1-7 peripheral boxes with wire labels, optional service tool + cable.

    Like the originals, the canvas gets wider when the title is wider than the 874 px diagram.
    """
    base_w, height = 874, 571
    width = max(base_w, round(0.984 * _text_width_px(data["title"], 14.3, fontweight="bold") + 23.9))
    fig = plt.figure(figsize=(width / 100, height / 100), dpi=100)
    ax = _pixel_axes(fig, width, height)
    ax.set_xlim(-(width - base_w) / 2, base_w + (width - base_w) / 2)
    ax.text(base_w / 2, 20, data["title"], ha="center", va="center", fontsize=14.3, fontweight="bold")
    nodes = {n["pos"]: n for n in data["nodes"]}
    for pos in NODE_POSITIONS:
        node = nodes.get(pos)
        if node is None:
            continue
        cx, cy = _BOX[pos]
        _node_box(ax, cx, cy, 181, 69, "#f3f4f6")
        ax.text(cx, cy, node["label"], ha="center", va="center", fontsize=10)
        _arrow(ax, *_ARROW_FROM_TO[pos], style="<|-|>,head_length=0.35,head_width=0.18")
        ax.text(*_LABEL_AT[pos], node["wire"], ha="center", va="center", fontsize=8.5,
                style="italic", color="#555555")
    _node_box(ax, 437, 297, 214, 103, "#dfe8f4")
    label, size = _center_label(data["center"])
    ax.text(437, 297, label, ha="center", va="center", fontsize=size, fontweight="bold", linespacing=1.05)
    service = data.get("service")
    if service:
        _draw_service(ax, service)
    return _to_png(fig)


def _draw_service(ax: plt.Axes, service: dict[str, Any]) -> None:
    color = _cable_hex(service["cable"])
    _node_box(ax, 770, 297, 146, 69, "#fff3e0")
    ax.text(770, 297, service["label"], ha="center", va="center", fontsize=10)
    _arrow(ax, (697, 297), (551, 297), style="-|>,head_length=0.4,head_width=0.2", color=color, lw=4)
    ax.text(621, 275, f"port {service['port']}", ha="center", va="center", fontsize=9.5, fontweight="bold")
    cable_text = service["cable"] if service["cable"].endswith("cable") else f"{service['cable']} cable"
    ax.text(621, 324, cable_text, ha="center", va="center", fontsize=9, fontweight="bold", color=color)


# ------------------------------------------------------------------ chart


def draw_chart(data: dict[str, Any]) -> bytes:
    """Vertical bar chart with value labels and one or more highlighted bars."""
    categories = [str(c) for c in data["categories"]]
    values = [float(v) for v in data["values"]]
    if len(categories) != len(values):
        raise ValueError("chart: categories and values must have the same length")
    decimals = int(data.get("decimals", 1))
    highlight = set(int(i) for i in data.get("highlight", []))
    fig, ax = plt.subplots(figsize=(9.9, 5.72), dpi=100)
    colors = ["#e45756" if i in highlight else "#4c78a8" for i in range(len(values))]
    bars = ax.bar(categories, values, color=colors, edgecolor="#333333", linewidth=0.8, zorder=3)
    top = max(values) * 1.18 if values and max(values) > 0 else 1.0
    ax.set_ylim(0, top)
    ax.grid(axis="y", color="#e6e6e6", linewidth=0.8, zorder=0)
    for bar, value in zip(bars, values):
        ax.text(bar.get_x() + bar.get_width() / 2, value, f"{value:.{decimals}f}", ha="center",
                va="bottom", fontsize=11, fontweight="bold", zorder=4)
    ax.set_xlabel(data["x_label"], fontsize=11)
    ax.set_ylabel(data["y_label"], fontsize=11)
    ax.tick_params(labelsize=11)
    size = _fit_fontsize(fig, data["title"], 13.2, 920, fontweight="bold")
    ax.set_title(data["title"], fontsize=size, fontweight="bold")
    fig.tight_layout()
    return _to_png(fig)


def _need(data: dict[str, Any], keys: tuple[str, ...]) -> list[str]:
    return [f"missing '{k}'" for k in keys if k not in data]


def validate(kind: str, data: dict[str, Any]) -> list[str]:
    """Return human readable problems of a figure's data (empty list = ok)."""
    if kind == "image":
        return _need(data, ("src",))
    if kind == "type_plate":
        problems = _need(data, ("model", "rows"))
        rows = data.get("rows", [])
        if not 1 <= len(rows) <= 5 or any("label" not in r or "value" not in r for r in rows):
            problems.append("rows: 1 to 5 entries, each with 'label' and 'value'")
        return problems + [f"unknown symbol '{s}'" for s in data.get("symbols", []) if s not in SYMBOLS]
    if kind == "connection_diagram":
        problems = _need(data, ("title", "center", "nodes"))
        nodes = data.get("nodes", [])
        if not 1 <= len(nodes) <= 7:
            problems.append("nodes: 1 to 7 entries")
        positions = [n.get("pos") for n in nodes]
        problems += [f"unknown node pos '{p}', use {list(NODE_POSITIONS)}" for p in positions if p not in NODE_POSITIONS]
        problems += [f"duplicate node pos '{p}'" for p in set(positions) if positions.count(p) > 1]
        problems += [f"node needs 'label' and 'wire': {n}" for n in nodes if "label" not in n or "wire" not in n]
        service = data.get("service")
        if service:
            problems += [f"service: missing '{k}'" for k in ("label", "port", "cable") if k not in service]
            try:
                _cable_hex(service.get("cable", "teal"))
            except ValueError as exc:
                problems.append(str(exc))
        return problems
    if kind == "chart":
        problems = _need(data, ("title", "x_label", "y_label", "categories", "values"))
        cats, vals = data.get("categories", []), data.get("values", [])
        if len(cats) != len(vals) or not vals:
            problems.append("categories and values need the same, non-zero length")
        for v in vals:
            try:
                float(v)
            except (TypeError, ValueError):
                problems.append(f"value {v!r} is not a number")
        n = len(vals)
        problems += [f"highlight index {i} out of range" for i in data.get("highlight", []) if not 0 <= int(i) < n]
        return problems
    return [f"unknown figure kind '{kind}'"]


DRAWERS = {
    "type_plate": draw_type_plate,
    "connection_diagram": draw_connection_diagram,
    "chart": draw_chart,
}
