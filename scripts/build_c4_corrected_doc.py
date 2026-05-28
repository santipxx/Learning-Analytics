from __future__ import annotations

import math
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont
from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_BREAK
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor


ROOT = Path(__file__).resolve().parents[1]
DOCS_DIR = ROOT / "docs"
ASSET_DIR = DOCS_DIR / "c4_corrected_assets"
OUT_DOCX = DOCS_DIR / "Diseno_C4_Proyecto2_Learning_Analytics_Laravel_APA_corregido.docx"

BLUE = RGBColor(46, 116, 181)
DARK_BLUE = RGBColor(31, 77, 120)
INK = RGBColor(32, 32, 32)
MUTED = RGBColor(95, 95, 95)
LIGHT_FILL = "F2F4F7"
CALLOUT_FILL = "E8EEF5"


def font_path(name: str = "arial.ttf") -> str | None:
    candidates = [
        Path("C:/Windows/Fonts") / name,
        Path("C:/Windows/Fonts/arial.ttf"),
        Path("/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"),
    ]
    for candidate in candidates:
        if candidate.exists():
            return str(candidate)
    return None


FONT_REGULAR = font_path("arial.ttf")
FONT_BOLD = font_path("arialbd.ttf") or FONT_REGULAR


def pil_font(size: int, bold: bool = False) -> ImageFont.FreeTypeFont | ImageFont.ImageFont:
    path = FONT_BOLD if bold else FONT_REGULAR
    if path:
        return ImageFont.truetype(path, size=size)
    return ImageFont.load_default()


def measure(draw: ImageDraw.ImageDraw, text: str, font: ImageFont.ImageFont) -> tuple[int, int]:
    box = draw.textbbox((0, 0), text, font=font)
    return box[2] - box[0], box[3] - box[1]


def wrap_text(
    draw: ImageDraw.ImageDraw,
    text: str,
    font: ImageFont.ImageFont,
    max_width: int,
) -> list[str]:
    lines: list[str] = []
    for raw in str(text).split("\n"):
        words = raw.split()
        if not words:
            lines.append("")
            continue
        current = words[0]
        for word in words[1:]:
            candidate = f"{current} {word}"
            if measure(draw, candidate, font)[0] <= max_width:
                current = candidate
            else:
                lines.append(current)
                current = word
        lines.append(current)
    return lines


