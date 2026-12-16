"""Tests of check_consistency.py (plain asserts).

Run: python3 -m pytest tools/demo-docs/tests        (if pytest exists)
 or: python3 tools/demo-docs/tests/test_check_consistency.py
The PDF tests need reportlab and pymupdf (venv python of the CC-42160 scratchpad) and skip otherwise.
"""
import json
import sys
import tempfile
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))

import check_consistency as cc  # noqa: E402

FIXTURES = Path(__file__).resolve().parent / "fixtures"

TORQUE_FACT = {
    "id": "torque_fastening", "category": "torque", "value": "35", "unit": "N·m",
    "display_en": "35 N·m", "basis": "D1",
    "topic_regex": "(?i)torque|drehmoment|tighten",
    "value_regex": r"(\d+(?:[.,]\d+)?)\s*N\s*[·*.⋅∙]?\s*m\b",
    "allowed_values": [],
}
PRESSURE_FACT = {
    "id": "max_pressure", "category": "pressure_rating", "value": "1.5", "unit": "bar",
    "display_en": "1.5 bar", "basis": "gen1",
    "topic_regex": "(?i)pressure|druck",
    "value_regex": r"(\d+(?:[.,]\d+)?)\s*bar\b",
    "allowed_values": [],
}


def sheet(*facts, brand="Senseheat"):
    return {"sku": "X-1", "brand": brand, "facts": list(facts)}


def run(factsheet, docs, attrs=None):
    """docs: {name: markdown text}. Returns the report."""
    with tempfile.TemporaryDirectory() as tmp:
        paths = []
        for name, text in docs.items():
            p = Path(tmp) / name
            p.write_text(text, encoding="utf-8")
            paths.append(p)
        return cc.check_product(factsheet, paths, attrs)


def types(report):
    return [f["type"] for f in report["findings"]]


def test_torque_conflict_35_vs_25():
    doc = "# Manual\n\n## 6 Mounting\n\nTighten the hex with a spanner to 25 Nm. Do not use PTFE tape.\n"
    report = run(sheet(TORQUE_FACT), {"a-user-manual.md": doc})
    assert types(report) == ["CONFLICT"]
    f = report["findings"][0]
    assert f["fact_id"] == "torque_fastening"
    assert f["doc"] == "a-user-manual.md"
    assert f["found"] == "25 Nm" and f["expected"] == "35 N·m"
    assert "25 Nm" in f["quote"]
    assert "line 5" in f["location"] and "Mounting" in f["location"]
    assert cc.exit_code_for(report["summary"]) == 1


def test_torque_unit_variants_pass():
    doc = "Tighten to 35 N·m.\n\nTighten to 35 Nm.\n\nTighten to 35 N m.\n\nTighten to 35 N*m.\n\nTighten to 35,0 Nm.\n"
    report = run(sheet(TORQUE_FACT), {"a.md": doc})
    assert report["findings"] == [], report["findings"]
    assert cc.exit_code_for(report["summary"]) == 0


def test_decimal_comma_passes_and_wrong_value_fails():
    ok = "Maximum pressure 1,5 bar at the thread.\n\nDer Druck beträgt 1.5 bar.\n"
    assert run(sheet(PRESSURE_FACT), {"a.md": ok})["findings"] == []
    bad = "Maximum pressure 2,5 bar at the thread.\n"
    report = run(sheet(PRESSURE_FACT), {"a.md": bad})
    assert types(report) == ["CONFLICT"]
    assert report["findings"][0]["found"] == "2,5 bar"


def test_unit_mismatch_is_conflict():
    report = run(sheet(PRESSURE_FACT), {"a.md": "Maximum pressure 1.5 bar.\n"})
    assert report["findings"] == []
    fact = dict(PRESSURE_FACT, value_regex=r"(\d+(?:[.,]\d+)?)\s*(?:bar|mbar)\b")
    report = run(sheet(fact), {"a.md": "Maximum pressure 1.5 mbar.\n"})
    assert types(report) == ["CONFLICT"]