def draw_wrapped_text(
    draw: ImageDraw.ImageDraw,
    box: tuple[int, int, int, int],
    text: str,
    font: ImageFont.ImageFont,
    fill: str = "#1F2937",
    align: str = "center",
    line_gap: int = 6,
) -> None:
    x, y, w, h = box
    lines = wrap_text(draw, text, font, w - 28)
    line_heights = [measure(draw, line or " ", font)[1] for line in lines]
    total_h = sum(line_heights) + line_gap * max(0, len(lines) - 1)
    cursor_y = y + max(10, (h - total_h) // 2)
    for line, line_h in zip(lines, line_heights):
        line_w = measure(draw, line, font)[0]
        if align == "left":
            cursor_x = x + 16
        else:
            cursor_x = x + (w - line_w) // 2
        draw.text((cursor_x, cursor_y), line, font=font, fill=fill)
        cursor_y += line_h + line_gap


def rounded_box(
    draw: ImageDraw.ImageDraw,
    xywh: tuple[int, int, int, int],
    title: str,
    subtitle: str | None = None,
    fill: str = "#FFFFFF",
    outline: str = "#315F8C",
    title_fill: str = "#0B2545",
    radius: int = 18,
    title_size: int = 30,
    subtitle_size: int = 24,
) -> None:
    x, y, w, h = xywh
    draw.rounded_rectangle((x, y, x + w, y + h), radius=radius, fill=fill, outline=outline, width=3)
    title_font = pil_font(title_size, True)
    if subtitle:
        title_area = max(56, min(92, int(h * 0.34)))
        draw_wrapped_text(draw, (x + 8, y + 12, w - 16, title_area - 20), title, title_font, fill=title_fill)
        divider_y = y + title_area
        draw.line((x + 22, divider_y, x + w - 22, divider_y), fill="#CBD5E1", width=2)
        draw_wrapped_text(
            draw,
            (x + 12, divider_y + 10, w - 24, h - title_area - 18),
            subtitle,
            pil_font(subtitle_size),
            fill="#334155",
            line_gap=4,
        )
    else:
        draw_wrapped_text(draw, (x + 10, y + 10, w - 20, h - 20), title, title_font, fill=title_fill)


def arrow(
    draw: ImageDraw.ImageDraw,
    start: tuple[int, int],
    end: tuple[int, int],
    color: str = "#475569",
    width: int = 4,
) -> None:
    draw.line((start[0], start[1], end[0], end[1]), fill=color, width=width)
    angle = math.atan2(end[1] - start[1], end[0] - start[0])
    size = 16
    left = (
        end[0] - size * math.cos(angle - math.pi / 6),
        end[1] - size * math.sin(angle - math.pi / 6),
    )
    right = (
        end[0] - size * math.cos(angle + math.pi / 6),
        end[1] - size * math.sin(angle + math.pi / 6),
    )
    draw.polygon([end, left, right], fill=color)


def diagram_canvas(title: str) -> tuple[Image.Image, ImageDraw.ImageDraw]:
    image = Image.new("RGB", (1800, 1050), "#FFFFFF")
    draw = ImageDraw.Draw(image)
    draw.rectangle((0, 0, 1800, 86), fill="#0B2545")
    draw.text((56, 25), title, font=pil_font(34, True), fill="#FFFFFF")
    draw.line((56, 1000, 1744, 1000), fill="#D7DEE8", width=2)
    return image, draw


def save_diagram(image: Image.Image, name: str) -> Path:
    ASSET_DIR.mkdir(parents=True, exist_ok=True)
    path = ASSET_DIR / name
    image.save(path, "PNG")
    return path


def build_context_diagram() -> Path:
    image, draw = diagram_canvas("C4 Nivel 1 - Contexto del sistema")
    system = (645, 365, 530, 260)
    rounded_box(
        draw,
        system,
        "Sistema Nacional de Learning Analytics",
        "Captura eventos academicos, calcula telemetria, predice riesgo y entrega alertas, dashboards y reportes.",
        fill="#E8F2FF",
        outline="#2E74B5",
        title_size=28,
        subtitle_size=22,
    )

    actors = [
        ((80, 160, 380, 120), "Estudiante", "Consulta eventos y acompanamiento."),
        ((80, 365, 380, 120), "Docente / Coordinador", "Revisa alertas y reportes."),
        ((80, 570, 380, 120), "Institucion educativa", "Gestiona cursos y programas."),
        ((1350, 120, 380, 118), "TEMA / LMS", "Accesos, entregas y notas."),
        ((1350, 270, 380, 118), "Evaluador automatico", "Resultados de pruebas."),
        ((1350, 420, 380, 118), "Repositorio de codigo", "Actividad de commits."),
        ((1350, 570, 380, 118), "Pair Programming", "Sesiones colaborativas."),
        ((1350, 735, 380, 118), "Entidad nacional", "Indicadores agregados."),
    ]
    for box, title, subtitle in actors:
        rounded_box(
            draw,
            box,
            title,
            subtitle,
            fill="#FFFFFF",
            outline="#94A3B8",
            title_fill="#0F172A",
            radius=16,
            title_size=26,
            subtitle_size=19,
        )

    for y in [220, 425, 630]:
        arrow(draw, (460, y), (645, 445 if y < 500 else 545), color="#64748B")
    for y in [179, 329, 479, 629, 794]:
        arrow(draw, (1350, y), (1175, 445 if y < 500 else 545), color="#64748B")

    draw.text((520, 910), "Limite del sistema: actores y fuentes externas quedan fuera de los microservicios internos.", font=pil_font(24), fill="#475569")
    return save_diagram(image, "figura_01_c4_nivel_1_contexto.png")


def build_container_diagram() -> Path:
    image, draw = diagram_canvas("C4 Nivel 2 - Contenedores y microservicios")
    rounded_box(draw, (110, 135, 360, 110), "Usuarios web", "Estudiante, docente y coordinador", fill="#FFFFFF", outline="#94A3B8", title_size=25, subtitle_size=20)
    rounded_box(draw, (110, 285, 360, 125), "Fuentes externas", "TEMA/LMS, evaluador, repositorio y pair programming", fill="#FFFFFF", outline="#94A3B8", title_size=25, subtitle_size=19)
    rounded_box(draw, (665, 190, 470, 135), "API Gateway Nginx", "Punto unico de entrada. Enruta /api/ms01 a /api/ms05.", fill="#E8F2FF", outline="#2E74B5", title_size=29, subtitle_size=21)
    arrow(draw, (470, 190), (665, 235))
    arrow(draw, (470, 350), (665, 282))

    services = [
        ((75, 440, 305, 135), "MS-01\nUsuarios", "Laravel API + Sanctum"),
        ((415, 440, 305, 135), "MS-02\nCaptura", "Webhooks + normalizacion"),
        ((755, 440, 305, 135), "MS-03\nTelemetria", "Metricas y agregados"),
        ((1095, 440, 305, 135), "MS-04\nRiesgo", "IA predictiva + alertas"),
        ((1435, 440, 305, 135), "MS-05\nDashboards", "Blade + reportes"),
    ]
    for box, title, subtitle in services:
        arrow(draw, (900, 325), (box[0] + box[2] // 2, 440), color="#64748B")
    for box, title, subtitle in services:
        rounded_box(draw, box, title, subtitle, fill="#F8FAFC", outline="#315F8C", title_fill="#0B2545", title_size=27, subtitle_size=20)

    for idx in range(1, len(services)):
        left = services[idx - 1][0]
        right = services[idx][0]
        arrow(draw, (left[0] + left[2], left[1] + 62), (right[0], right[1] + 62), color="#0F766E")

    dbs = [
        ((75, 725, 305, 100), "PostgreSQL MS-01"),
        ((415, 725, 305, 100), "PostgreSQL MS-02\nEventos + Outbox"),
        ((755, 725, 305, 100), "PostgreSQL MS-03\nMetricas"),
        ((1095, 725, 305, 100), "PostgreSQL MS-04\nRiesgo + Alertas"),
        ((1435, 725, 305, 100), "PostgreSQL MS-05\nSnapshots"),
    ]
    for box, label in dbs:
        rounded_box(draw, box, label, None, fill="#FFF7ED", outline="#C2410C", title_fill="#7C2D12", title_size=25)
        arrow(draw, (box[0] + box[2] // 2, 575), (box[0] + box[2] // 2, 725), color="#C2410C")

    rounded_box(
        draw,
        (610, 850, 580, 115),
        "Bus de eventos / cola",
        "Procesamiento asincrono y reintentos.",
        fill="#ECFDF5",
        outline="#0F766E",
        title_fill="#064E3B",
        title_size=27,
        subtitle_size=20,
    )
    return save_diagram(image, "figura_02_c4_nivel_2_contenedores.png")


def build_component_diagram(
    filename: str,
    title: str,
    inbound: list[str],
    controllers: list[str],
    services: list[str],
    models: list[str],
    outbound: list[str],
) -> Path:
    image, draw = diagram_canvas(title)
    rounded_box(draw, (60, 175, 310, 430), "Entradas", "\n".join(inbound), fill="#FFFFFF", outline="#94A3B8", title_size=27, subtitle_size=20)
    rounded_box(draw, (470, 145, 390, 185), "Rutas API / Web", "\n".join(controllers), fill="#E8F2FF", outline="#2E74B5", title_size=27, subtitle_size=20)
    rounded_box(draw, (470, 420, 390, 225), "Servicios de dominio", "\n".join(services), fill="#F8FAFC", outline="#315F8C", title_size=27, subtitle_size=20)
    rounded_box(draw, (980, 390, 390, 285), "Modelos y BD", "\n".join(models), fill="#FFF7ED", outline="#C2410C", title_fill="#7C2D12", title_size=27, subtitle_size=19)
    rounded_box(draw, (1430, 175, 310, 430), "Salidas", "\n".join(outbound), fill="#ECFDF5", outline="#0F766E", title_fill="#064E3B", title_size=27, subtitle_size=20)
    arrow(draw, (370, 385), (470, 240))
    arrow(draw, (665, 330), (665, 420), color="#315F8C")
    arrow(draw, (860, 535), (980, 535), color="#C2410C")
    arrow(draw, (1370, 535), (1430, 385), color="#0F766E")
    draw.text((470, 730), "Estructura Laravel usada: routes/api.php -> Controllers -> Services -> Models -> PostgreSQL / integraciones.", font=pil_font(26), fill="#475569")
    return save_diagram(image, filename)


def generate_diagrams() -> dict[str, Path]:
    diagrams = {
        "context": build_context_diagram(),
        "containers": build_container_diagram(),
        "ms01": build_component_diagram(
            "figura_03_ms01_componentes.png",
            "C4 Nivel 3 - MS-01 Usuarios e Instituciones",
            ["Registro de usuarios", "Login profesor/estudiante", "Catalogo institucional", "Cursos y matriculas"],
            ["AuthController", "AcademicIdentityController", "routes/api.php"],
            ["Autenticacion Sanctum", "Gestion academica", "Seed de datos demo"],
            ["User", "Institution", "AcademicProgram", "Course", "Enrollment", "PostgreSQL MS-01"],
            ["Tokens de acceso", "Catalogo para dashboard", "Listado de estudiantes", "Datos institucionales"],
        ),
        "ms02": build_component_diagram(
            "figura_04_ms02_componentes.png",
            "C4 Nivel 3 - MS-02 Captura e Integracion LMS",
            ["Eventos TEMA/LMS", "Evaluador automatico", "Repositorio de codigo", "Pair Programming"],
            ["EventCaptureController", "POST /api/events", "POST /api/events/replay-pending"],
            ["EventNormalizer", "TelemetryPublisher", "Outbox para reintentos"],
            ["AcademicEvent", "OutboxEvent", "PostgreSQL MS-02"],
            ["Evento normalizado", "Publicacion a MS-03", "Eventos pendientes si falla el envio"],
        ),
        "ms03": build_component_diagram(
            "figura_05_ms03_componentes.png",
            "C4 Nivel 3 - MS-03 Telemetria Academica",
            ["Eventos normalizados de MS-02", "UUID para deduplicacion", "Datos de curso y estudiante"],
            ["TelemetryController", "POST /telemetry/events", "GET /telemetry/metrics"],
            ["MetricCalculator", "RiskPublisher", "Calculo de agregados"],
            ["ProcessedEvent", "StudentMetric", "PostgreSQL MS-03"],
            ["Metricas por estudiante", "Resumen academico", "Publicacion a MS-04"],
        ),
        "ms04": build_component_diagram(
            "figura_06_ms04_componentes.png",
            "C4 Nivel 3 - MS-04 Riesgo y Alertas",
            ["Metricas de telemetria", "Historial academico", "Patrones de desercion"],
            ["RiskController", "POST /risk/evaluate", "GET /risk/model"],
            ["RiskEngine", "DashboardPublisher", "Reglas + regresion logistica"],
            ["RiskPrediction", "Alert", "PostgreSQL MS-04"],
            ["Probabilidad de riesgo", "Alerta temprana", "Snapshot hacia MS-05"],
        ),
        "ms05": build_component_diagram(
            "figura_07_ms05_componentes.png",
            "C4 Nivel 3 - MS-05 Dashboards y Reportes",
            ["Snapshots de MS-04", "Login de usuario", "Filtros de docente", "Consulta estudiante"],
            ["PortalController", "DashboardUiController", "DashboardController"],
            ["RiskReportBuilder", "Filtros dashboard", "Exportacion CSV/JSON"],
            ["DashboardSnapshot", "ReportExport", "Vistas Blade", "PostgreSQL MS-05"],
            ["Panel docente", "Portal estudiante", "Reporte academico", "Salud de microservicios"],
        ),
    }
    return diagrams


def set_run_font(run, size: float | None = None, bold: bool | None = None, color: RGBColor | None = None) -> None:
    run.font.name = "Calibri"
    run._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    run._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    if size is not None:
        run.font.size = Pt(size)
    if bold is not None:
        run.bold = bold
    if color is not None:
        run.font.color.rgb = color


def style_document(doc: Document) -> None:
    section = doc.sections[0]
    section.page_width = Inches(8.5)
    section.page_height = Inches(11)
    section.top_margin = Inches(1)
    section.bottom_margin = Inches(1)
    section.left_margin = Inches(1)
    section.right_margin = Inches(1)
    section.header_distance = Inches(0.492)
    section.footer_distance = Inches(0.492)

    styles = doc.styles
    normal = styles["Normal"]
    normal.font.name = "Calibri"
    normal._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    normal.font.size = Pt(11)
    normal.font.color.rgb = INK
    normal.paragraph_format.space_before = Pt(0)
    normal.paragraph_format.space_after = Pt(6)
    normal.paragraph_format.line_spacing = 1.10

    for name, size, color, before, after in [
        ("Heading 1", 16, BLUE, 16, 8),
        ("Heading 2", 13, BLUE, 12, 6),
        ("Heading 3", 12, DARK_BLUE, 8, 4),
    ]:
        style = styles[name]
        style.font.name = "Calibri"
        style._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
        style._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
        style.font.size = Pt(size)
        style.font.color.rgb = color
        style.font.bold = True
        style.paragraph_format.space_before = Pt(before)
        style.paragraph_format.space_after = Pt(after)
        style.paragraph_format.line_spacing = 1.10

    caption = styles.add_style("Figure Caption", 1)
    caption.font.name = "Calibri"
    caption._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    caption._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    caption.font.size = Pt(10)
    caption.font.italic = True
    caption.font.color.rgb = MUTED
    caption.paragraph_format.space_before = Pt(3)
    caption.paragraph_format.space_after = Pt(10)
    caption.paragraph_format.line_spacing = 1.10
    caption.paragraph_format.keep_with_next = True

    callout = styles.add_style("Callout", 1)
    callout.font.name = "Calibri"
    callout._element.rPr.rFonts.set(qn("w:ascii"), "Calibri")
    callout._element.rPr.rFonts.set(qn("w:hAnsi"), "Calibri")
    callout.font.size = Pt(10.5)
    callout.font.color.rgb = DARK_BLUE
    callout.paragraph_format.space_before = Pt(4)
    callout.paragraph_format.space_after = Pt(8)
    callout.paragraph_format.line_spacing = 1.10

    header = section.header.paragraphs[0]
    header.text = "Proyecto 2 - Learning Analytics | C4 corregido"
    header.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    for run in header.runs:
        set_run_font(run, size=9, color=MUTED)

    footer = section.footer.paragraphs[0]
    footer.text = "Universidad Autonoma de Bucaramanga - Arquitectura de Software"
    footer.alignment = WD_ALIGN_PARAGRAPH.CENTER
    for run in footer.runs:
        set_run_font(run, size=9, color=MUTED)


def set_cell_margins(cell, top: int = 80, bottom: int = 80, start: int = 120, end: int = 120) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for margin_name, value in [("top", top), ("bottom", bottom), ("start", start), ("end", end)]:
        node = tc_mar.find(qn(f"w:{margin_name}"))
        if node is None:
            node = OxmlElement(f"w:{margin_name}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(value))
        node.set(qn("w:type"), "dxa")


def set_cell_width(cell, width_dxa: int) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    tc_w = tc_pr.first_child_found_in("w:tcW")
    if tc_w is None:
        tc_w = OxmlElement("w:tcW")
        tc_pr.append(tc_w)
    tc_w.set(qn("w:w"), str(width_dxa))
    tc_w.set(qn("w:type"), "dxa")


def set_table_geometry(table, widths_dxa: list[int], indent_dxa: int = 120) -> None:
    table.autofit = False
    tbl = table._tbl
    tbl_pr = tbl.tblPr
    tbl_w = tbl_pr.first_child_found_in("w:tblW")
    if tbl_w is None:
        tbl_w = OxmlElement("w:tblW")
        tbl_pr.append(tbl_w)
    tbl_w.set(qn("w:w"), str(sum(widths_dxa)))
    tbl_w.set(qn("w:type"), "dxa")

    tbl_ind = tbl_pr.first_child_found_in("w:tblInd")
    if tbl_ind is None:
        tbl_ind = OxmlElement("w:tblInd")
        tbl_pr.append(tbl_ind)
    tbl_ind.set(qn("w:w"), str(indent_dxa))
    tbl_ind.set(qn("w:type"), "dxa")

    old_grid = tbl.tblGrid
    if old_grid is not None:
        tbl.remove(old_grid)
    grid = OxmlElement("w:tblGrid")
    for width in widths_dxa:
        col = OxmlElement("w:gridCol")
        col.set(qn("w:w"), str(width))
        grid.append(col)
    tbl.insert(0, grid)

    for row in table.rows:
        for index, cell in enumerate(row.cells):
            if index < len(widths_dxa):
                cell.width = Inches(widths_dxa[index] / 1440)
                set_cell_width(cell, widths_dxa[index])
                set_cell_margins(cell)
                cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER


def shade_cell(cell, fill: str) -> None:
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.first_child_found_in("w:shd")
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_cell_text(cell, text: str, bold: bool = False, color: RGBColor | None = None) -> None:
    cell.text = ""
    paragraph = cell.paragraphs[0]
    paragraph.paragraph_format.space_before = Pt(0)
    paragraph.paragraph_format.space_after = Pt(0)
    paragraph.paragraph_format.line_spacing = 1.10
    run = paragraph.add_run(text)
    set_run_font(run, size=10, bold=bold, color=color or INK)


def add_table(doc: Document, headers: list[str], rows: list[list[str]], widths_dxa: list[int]) -> None:
    table = doc.add_table(rows=1, cols=len(headers))
    set_table_geometry(table, widths_dxa)
    table.style = "Table Grid"
    header_cells = table.rows[0].cells
    for cell, header in zip(header_cells, headers):
        shade_cell(cell, LIGHT_FILL)
        set_cell_text(cell, header, bold=True, color=DARK_BLUE)
    tr_pr = table.rows[0]._tr.get_or_add_trPr()
    tbl_header = OxmlElement("w:tblHeader")
    tbl_header.set(qn("w:val"), "true")
    tr_pr.append(tbl_header)
    for row_data in rows:
        cells = table.add_row().cells
        for cell, value in zip(cells, row_data):
            set_cell_text(cell, value)
    set_table_geometry(table, widths_dxa)
    after = doc.add_paragraph()
    after.paragraph_format.space_after = Pt(4)


def add_caption(doc: Document, text: str) -> None:
    p = doc.add_paragraph(style="Figure Caption")
    p.add_run(text)


def add_picture(doc: Document, path: Path, caption: str) -> None:
    p = doc.add_paragraph()
    p.paragraph_format.keep_with_next = True
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = p.add_run()
    run.add_picture(str(path), width=Inches(6.35))
    add_caption(doc, caption)


def add_heading(doc: Document, text: str, level: int = 1) -> None:
    p = doc.add_heading(text, level=level)
    p.paragraph_format.keep_with_next = True


def add_para(doc: Document, text: str) -> None:
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(6)
    p.paragraph_format.line_spacing = 1.10
    p.add_run(text)


def add_callout_table(doc: Document, title: str, body: str) -> None:
    table = doc.add_table(rows=1, cols=1)
    set_table_geometry(table, [9360], indent_dxa=120)
    table.style = "Table Grid"
    cell = table.cell(0, 0)
    shade_cell(cell, CALLOUT_FILL)
    cell.text = ""
    p = cell.paragraphs[0]
    p.paragraph_format.space_after = Pt(2)
    title_run = p.add_run(title)
    set_run_font(title_run, size=10.5, bold=True, color=DARK_BLUE)
    p2 = cell.add_paragraph()
    p2.paragraph_format.space_before = Pt(0)
    p2.paragraph_format.space_after = Pt(0)
    p2.paragraph_format.line_spacing = 1.10
    run = p2.add_run(body)
    set_run_font(run, size=10.5, color=INK)
    set_cell_margins(cell, top=120, bottom=120, start=160, end=160)
    doc.add_paragraph().paragraph_format.space_after = Pt(4)


def build_docx() -> Path:
    DOCS_DIR.mkdir(exist_ok=True)
    diagrams = generate_diagrams()
    doc = Document()
    style_document(doc)
    doc.core_properties.title = "Diseno C4 Proyecto 2 Learning Analytics corregido"
    doc.core_properties.author = "Santiago Perez Florez; Martin Santiago Rodriguez Quesada"

    title = doc.add_paragraph()
    title.paragraph_format.space_before = Pt(22)
    title.paragraph_format.space_after = Pt(4)
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = title.add_run("Sistema Nacional de Learning Analytics para Prediccion de Riesgo Academico en Educacion Tecnologica")
    set_run_font(run, size=22, bold=True, color=INK)

    subtitle = doc.add_paragraph()
    subtitle.alignment = WD_ALIGN_PARAGRAPH.CENTER
    subtitle.paragraph_format.space_after = Pt(18)
    run = subtitle.add_run("Diseno arquitectonico C4 corregido con microservicios en Laravel")
    set_run_font(run, size=13, color=MUTED)

    meta = [
        ("Estudiantes", "Santiago Perez Florez; Martin Santiago Rodriguez Quesada"),
        ("Institucion", "Universidad Autonoma de Bucaramanga"),
        ("Asignatura", "Arquitectura de Software"),
        ("Docentes", "Mg. Fabian Suarez y Mg. Javier Pinzon"),
        ("Fecha", "Mayo de 2026"),
        ("Correccion aplicada", "Nivel 1 C4 ajustado como contexto del sistema; Nivel 3 C4 ampliado con un diagrama de componentes por cada microservicio."),
    ]
    add_table(doc, ["Campo", "Detalle"], meta, [2100, 7260])
    add_callout_table(
        doc,
        "Nota de correccion",
        "El nivel 1 se presenta como contexto: actores, sistemas externos y limite del sistema. Los microservicios, bases de datos y componentes internos se dejan para los niveles 2 y 3.",
    )

    doc.add_page_break()

    add_heading(doc, "1. Alcance del diseno", 1)
    add_para(
        doc,
        "Este documento presenta la version corregida del diseno arquitectonico del Proyecto 2: Sistema Nacional de Learning Analytics para Prediccion de Riesgo Academico en Educacion Tecnologica. La propuesta se representa mediante el modelo C4 y se organiza en cinco microservicios Laravel, cada uno con responsabilidad propia y base de datos independiente.",
    )
    add_para(
        doc,
        "La correccion solicitada se aplica en dos puntos: el nivel 1 muestra solamente el contexto del sistema completo frente a actores y fuentes externas; el nivel 3 se detalla con un diagrama de componentes especifico para cada microservicio.",
    )

    add_heading(doc, "2. Funcionalidades principales del proyecto", 1)
    funcionalidad_rows = [
        ["Gestion de usuarios e instituciones", "Registro de instituciones, programas, cursos, docentes, coordinadores y estudiantes. Manejo de roles, permisos y autenticacion con Laravel Sanctum."],
        ["Captura de eventos academicos", "Recepcion de eventos desde TEMA/LMS, evaluadores automaticos, sistemas de Pair Programming y repositorios de codigo mediante API o webhooks."],
        ["Normalizacion de datos", "Conversion de eventos externos a un formato comun para que puedan ser procesados por los modulos internos del sistema."],
        ["Telemetria academica", "Calculo de metricas como inactividad, entregas tardias, frecuencia de acceso, rendimiento por curso y evolucion del estudiante."],
        ["Prediccion de riesgo academico", "Clasificacion del riesgo bajo, medio o alto a partir de indicadores academicos y un modelo inicial de regresion logistica implementado en Laravel."],
        ["Alertas tempranas", "Generacion de notificaciones para docentes o coordinadores cuando un estudiante presenta senales de riesgo academico."],
        ["Dashboards institucionales", "Visualizacion de indicadores por estudiante, curso, programa e institucion mediante paneles web."],
        ["Reportes academicos", "Generacion de reportes en JSON y CSV, con diseno extensible a PDF o Excel para coordinadores e instituciones."],
        ["Historico educativo", "Almacenamiento de datos agregados e historicos para analisis posteriores y evidencia institucional."],
    ]
    add_table(doc, ["Funcionalidad", "Descripcion"], funcionalidad_rows, [3100, 6260])

    add_heading(doc, "3. Microservicios propuestos", 1)
    micro_rows = [
        ["MS-01", "Usuarios e Instituciones", "Administra usuarios, roles, instituciones, cursos, estudiantes, matriculas y autenticacion.", "Laravel API, Sanctum, PostgreSQL"],
        ["MS-02", "Captura e Integracion LMS", "Recibe eventos academicos desde fuentes externas, los valida, normaliza y publica.", "Laravel API, Webhooks, Outbox"],
        ["MS-03", "Telemetria Academica", "Procesa eventos, deduplica registros y calcula metricas de comportamiento estudiantil.", "Laravel API, Services, PostgreSQL"],
        ["MS-04", "Riesgo y Alertas", "Calcula probabilidad de riesgo academico, detecta patrones de desercion y genera alertas.", "Laravel API, RiskEngine, PostgreSQL"],
        ["MS-05", "Dashboards y Reportes", "Presenta panel docente, portal estudiante, filtros, reportes y snapshots para consulta.", "Laravel Blade, API, PostgreSQL"],
    ]
    add_table(doc, ["Codigo", "Microservicio", "Responsabilidad", "Tecnologia base"], micro_rows, [1050, 2100, 3910, 2300])

    add_heading(doc, "4. Modelo C4 del sistema", 1)
    add_para(
        doc,
        "El modelo C4 separa el sistema en niveles de detalle. Esta version usa nivel 1 para contexto, nivel 2 para contenedores y nivel 3 para componentes internos de cada microservicio Laravel.",
    )

    add_heading(doc, "4.1 Nivel 1: contexto del sistema", 2)
    add_para(
        doc,
        "En el nivel 1 el sistema se representa como una sola caja. A su alrededor aparecen los actores humanos y los sistemas externos que envian o consultan informacion. No se muestran microservicios, bases de datos ni infraestructura interna, porque esos elementos pertenecen a niveles mas detallados del C4.",
    )
    add_picture(doc, diagrams["context"], "Figura 1. Diagrama de contexto C4 corregido del Sistema Nacional de Learning Analytics.")

    add_heading(doc, "4.2 Nivel 2: contenedores", 2)
    add_para(
        doc,
        "El nivel 2 muestra los clientes, el API Gateway con Nginx, los cinco microservicios Laravel, sus bases de datos independientes y el mecanismo de eventos o colas que permite procesar trabajo asincrono.",
    )
    add_picture(doc, diagrams["containers"], "Figura 2. Diagrama de contenedores C4 con cinco microservicios Laravel.")

    add_heading(doc, "4.3 Nivel 3: componentes por microservicio", 2)
    add_para(
        doc,
        "A diferencia de la version anterior, el nivel 3 no se deja como un diagrama generico. Cada microservicio se detalla con sus rutas, controladores, servicios de dominio, modelos, persistencia y salidas hacia otros modulos.",
    )

    component_sections = [
        ("4.3.1 MS-01 Usuarios e Instituciones", "MS-01 concentra la identidad academica del sistema. Su responsabilidad es autenticar usuarios, registrar estudiantes y mantener el catalogo institucional que consumen los demas modulos.", "ms01", "Figura 3. Componentes internos del microservicio MS-01 Usuarios e Instituciones."),
        ("4.3.2 MS-02 Captura e Integracion LMS", "MS-02 recibe eventos desde TEMA/LMS, evaluadores, repositorios y pair programming. La normalizacion convierte entradas heterogeneas en un contrato comun para telemetria.", "ms02", "Figura 4. Componentes internos del microservicio MS-02 Captura e Integracion LMS."),
        ("4.3.3 MS-03 Telemetria Academica", "MS-03 transforma eventos normalizados en metricas: promedio, inactividad, accesos, entregas tardias, actividad en repositorios y colaboracion.", "ms03", "Figura 5. Componentes internos del microservicio MS-03 Telemetria Academica."),
        ("4.3.4 MS-04 Riesgo y Alertas", "MS-04 ejecuta la IA predictiva inicial, calcula probabilidad de riesgo academico, identifica patrones de posible desercion y crea alertas tempranas.", "ms04", "Figura 6. Componentes internos del microservicio MS-04 Riesgo y Alertas."),
        ("4.3.5 MS-05 Dashboards y Reportes", "MS-05 consulta snapshots de riesgo y presenta la experiencia para docentes y estudiantes mediante vistas Blade, filtros y reportes exportables.", "ms05", "Figura 7. Componentes internos del microservicio MS-05 Dashboards y Reportes."),
    ]
    for heading, paragraph, key, caption in component_sections:
        doc.add_page_break()
        add_heading(doc, heading, 3)
        add_para(doc, paragraph)
        add_picture(doc, diagrams[key], caption)

    doc.add_page_break()
    add_heading(doc, "5. Flujo principal del sistema", 1)
    flow_rows = [
        ["1", "Una fuente externa, como TEMA/LMS, un evaluador automatico, un repositorio de codigo o un sistema Pair Programming, envia un evento academico."],
        ["2", "El API Gateway recibe la solicitud y la redirige hacia el microservicio de captura e integracion."],
        ["3", "MS-02 valida, normaliza, guarda el evento y lo deja listo para publicacion mediante outbox o cola."],
        ["4", "MS-03 consume el evento normalizado, deduplica por identificador y calcula indicadores academicos."],
        ["5", "MS-04 usa esos indicadores para calcular probabilidad de riesgo, detectar patrones de desercion y generar alertas tempranas."],
        ["6", "MS-05 almacena snapshots de consulta y los presenta en dashboards, portal de estudiante y reportes institucionales."],
    ]
    add_table(doc, ["Paso", "Descripcion del flujo"], flow_rows, [900, 8460])

    add_heading(doc, "6. Justificacion de arquitectura orientada a eventos", 1)
    just_rows = [
        ["Eventos masivos", "La captura no procesa todo en la solicitud inicial. MS-02 registra el evento, lo normaliza y lo publica para que MS-03 y MS-04 trabajen de forma asincrona. Esto permite recibir muchos eventos sin bloquear el portal."],
        ["Mecanismo de mensajeria", "La implementacion academica usa publicacion HTTP entre microservicios y patron Outbox para no perder eventos. En una escala nacional se reemplaza o complementa con Redis Streams, RabbitMQ, Kafka o Redpanda."],
        ["Desacoplamiento analitico", "Cada modulo analitico consume contratos de datos, no tablas de otros servicios. Telemetria calcula metricas, Riesgo calcula predicciones y Dashboards consulta snapshots."],
        ["Predicciones academicas", "MS-04 calcula probabilidad de riesgo con promedio, inactividad, entregas tardias, frecuencia de acceso, actividad en repositorios, sesiones colaborativas e historial disponible."],
        ["Falla de procesamiento", "Si un servicio destino falla, el evento queda persistido en outbox o pendiente de reintento. La deduplicacion por UUID evita doble procesamiento cuando el evento se reenvia."],
        ["Patrones EDA soportados", "Event Notification, Event-Carried State Transfer, Outbox, Consumer Idempotente, Retry, Dead Letter Queue conceptual, Database per Service y CQRS basico para dashboards."],
    ]
    add_table(doc, ["Tema", "Justificacion"], just_rows, [2300, 7060])

    add_heading(doc, "7. Linea de produccion CI/CD", 1)
    add_para(
        doc,
        "La linea de produccion se plantea para que cada microservicio pueda evolucionar de forma independiente. El flujo puede implementarse con GitHub Actions, Docker y un ambiente de pruebas antes de publicar cambios en produccion.",
    )
    cicd_rows = [
        ["Codigo", "El equipo sube cambios al repositorio del microservicio."],
        ["CI", "Se ejecutan validaciones de dependencias, estilo, analisis basico y pruebas."],
        ["Pruebas", "Se ejecutan pruebas unitarias y de integracion con PHPUnit o Pest."],
        ["Imagen Docker", "Se construye una imagen por microservicio para asegurar despliegues reproducibles."],
        ["Staging", "Se prueba el flujo completo antes de produccion."],
        ["Produccion", "Se publica la version aprobada y se monitorea el comportamiento del servicio."],
    ]
    add_table(doc, ["Etapa", "Actividad"], cicd_rows, [2100, 7260])

    add_heading(doc, "8. Prueba del Mono aplicada al diseno", 1)
    add_para(
        doc,
        "La prueba del mono valida que el diseno soporte fallos controlados sin detener todo el sistema. Se aplica sobre los componentes mas importantes de la arquitectura y sobre el flujo orientado a eventos.",
    )
    monkey_rows = [
        ["Caida de MS-03 o MS-04", "Los eventos deben quedar pendientes y reprocesarse cuando el servicio vuelva a estar disponible."],
        ["Latencia en Gateway", "El cliente recibe una respuesta controlada y no se bloquea todo el sistema."],
        ["Fallo del bus de eventos", "El outbox conserva eventos hasta que el mecanismo de mensajeria se recupere."],
        ["Fallo de base de datos", "El servicio afectado registra error, evita perdida silenciosa y permite reintento."],
        ["Acceso no autorizado", "Sanctum y middleware rechazan endpoints protegidos sin token valido."],
    ]
    add_table(doc, ["Experimento", "Resultado esperado"], monkey_rows, [3100, 6260])

    add_heading(doc, "9. Cierre del diseno", 1)
    add_para(
        doc,
        "La propuesta queda organizada como una arquitectura C4 con cinco microservicios Laravel. La separacion por dominios cubre usuarios e instituciones, captura de eventos, telemetria academica, riesgo y alertas, dashboards y reportes.",
    )
    add_para(
        doc,
        "Con la correccion del nivel 1 y la ampliacion del nivel 3, el documento diferencia correctamente el contexto general del sistema, la arquitectura de contenedores y la composicion interna de cada microservicio.",
    )

    add_heading(doc, "Referencias", 1)
    refs = [
        "Kleppmann, M. (2017). Designing data-intensive applications. O'Reilly Media.",
        "Newman, S. (2021). Building microservices: Designing fine-grained systems (2nd ed.). O'Reilly Media.",
        "Richardson, C. (2018). Microservices patterns. Manning Publications.",
        "Universidad Autonoma de Bucaramanga. (2026). Informe tecnico de diseno de microservicios fase 1 de 2: Proyecto 2, Sistema Nacional de Learning Analytics.",
    ]
    for ref in refs:
        p = doc.add_paragraph()
        p.paragraph_format.left_indent = Inches(0.5)
        p.paragraph_format.first_line_indent = Inches(-0.5)
        p.paragraph_format.space_after = Pt(6)
        p.add_run(ref)

    doc.save(OUT_DOCX)
    return OUT_DOCX


if __name__ == "__main__":
    path = build_docx()
    print(path)