def test_thousands_separator_is_not_a_conflict():
    fact = {
        "id": "hours", "value": "2000", "unit": "h", "topic_regex": "(?i)interval|intervall",
        "value_regex": r"(\d[\d.,]*)\s*(?:operating hours|Betriebsstunden)", "allowed_values": [],
    }
    doc = "Interval: every 2,000 operating hours.\n\nIntervall: alle 2.000 Betriebsstunden.\n"
    assert run(sheet(fact), {"a.md": doc})["findings"] == []


def test_range_fact():
    fact = {
        "id": "range", "value": "-50 to 250", "unit": "°C", "topic_regex": "(?i)measuring range|messbereich",
        "value_regex": r"([-−–]?\s?\d+)\s*°\s*C?\s*(?:to|bis|-|–)\s*([-−–]?\s?\d+)\s*°\s*C",
        "allowed_values": [],
    }
    good = "Measuring range −50 °C to 250 °C.\n\nMessbereich -50°C bis 250°C.\n"
    assert run(sheet(fact), {"a.md": good})["findings"] == []
    bad = "Measuring range −40 °C to 250 °C.\n"
    assert types(run(sheet(fact), {"a.md": bad})) == ["CONFLICT"]


def test_allowed_values():
    fact = dict(TORQUE_FACT, allowed_values=["25"])
    report = run(sheet(fact), {"a.md": "Tighten to 25 Nm.\n\nTighten to 35 Nm.\n"})
    assert report["findings"] == []
    report = run(sheet(fact), {"a.md": "Tighten to 18 Nm.\n"})
    assert types(report) == ["CONFLICT"]


def test_all_captures_in_a_unit_are_checked():
    doc = "Tighten the cover to 35 Nm and the base to 25 Nm.\n"
    report = run(sheet(TORQUE_FACT), {"a.md": doc})
    assert types(report) == ["CONFLICT"]
    assert report["findings"][0]["found"] == "25 Nm"


def test_table_row_and_header_unit():
    doc = (
        "| Bolt size | Target torque (Nm) |\n|---|---|\n| M8 | 18 |\n| M10 | 35 |\n"
    )
    report = run(sheet(TORQUE_FACT), {"a.md": doc})
    assert types(report) == ["CONFLICT"]
    assert report["findings"][0]["found"] == "18 Nm"
    assert "M8" in report["findings"][0]["quote"]


def test_brand_mismatch_known_brand_and_kv():
    doc = "# Guide\n\nThis is the SensePro Documentation Library.\n\nBrand: Acmeheat\n"
    report = run(sheet(TORQUE_FACT), {"a.md": doc})
    found = sorted(f["found"] for f in report["findings"] if f["type"] == "BRAND_MISMATCH")
    assert found == ["Acmeheat", "SensePro"]
    assert cc.exit_code_for(report["summary"]) == 1
    ok = "**Brand:** Senseheat | **Merchant:** Industrial Thermal Co\n"
    assert run(sheet(TORQUE_FACT), {"a.md": ok})["findings"] == []


def test_missing_is_warning_unless_strict():
    fact = dict(TORQUE_FACT, expect_in=["user-manual"])
    report = run(sheet(fact), {"p-x-user-manual.md": "Nothing here.\n"})
    assert types(report) == ["MISSING"]
    assert cc.exit_code_for(report["summary"]) == 0
    assert cc.exit_code_for(report["summary"], strict_missing=True) == 1
    other = run(sheet(fact), {"p-x-benutzerhandbuch-de.md": "Nichts.\n"})
    assert other["findings"] == []


def test_attribute_mismatch():
    fact = dict(PRESSURE_FACT, basis="attribute:maxpressure")
    attrs = {"abstract_attributes": {"maxpressure": "2.5 bar"}, "concrete": []}
    report = run(sheet(fact), {"a.md": "Maximum pressure 1.5 bar.\n"}, attrs)
    assert types(report) == ["ATTRIBUTE_MISMATCH"]
    attrs_ok = {"abstract_attributes": {"maxpressure": "1,5 bar"}, "concrete": []}
    assert run(sheet(fact), {"a.md": "Maximum pressure 1.5 bar.\n"}, attrs_ok)["findings"] == []
    attrs_concrete = {"abstract_attributes": {}, "concrete": [{"sku": "X-1-1", "attributes": {"maxpressure": "1.5 bar"}}]}
    assert run(sheet(fact), {"a.md": "Maximum pressure 1.5 bar.\n"}, attrs_concrete)["findings"] == []


def test_attribute_range_normalisation():
    fact = {
        "id": "range", "value": "-50 to 250", "unit": "°C", "basis": "attribute:measuringrange",
        "topic_regex": "(?i)range", "value_regex": r"(\d+)\s*°C\s*to\s*(\d+)", "allowed_values": [],
    }
    attrs = {"abstract_attributes": {"measuringrange": "-50°C to 250°C"}, "concrete": []}
    assert run(sheet(fact), {"a.md": "Range.\n"}, attrs)["findings"] == []


def test_usage_errors():
    assert cc.main(["--factsheet", "/nonexistent.json", "--doc", "/nonexistent.md"]) == 2
    assert cc.main([]) == 2
    with tempfile.TemporaryDirectory() as tmp:
        bad = Path(tmp) / "f.json"
        bad.write_text(json.dumps(sheet(dict(TORQUE_FACT, topic_regex="(unclosed"))), encoding="utf-8")
        doc = Path(tmp) / "d.md"
        doc.write_text("x\n", encoding="utf-8")
        assert cc.main(["--factsheet", str(bad), "--doc", str(doc)]) == 2


def test_cli_reports_and_exit_codes():
    with tempfile.TemporaryDirectory() as tmp:
        tmp = Path(tmp)
        (tmp / "f.json").write_text(json.dumps(sheet(TORQUE_FACT)), encoding="utf-8")
        (tmp / "bad.md").write_text("Tighten to 25 Nm.\n", encoding="utf-8")
        (tmp / "good.md").write_text("Tighten to 35 Nm.\n", encoding="utf-8")
        code = cc.main(["--factsheet", str(tmp / "f.json"), "--doc", str(tmp / "bad.md"),
                        "--report", str(tmp / "r.json"), "--markdown", str(tmp / "r.md")])
        assert code == 1
        data = json.loads((tmp / "r.json").read_text())
        assert data["summary"] == {"CONFLICT": 1} and data["exit_code"] == 1
        assert "CONFLICT" in (tmp / "r.md").read_text()
        assert cc.main(["--factsheet", str(tmp / "f.json"), "--doc", str(tmp / "good.md")]) == 0


def test_batch_mode():
    with tempfile.TemporaryDirectory() as tmp:
        tmp = Path(tmp)
        out, docs, attrs = tmp / "out", tmp / "docs", tmp / "attrs"
        (out / "AB-1").mkdir(parents=True)
        docs.mkdir()
        attrs.mkdir()
        (out / "AB-1" / "factsheet.json").write_text(
            json.dumps({"sku": "AB-1", "brand": "Senseheat", "facts": [TORQUE_FACT]}), encoding="utf-8")
        (docs / "product-ab-1-user-manual.md").write_text("Tighten to 35 Nm.\n", encoding="utf-8")
        (docs / "product-ab-1-benutzerhandbuch-de.md").write_text("Drehmoment 25 Nm.\n", encoding="utf-8")
        code = cc.main(["--batch", str(out), "--docs-root", str(docs), "--attrs-root", str(attrs),
                        "--report", str(tmp / "b.json")])
        assert code == 1
        report = json.loads((tmp / "b.json").read_text())
        assert report["summary"] == {"CONFLICT": 1}
        assert [d["class"] for d in report["products"][0]["docs"]] == ["user-manual", "de-manual"]
        (docs / "product-ab-1-benutzerhandbuch-de.md").write_text("Drehmoment 35 Nm.\n", encoding="utf-8")
        assert cc.main(["--batch", str(out), "--docs-root", str(docs)]) == 0


def test_fixture_factsheet_is_valid():
    sheet_json = json.loads((FIXTURES / "TS-PT100-202.factsheet.json").read_text(encoding="utf-8"))
    cc.prepare_factsheet(sheet_json)


# ---- PDF tests (reportlab + pymupdf) ------------------------------------------------

def _write_png(path: Path) -> None:
    import struct
    import zlib

    def chunk(kind: bytes, data: bytes) -> bytes:
        return struct.pack(">I", len(data)) + kind + data + struct.pack(">I", zlib.crc32(kind + data) & 0xFFFFFFFF)

    width, height = 8, 4
    raw = b"".join(b"\x00" + b"\xff\x00\x00" * width for _ in range(height))
    path.write_bytes(b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0))
                     + chunk(b"IDAT", zlib.compress(raw)) + chunk(b"IEND", b""))


def _make_pdf(path: Path, with_image: bool = False):
    from reportlab.lib import colors
    from reportlab.lib.pagesizes import A4
    from reportlab.lib.styles import getSampleStyleSheet
    from reportlab.platypus import Image, Paragraph, SimpleDocTemplate, Table, TableStyle

    styles = getSampleStyleSheet()
    story = [
        Paragraph("Spec", styles["Title"]),
        Paragraph("Brand: SensePro. The sensor needs a torque of 25 Nm at the thread.", styles["Normal"]),
        Table(
            [["Item", "Value"], ["Tightening torque", "35 Nm with washer"], ["Max pressure", "1,5 bar"]],
            style=TableStyle([("GRID", (0, 0), (-1, -1), 0.5, colors.black)]),
        ),
    ]
    if with_image:
        png = path.with_suffix(".png")
        _write_png(png)
        story.append(Image(str(png), 40, 20))
    SimpleDocTemplate(str(path), pagesize=A4).build(story)


def _pdf_available() -> bool:
    try:
        import pymupdf  # noqa: F401
        import reportlab  # noqa: F401
    except ImportError:
        return False
    return True


def test_pdf_text_and_table():
    if not _pdf_available():
        print("SKIPPED test_pdf_text_and_table (no reportlab/pymupdf)")
        return
    with tempfile.TemporaryDirectory() as tmp:
        pdf = Path(tmp) / "product-x-1-technical-specifications.pdf"
        _make_pdf(pdf)
        report = cc.check_product(sheet(TORQUE_FACT, PRESSURE_FACT), [pdf], None)
        conflicts = [f for f in report["findings"] if f["type"] == "CONFLICT"]
        assert [(f["fact_id"], f["found"]) for f in conflicts] == [("torque_fastening", "25 Nm")], conflicts
        assert "page 1" in conflicts[0]["location"]
        assert not any(f["fact_id"] == "max_pressure" for f in conflicts)  # 1,5 bar == 1.5 bar
        brand = [f for f in report["findings"] if f["type"] == "BRAND_MISMATCH"]
        assert [f["found"] for f in brand] == ["SensePro"]
        assert report["docs"][0]["class"] == "spec"


def test_pdf_image_warning_and_figures_sidecar():
    if not _pdf_available():
        print("SKIPPED test_pdf_image_warning_and_figures_sidecar (no reportlab/pymupdf)")
        return
    if True:
        with tempfile.TemporaryDirectory() as tmp:
            pdf = Path(tmp) / "doc.pdf"
            _make_pdf(pdf, with_image=True)
            plain = cc.check_product(sheet(PRESSURE_FACT), [pdf], None)
            assert any("figure content not text-checked" in w for w in plain["warnings"]), plain["warnings"]
            pdf.with_suffix(".figures.json").write_text(
                json.dumps(["Type plate", "Max. torque 18 Nm"]), encoding="utf-8")
            sidecar = cc.check_product(sheet(TORQUE_FACT), [pdf], None)
            assert not any("not text-checked" in w for w in sidecar["warnings"])
            figure_conflicts = [f for f in sidecar["findings"]
                                if f["type"] == "CONFLICT" and "figure sidecar" in f["location"]]
            assert [f["found"] for f in figure_conflicts] == ["18 Nm"], sidecar["findings"]


def test_brand_multiword_value():
    own = sheet(TORQUE_FACT, brand="Example Company")
    ok = "**Brand:** Example Company | **Merchant:** Industrial Thermal Co\n\nBrand: Example Company, since 1990\n\nMarke: Example Company - Demo\n"
    assert run(own, {"a.md": ok})["findings"] == []
    bad = "**Brand:** Example Corp | **Merchant:** X\n"
    report = run(own, {"a.md": bad})
    assert [f["found"] for f in report["findings"]] == ["Example Corp"]
    table = "| Brand | example company |\n|---|---|\n| Brand | Example Company |\n"
    assert run(own, {"a.md": table})["findings"] == []


def test_figures_sidecar_object_and_label_value_formats():
    if not _pdf_available():
        print("SKIPPED test_figures_sidecar_object_and_label_value_formats (no reportlab/pymupdf)")
        return
    with tempfile.TemporaryDirectory() as tmp:
        pdf = Path(tmp) / "doc.pdf"
        _make_pdf(pdf)
        pdf.with_suffix(".figures.json").write_text(json.dumps([
            {"label": "Tightening torque", "value": "18 N m"},
            "Max torque: 35 Nm",
            "Type plate",
        ]), encoding="utf-8")
        report = cc.check_product(sheet(TORQUE_FACT), [pdf], None)
        fig = [f for f in report["findings"] if "figure sidecar" in (f.get("location") or "")]
        assert [(f["location"], f["found"]) for f in fig] == [("figure sidecar item 1", "18 N m")], fig
        assert "Tightening torque: 18 N m" in fig[0]["quote"]


def test_allowed_brands():
    fs = sheet(TORQUE_FACT, brand="Kit Brand")
    doc = "Brand: ValveCraft\n\nParts by SensePro and ValveCraft.\n\nBrand: Acme Parts\n"
    found = sorted(f["found"] for f in run(fs, {"a.md": doc})["findings"])
    assert found == ["Acme Parts", "SensePro", "ValveCraft"], found
    fs["allowed_brands"] = ["valvecraft", "Acme Parts"]
    found = sorted(f["found"] for f in run(fs, {"a.md": doc})["findings"])
    assert found == ["SensePro"], found
    fs["allowed_brands"] = ["Acme"]  # whole phrase only
    assert "Acme Parts" in [f["found"] for f in run(fs, {"a.md": doc})["findings"]]


def test_brand_table_header_row_is_skipped():
    own = sheet(TORQUE_FACT, brand="Bundle of TPM, Coolete and AquaPure Industrial parts")
    doc = (
        "| Brand | Single price (gross) |\n|---|---|\n| Part A | 10 |\n\n"
        "| Item | Value |\n|---|---|\n| Brand | Bundle of TPM, Coolete and AquaPure Industrial parts |\n\n"
        "| Part | Brand |\n|---|---|\n| Brand | Part |\n| Brand | Menge |\n"
    )
    assert run(own, {"a.md": doc})["findings"] == []
    other = sheet(TORQUE_FACT, brand="Senseheat")
    bad = "| Item | Value |\n|---|---|\n| Brand | Acmeheat |\n"
    assert [f["found"] for f in run(other, {"a.md": bad})["findings"]] == ["Acmeheat"]


if __name__ == "__main__":
    failed = 0
    for name, fn in sorted(globals().items()):
        if name.startswith("test_") and callable(fn):
            try:
                fn()
                print(f"ok   {name}")
            except Exception as exc:  # noqa: BLE001
                failed += 1
                import traceback
                traceback.print_exc()
                print(f"FAIL {name}: {exc!r}")
    sys.exit(1 if failed else 0)
