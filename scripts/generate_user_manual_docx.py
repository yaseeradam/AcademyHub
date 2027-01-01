"""
AcademyHub Complete Illustrated System User & Operations Manual Generator
Compiles all real browser screenshots captured from the isolated Greenfield Model Academy
demo school into a publication-grade, print-ready Microsoft Word (.docx) manual.
"""

import os
from io import BytesIO
from PIL import Image, ImageOps
import docx
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_ALIGN_VERTICAL
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import qn, nsdecls

SCREENSHOT_DIR = r"C:\Users\AI ACADEMY\.gemini\antigravity\brain\2b404f2c-700b-47b4-bce5-10819f42bd95\scratch\manual_screenshots"
OUTPUT_DOCX = r"c:\Users\AI ACADEMY\Desktop\Projects\AcademyHub\docs\AcademyHub_Complete_User_Manual.docx"

# Brand Palette
HEX_NAVY = "0B2A5B"
HEX_BLUE = "1D4ED8"
HEX_TEAL = "0F766E"
HEX_AMBER = "D97706"
HEX_LIGHT_BG = "F8FAFC"
HEX_CALLOUT_BG = "EFF6FF"
HEX_TIP_BG = "ECFDF5"
HEX_WARN_BG = "FFFBEB"
HEX_BORDER = "CBD5E1"

RGB_NAVY = RGBColor(0x0B, 0x2A, 0x5B)
RGB_BLUE = RGBColor(0x1D, 0x4E, 0xD8)
RGB_TEAL = RGBColor(0x0F, 0x76, 0x6E)
RGB_AMBER = RGBColor(0xB4, 0x53, 0x09)
RGB_TEXT = RGBColor(0x1E, 0x29, 0x3B)
RGB_MUTED = RGBColor(0x64, 0x74, 0x8B)
RGB_WHITE = RGBColor(0xFF, 0xFF, 0xFF)


def set_cell_shading(cell, fill_hex):
    tcPr = cell._tc.get_or_add_tcPr()
    tcPr.append(parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill_hex}"/>'))


def set_cell_margins(cell, top=100, bottom=100, left=140, right=140):
    tcPr = cell._tc.get_or_add_tcPr()
    tcMar = OxmlElement("w:tcMar")
    for m, val in [("top", top), ("bottom", bottom), ("left", left), ("right", right)]:
        node = OxmlElement(f"w:{m}")
        node.set(qn("w:w"), str(val))
        node.set(qn("w:type"), "dxa")
        tcMar.append(node)
    tcPr.append(tcMar)


def set_table_borders(table, border_color=HEX_BORDER):
    tblPr = table._tbl.tblPr
    tblPr.append(parse_xml(
        f'<w:tblBorders {nsdecls("w")}>'
        f'  <w:top w:val="single" w:sz="6" w:space="0" w:color="{border_color}"/>'
        f'  <w:bottom w:val="single" w:sz="8" w:space="0" w:color="{HEX_NAVY}"/>'
        f'  <w:insideH w:val="single" w:sz="4" w:space="0" w:color="{border_color}"/>'
        f'  <w:left w:val="single" w:sz="4" w:space="0" w:color="{border_color}"/>'
        f'  <w:right w:val="single" w:sz="4" w:space="0" w:color="{border_color}"/>'
        f'  <w:insideV w:val="single" w:sz="4" w:space="0" w:color="{border_color}"/>'
        f'</w:tblBorders>'
    ))


def add_page_number_fields(paragraph):
    r1 = paragraph.add_run("Page ")
    r1.font.size = Pt(8.5)
    r1.font.color.rgb = RGB_MUTED

    r_pg = paragraph.add_run()
    r_pg.font.size = Pt(8.5)
    r_pg.font.bold = True
    r_pg.font.color.rgb = RGB_NAVY
    r_pg._r.append(parse_xml(r'<w:fldChar %s w:fldCharType="begin"/>' % nsdecls("w")))
    r_pg._r.append(parse_xml(r'<w:instrText %s xml:space="preserve"> PAGE </w:instrText>' % nsdecls("w")))
    r_pg._r.append(parse_xml(r'<w:fldChar %s w:fldCharType="separate"/>' % nsdecls("w")))
    r_pg._r.append(parse_xml(r'<w:fldChar %s w:fldCharType="end"/>' % nsdecls("w")))

    r2 = paragraph.add_run(" of ")
    r2.font.size = Pt(8.5)
    r2.font.color.rgb = RGB_MUTED

    r_tot = paragraph.add_run()
    r_tot.font.size = Pt(8.5)
    r_tot.font.bold = True
    r_tot.font.color.rgb = RGB_NAVY
    r_tot._r.append(parse_xml(r'<w:fldChar %s w:fldCharType="begin"/>' % nsdecls("w")))
    r_tot._r.append(parse_xml(r'<w:instrText %s xml:space="preserve"> NUMPAGES </w:instrText>' % nsdecls("w")))
    r_tot._r.append(parse_xml(r'<w:fldChar %s w:fldCharType="separate"/>' % nsdecls("w")))
    r_tot._r.append(parse_xml(r'<w:fldChar %s w:fldCharType="end"/>' % nsdecls("w")))


def add_chapter_banner(doc, chapter_num: str, title: str, subtitle: str):
    doc.add_page_break()
    tbl = doc.add_table(rows=1, cols=1)
    tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    cell = tbl.cell(0, 0)
    set_cell_shading(cell, HEX_NAVY)
    set_cell_margins(cell, top=180, bottom=180, left=220, right=220)

    p1 = cell.paragraphs[0]
    p1.paragraph_format.space_before = Pt(0)
    p1.paragraph_format.space_after = Pt(3)
    r_ch = p1.add_run(chapter_num.upper())
    r_ch.font.name = "Calibri"
    r_ch.font.size = Pt(9.5)
    r_ch.font.bold = True
    r_ch.font.color.rgb = RGBColor(0xFC, 0xD3, 0x4D)

    p2 = cell.add_paragraph()
    p2.paragraph_format.space_before = Pt(0)
    p2.paragraph_format.space_after = Pt(4)
    r_t = p2.add_run(title)
    r_t.font.name = "Calibri"
    r_t.font.size = Pt(18)
    r_t.font.bold = True
    r_t.font.color.rgb = RGB_WHITE

    p3 = cell.add_paragraph()
    p3.paragraph_format.space_before = Pt(0)
    p3.paragraph_format.space_after = Pt(0)
    r_s = p3.add_run(subtitle)
    r_s.font.name = "Calibri"
    r_s.font.size = Pt(10)
    r_s.font.color.rgb = RGBColor(0xDB, 0xEA, 0xFE)

    spacer = doc.add_paragraph()
    spacer.paragraph_format.space_before = Pt(0)
    spacer.paragraph_format.space_after = Pt(6)


def add_section_heading(doc, code: str, title: str):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(14)
    p.paragraph_format.space_after = Pt(4)
    p.paragraph_format.keep_with_next = True

    pPr = p._p.get_or_add_pPr()
    pPr.append(parse_xml(
        f'<w:pBdr {nsdecls("w")}>'
        f'  <w:bottom w:val="single" w:sz="8" w:space="3" w:color="D97706"/>'
        f'</w:pBdr>'
    ))

    r_code = p.add_run(f"{code}  ")
    r_code.font.name = "Calibri"
    r_code.font.size = Pt(13.5)
    r_code.font.bold = True
    r_code.font.color.rgb = RGB_AMBER

    r_title = p.add_run(title)
    r_title.font.name = "Calibri"
    r_title.font.size = Pt(13.5)
    r_title.font.bold = True
    r_title.font.color.rgb = RGB_NAVY


def add_body(doc, text: str):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(2)
    p.paragraph_format.space_after = Pt(5)
    p.paragraph_format.line_spacing = 1.18
    r = p.add_run(text)
    r.font.name = "Calibri"
    r.font.size = Pt(10.5)
    r.font.color.rgb = RGB_TEXT
    return p


def add_steps(doc, steps_list):
    for idx, (lead, detail) in enumerate(steps_list, start=1):
        p = doc.add_paragraph()
        p.paragraph_format.left_indent = Inches(0.22)
        p.paragraph_format.space_before = Pt(1.5)
        p.paragraph_format.space_after = Pt(3.5)
        p.paragraph_format.line_spacing = 1.15

        r_num = p.add_run(f"Step {idx}: {lead} — ")
        r_num.font.name = "Calibri"
        r_num.font.size = Pt(10.2)
        r_num.font.bold = True
        r_num.font.color.rgb = RGB_NAVY

        r_det = p.add_run(detail)
        r_det.font.name = "Calibri"
        r_det.font.size = Pt(10.2)
        r_det.font.color.rgb = RGB_TEXT


def add_callout(doc, label: str, text: str, kind: str = "tip"):
    bg = HEX_TIP_BG if kind == "tip" else (HEX_WARN_BG if kind == "warn" else HEX_CALLOUT_BG)
    accent = "059669" if kind == "tip" else ("D97706" if kind == "warn" else "2563EB")
    lbl_rgb = RGB_TEAL if kind == "tip" else (RGB_AMBER if kind == "warn" else RGB_BLUE)

    tbl = doc.add_table(rows=1, cols=1)
    tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    cell = tbl.cell(0, 0)
    set_cell_shading(cell, bg)
    set_cell_margins(cell, top=90, bottom=90, left=150, right=140)
    tcPr = cell._tc.get_or_add_tcPr()
    tcPr.append(parse_xml(
        f'<w:tcBorders {nsdecls("w")}>'
        f'  <w:left w:val="single" w:sz="18" w:space="0" w:color="{accent}"/>'
        f'  <w:top w:val="single" w:sz="4" w:space="0" w:color="{HEX_BORDER}"/>'
        f'  <w:right w:val="single" w:sz="4" w:space="0" w:color="{HEX_BORDER}"/>'
        f'  <w:bottom w:val="single" w:sz="4" w:space="0" w:color="{HEX_BORDER}"/>'
        f'</w:tcBorders>'
    ))

    p = cell.paragraphs[0]
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(0)
    r1 = p.add_run(f"{label}: ")
    r1.font.name = "Calibri"
    r1.font.size = Pt(9.8)
    r1.font.bold = True
    r1.font.color.rgb = lbl_rgb

    r2 = p.add_run(text)
    r2.font.name = "Calibri"
    r2.font.size = Pt(9.8)
    r2.font.color.rgb = RGB_TEXT

    sp = doc.add_paragraph()
    sp.paragraph_format.space_before = Pt(0)
    sp.paragraph_format.space_after = Pt(4)


def add_screenshot(doc, filename: str, caption: str, portrait: bool = False):
    img_path = os.path.join(SCREENSHOT_DIR, filename)
    if not os.path.exists(img_path):
        print(f"WARNING: Missing screenshot {img_path}")
        return

    with Image.open(img_path) as im:
        im = im.convert("RGB")
        max_w = 1100 if portrait else 1500
        if im.width > max_w:
            ratio = max_w / float(im.width)
            im = im.resize((max_w, int(im.height * ratio)), Image.Resampling.LANCZOS)
        # Add subtle thin border frame around screenshot for crispness on white page
        im = ImageOps.expand(im, border=2, fill=(203, 213, 225))
        buf = BytesIO()
        im.save(buf, format="JPEG", quality=88, optimize=True)
        buf.seek(0)

    p_img = doc.add_paragraph()
    p_img.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_img.paragraph_format.space_before = Pt(5)
    p_img.paragraph_format.space_after = Pt(2)
    p_img.paragraph_format.keep_with_next = True
    run = p_img.add_run()
    run.add_picture(buf, width=Inches(4.35 if portrait else 6.35))

    p_cap = doc.add_paragraph()
    p_cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_cap.paragraph_format.space_before = Pt(0)
    p_cap.paragraph_format.space_after = Pt(9)
    rc = p_cap.add_run(caption)
    rc.font.name = "Calibri"
    rc.font.size = Pt(9)
    rc.font.italic = True
    rc.font.color.rgb = RGB_MUTED


def add_styled_table(doc, headers, rows):
    tbl = doc.add_table(rows=1 + len(rows), cols=len(headers))
    tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    set_table_borders(tbl)

    hdr_cells = tbl.rows[0].cells
    for i, h in enumerate(headers):
        set_cell_shading(hdr_cells[i], HEX_NAVY)
        set_cell_margins(hdr_cells[i], top=80, bottom=80, left=110, right=110)
        p = hdr_cells[i].paragraphs[0]
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        r = p.add_run(h)
        r.font.name = "Calibri"
        r.font.size = Pt(9.5)
        r.font.bold = True
        r.font.color.rgb = RGB_WHITE

    for r_idx, row_data in enumerate(rows):
        cells = tbl.rows[r_idx + 1].cells
        fill = HEX_LIGHT_BG if r_idx % 2 == 1 else "FFFFFF"
        for c_idx, val in enumerate(row_data):
            set_cell_shading(cells[c_idx], fill)
            set_cell_margins(cells[c_idx], top=70, bottom=70, left=110, right=110)
            p = cells[c_idx].paragraphs[0]
            p.paragraph_format.space_before = Pt(0)
            p.paragraph_format.space_after = Pt(0)
            r = p.add_run(val)
            r.font.name = "Calibri"
            r.font.size = Pt(9.5)
            r.font.bold = (c_idx == 0)
            r.font.color.rgb = RGB_NAVY if c_idx == 0 else RGB_TEXT

    sp = doc.add_paragraph()
    sp.paragraph_format.space_after = Pt(6)


def build_manual():
    os.makedirs(os.path.dirname(OUTPUT_DOCX), exist_ok=True)
    doc = Document()

    # Page Setup (A4 with clean 0.85 in margins)
    for section in doc.sections:
        section.page_width = Inches(8.27)
        section.page_height = Inches(11.69)
        section.top_margin = Inches(0.75)
        section.bottom_margin = Inches(0.75)
        section.left_margin = Inches(0.85)
        section.right_margin = Inches(0.85)
        section.different_first_page_header_footer = True

        # Header
        hdr = section.header
        hp = hdr.paragraphs[0]
        hp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        hr = hp.add_run("AcademyHub Smart School Management System  |  Complete Illustrated User Manual")
        hr.font.name = "Calibri"
        hr.font.size = Pt(8.5)
        hr.font.color.rgb = RGB_MUTED

        # Footer
        ftr = section.footer
        fp = ftr.paragraphs[0]
        fp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        add_page_number_fields(fp)

    # ══════════════════════════════════════════════════════════════════════
    # COVER PAGE
    # ══════════════════════════════════════════════════════════════════════
    cover_tbl = doc.add_table(rows=1, cols=1)
    cover_tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    c_cell = cover_tbl.cell(0, 0)
    set_cell_shading(c_cell, HEX_NAVY)
    set_cell_margins(c_cell, top=380, bottom=380, left=300, right=300)

    cp0 = c_cell.paragraphs[0]
    cp0.paragraph_format.space_after = Pt(8)
    cr0 = cp0.add_run("OFFICIAL OPERATIONS & TRAINING GUIDE")
    cr0.font.name = "Calibri"
    cr0.font.size = Pt(10.5)
    cr0.font.bold = True
    cr0.font.color.rgb = RGBColor(0xFC, 0xD3, 0x4D)

    cp1 = c_cell.add_paragraph()
    cp1.paragraph_format.space_after = Pt(10)
    cr1 = cp1.add_run("AcademyHub\nComplete System User Manual")
    cr1.font.name = "Calibri"
    cr1.font.size = Pt(28)
    cr1.font.bold = True
    cr1.font.color.rgb = RGB_WHITE

    cp2 = c_cell.add_paragraph()
    cp2.paragraph_format.space_after = Pt(0)
    cr2 = cp2.add_run(
        "Step-by-Step Illustrated Guide with Live Portal Screenshots Covering School Administration, "
        "Bursary & Percentage Fee Tracking, Custom Receipts & Signatures, Staff Salaries & Payroll, "
        "Procurement & Cash Flow, Teacher Score Entry & CBT, Proprietor Analytics, Parent Portal, "
        "Student Portal, WhatsApp AI Bot & Biometrics."
    )
    cr2.font.name = "Calibri"
    cr2.font.size = Pt(11.5)
    cr2.font.color.rgb = RGBColor(0xE2, 0xE8, 0xF0)

    sp_cov = doc.add_paragraph()
    sp_cov.paragraph_format.space_before = Pt(18)

    add_body(
        doc,
        "AcademyHub is an end-to-end multi-tenant Smart School Management Platform built for modern nursery, "
        "primary, and secondary institutions. Every school operates on its own isolated subdomain "
        "(e.g., https://yourschool.academyhub.com.ng) with dedicated role-based portals for Administrators, "
        "Bursars, Teachers, Proprietors, Parents, and Students."
    )

    add_styled_table(
        doc,
        ["Manual Attribute", "Details"],
        [
            ["Platform", "AcademyHub Cloud Multi-Tenant School ERP & Learning Suite"],
            ["Covered Portals", "1. School Admin   2. Bursar & Payroll   3. Teacher & CBT   4. Proprietor   5. Parent   6. Student"],
            ["Reference Demo School", "Greenfield Model Academy (Isolated Documentation Instance)"],
            ["Edition", "2027 Complete Illustrated Edition (42+ Live Step-by-Step Screenshots)"],
        ],
    )

    add_section_heading(doc, "0.1", "Quick Role & Portal Directory")
    add_styled_table(
        doc,
        ["User Role", "Login Tab", "Primary Responsibilities"],
        [
            ["School Administrator", "Staff Login", "Academic calendar, classes/arms, subjects, student & staff enrollment, broadsheets, report card templates, marketplace plugins & settings."],
            ["School Bursar", "Staff Login", "Class fee structures, recording tuition/fees (full, half & %), debtors/clearance lists, receipt designs & signatures, staff salaries/payroll, procurement & cash flow."],
            ["Teacher / Class Teacher", "Staff Login", "CA1, CA2 & Exam score entry, daily class attendance, excuse approvals, CBT exam & question creation, homework, e-learning & timetable."],
            ["School Proprietor", "Staff Login", "Executive read-only oversight: revenue & debtor intelligence, salary payroll review, broadsheets, school analytics & WhatsApp support desk."],
            ["Parent / Guardian", "Parent Login", "Multi-child academic & fee dashboard, 1-click official PDF fee receipts & report cards, online fee payment, attendance excuse requests & WhatsApp bot."],
            ["Student", "Student Login", "Personal learning dashboard, term results & performance charts, Hall of Fame, homework/e-learning access, and live CBT exams."],
        ],
    )

    # ══════════════════════════════════════════════════════════════════════
    # CHAPTER 1: ONBOARDING & MULTI-ROLE LOGIN
    # ══════════════════════════════════════════════════════════════════════
    add_chapter_banner(
        doc,
        "Chapter 1",
        "School Onboarding & Multi-Portal Sign-In",
        "Registering a new school workspace and signing in as Staff, Parent, or Student.",
    )

    add_section_heading(doc, "1.1", "Registering a New School Workspace")
    add_body(
        doc,
        "New schools can self-onboard directly from the main AcademyHub registration portal to receive a dedicated, "
        "isolated school subdomain (e.g., https://yourschool.academyhub.com.ng) and an initial Administrator account."
    )
    add_steps(doc, [
        ("Open Registration Page", "Visit https://academyhub.com.ng/register-school in any desktop or mobile browser."),
        ("Enter School Identity", "Type your official School Name and choose a short Portal Code (subdomain slug, e.g., greenfield)."),
        ("Create Administrator Account", "Enter the Principal/Admin full name, official email address, WhatsApp phone number, and a strong password."),
        ("Launch Portal", "Click Create School Portal. AcademyHub provisions your isolated database tenant and redirects you straight to your new school login URL."),
    ])
    add_screenshot(doc, "01_register_school.png", "Figure 1.1 — Public School Self-Registration Portal (https://academyhub.com.ng/register-school)")

    add_section_heading(doc, "1.2", "Signing In: Staff, Parent, and Student Login Tabs")
    add_body(
        doc,
        "Every school's `/login` page features a unified 3-tab role switcher at the top of the sign-in card: "
        "Staff (for Administrators, Bursars, Teachers, and Proprietors), Parent, and Student."
    )
    add_steps(doc, [
        ("Staff Sign-In (Admin / Bursar / Teacher / Proprietor)", "Keep the Staff tab selected, enter your registered staff email and password, and click Login."),
        ("Parent Sign-In", "Click the Parent tab at the top of the card, enter the parent's registered email and password, and click Login to open the Family Dashboard."),
        ("Student Sign-In", "Click the Student tab, enter the student's Admission Number (e.g., GMA-26-001) and password, and click Login to enter the Student Learning Portal."),
    ])
    add_screenshot(doc, "02_login_staff.png", "Figure 1.2 — School Portal Login: Staff Tab (Admin, Bursar, Teacher & Proprietor)")
    add_screenshot(doc, "03_login_parent.png", "Figure 1.3 — School Portal Login: Parent / Guardian Tab")
    add_screenshot(doc, "04_login_student.png", "Figure 1.4 — School Portal Login: Student Tab (Admission Number + Password)")

    # ══════════════════════════════════════════════════════════════════════
    # CHAPTER 2: SCHOOL ADMINISTRATOR PORTAL
    # ══════════════════════════════════════════════════════════════════════
    add_chapter_banner(
        doc,
        "Chapter 2",
        "School Administrator Portal",
        "Configuring academic sessions, classes, subjects, students, staff, parents, broadsheets, and report cards.",
    )

    add_section_heading(doc, "2.1", "Administrator Dashboard & Sidebar Navigation")
    add_body(
        doc,
        "Upon logging in, the School Administrator sees a real-time institutional command center summarizing active student enrollment, "
        "teaching staff, gender distribution, attendance trends, and quick shortcuts. The left sidebar groups tools cleanly into "
        "Registry & Users, Academics, Plugins & Apps, and Control Panel."
    )
    add_screenshot(doc, "05_admin_dashboard.png", "Figure 2.1 — School Administrator Executive Dashboard")

    add_section_heading(doc, "2.2", "Academic Sessions, Terms & Holiday Attendance Control")
    add_body(
        doc,
        "Before recording attendance, scores, or term fees, configure your school's Academic Session (e.g., 2026/2027) and Terms (First, Second, Third Term)."
    )
    add_steps(doc, [
        ("Open Academic Sessions", "Navigate to Control Panel -> More Features -> Academic Sessions & Terms (/academic-sessions)."),
        ("Create Session & Terms", "Add your academic year (e.g., 2026/2027) with start/end dates, then define Term 1, Term 2, and Term 3."),
        ("Activate Current Term", "Toggle the current term to Active. When closing for vacation/holidays, you can pause attendance or close the term so automated absent-marking stops cleanly without losing term records."),
    ])
    add_callout(
        doc,
        "Pro Tip — Collecting Next Term Fees Early",
        "You do NOT need to activate Term 2 early just to collect Term 2 school fees! Keep Term 1 active (or paused for holiday) and simply select 'Term 2' in the Billing & Fees term dropdown when recording advance payments.",
        "tip",
    )
    add_screenshot(doc, "06_admin_academic_sessions.png", "Figure 2.2 — Academic Sessions & Terms Management")

    add_section_heading(doc, "2.3", "Classes, Sections (Arms) & Shifts")
    add_body(
        doc,
        "AcademyHub models classes hierarchically: each Class (e.g., Nursery 1, Basic 4, JSS 1, SSS 1) has a numeric level order for automatic promotion "
        "and one or more Sections/Arms (e.g., Gold, Diamond, Science) supporting Western or Islamic shift schedules."
    )
    add_steps(doc, [
        ("Open Classes", "Go to Academics -> Classes (/classes) and click Manage Classes."),
        ("Create Class & Level", "Enter the class name (e.g., JSS 1) and level number so classes sort in natural progression."),
        ("Add Sections / Arms", "Add one or more sections under each class (e.g., Diamond, Gold, Silver) and assign its attendance shift if operating dual shifts."),
    ])
    add_screenshot(doc, "07_admin_classes_sections.png", "Figure 2.3 — Classes & Sections (Arms) Directory")

    add_section_heading(doc, "2.4", "Subjects & Class Subject Assignment")
    add_body(
        doc,
        "Define all subjects taught in your school with short subject codes (e.g., MTH for Mathematics, ENG for English) and assign core or elective subjects per class. "
        "Individual student subject exemptions are also supported so exempted subjects are excluded from a student's report card average."
    )
    add_steps(doc, [
        ("Create Subjects", "Navigate to Academics -> Subjects (/subjects), enter the Subject Name and Code, and click Save."),
        ("Link Subjects to Classes", "Open a class's Manage Subjects view to tick all subjects offered in that class."),
        ("Per-Student Exemptions", "On any individual student's profile, untick exempted elective subjects so their average divides strictly by subjects taken."),
    ])
    add_screenshot(doc, "08_admin_subjects.png", "Figure 2.4 — Institutional Subjects Catalogue")

    add_section_heading(doc, "2.5", "Student Enrollment & Smart Multi-Token Search")
    add_body(
        doc,
        "The Student Registry (/students) supports instant multi-token search: you can type a student's first + last name in any order, "
        "name + class/arm (e.g., 'Fatima Diamond'), admission number, or guardian phone number to locate any student immediately."
    )
    add_steps(doc, [
        ("View & Filter Students", "Open Registry & Users -> Students (/students). Filter by Class, Section, Gender, or type in the Smart Search bar."),
        ("Enroll Individual Student", "Click Add Student (/students/create), fill bio-data, Admission Number, Class, Section, Guardian contact details, and passport photo, then click Save."),
        ("Bulk CSV Import", "To onboard hundreds of students at once, open More Features -> Bulk Imports (/imports/students) and upload the provided Excel/CSV template."),
    ])
    add_screenshot(doc, "09_admin_students_list.png", "Figure 2.5 — Student Registry with Multi-Token Search & Class Filters")
    add_screenshot(doc, "10_admin_student_create.png", "Figure 2.6 — New Student Enrollment Form (/students/create)")

    add_section_heading(doc, "2.6", "Teachers & Subject/Class Allocations")
    add_body(
        doc,
        "Register teaching staff and allocate them as Class Teachers (for attendance and form-teacher remarks) and Subject Teachers (for CA/Exam score entry and CBT)."
    )
    add_steps(doc, [
        ("Add Teacher", "Navigate to Registry & Users -> Teachers (/teachers) and click Add Teacher. Enter name, email, phone, and login password."),
        ("Assign Subjects & Classes", "Open a teacher's profile and add Subject Allocations (selecting Class, Section, and Subject) so those classes appear automatically in their Score Entry portal."),
    ])
    add_screenshot(doc, "11_admin_teachers.png", "Figure 2.7 — Teachers & Staff Management Directory")

    add_section_heading(doc, "2.7", "Parents Registry & Multi-Child Family Linking")
    add_body(
        doc,
        "One parent account (and one WhatsApp phone number) can be linked to multiple children across different classes (e.g., one child in JSS 1 and another in Basic 4). "
        "Both the Parent Portal and WhatsApp Bot automatically recognize all linked children and handle each child's fee lock and report card independently."
    )
    add_steps(doc, [
        ("Open Parents Registry", "Navigate to Registry & Users -> Parents (/parents)."),
        ("Create or Edit Parent", "Enter parent name, email, and WhatsApp phone number (e.g., 0803...), then search and attach all of their enrolled children."),
    ])
    add_screenshot(doc, "12_admin_parents.png", "Figure 2.8 — Parents Registry & Multi-Child Account Linking")

    add_section_heading(doc, "2.8", "Master Academic Broadsheet")
    add_body(
        doc,
        "The Master Broadsheet (/results/broadsheet) compiles every student's subject totals, grand total, term average, and class position in a single matrix, "
        "with 1-click bulk report card PDF and annual dossier booklet downloads."
    )
    add_steps(doc, [
        ("Filter Class & Term", "Go to Academics -> Broadsheet (/results/broadsheet) and choose the Session, Term, Class, and Section."),
        ("Review Rankings & Averages", "Inspect subject scores, class highest/lowest/average metrics, and student positions."),
        ("Download Bulk Cards / Booklets", "Click Download Report Cards or Download Booklets to generate a combined print-ready PDF for the entire class."),
    ])
    add_screenshot(doc, "13_admin_broadsheet.png", "Figure 2.9 — Academic Master Broadsheet & Bulk Result Publishing")

    add_section_heading(doc, "2.9", "Report Card Templates & Customization")
    add_body(
        doc,
        "Schools can choose from 8 free professional Report Card designs (Compact, Elegant, Classic, Heritage, Nordic, Signature, Riverdale, and Greenwood) "
        "and toggle positions, attendance, psychomotor/affective traits, QR verification codes, signatures, next-term resumption dates, and debtor result-blocking."
    )
    add_steps(doc, [
        ("Open Report Card Settings", "Go to Control Panel -> Settings -> Report Card Templates (/settings/templates)."),
        ("Pick a Design & Preview", "Click any of the 8 visual template cards and click Preview to inspect a live report card rendered with your school's real student scores."),
        ("Configure Options & Save", "Toggle Psychomotor traits, QR verification, signatures, and Debtor Lock (blocks unpaid students from downloading results via Parent Portal/WhatsApp), then click Save Settings."),
    ])
    add_screenshot(doc, "14_admin_report_card_templates.png", "Figure 2.10 — Report Card Design Gallery (8 Free Templates) & Result Toggles")
    add_screenshot(doc, "15_admin_report_card_preview.png", "Figure 2.11 — Rendered Official Student Report Card (Elegant Template)", portrait=True)

    add_section_heading(doc, "2.10", "More Features Hub, Marketplace Plugins & School Settings")
    add_body(
        doc,
        "From Control Panel -> More Features (/more-features), Marketplace (/marketplace), and Settings (/settings), Administrators manage school branding (logo, motto, address), "
        "CA/Exam mark weights (e.g., 20/20/60), certificates, admission letters, promotions, audit logs, and full database/file backups."
    )
    add_screenshot(doc, "16_admin_more_features.png", "Figure 2.12 — More Features Administrative Hub")
    add_screenshot(doc, "16b_admin_settings.png", "Figure 2.13 — School Branding, Assessment Weights & System Settings")
    add_screenshot(doc, "16c_admin_marketplace.png", "Figure 2.14 — AcademyHub Add-On Marketplace (CBT, Procurement, WhatsApp Bot, Biometrics & More)")

    # ══════════════════════════════════════════════════════════════════════
    # CHAPTER 3: BURSAR & FINANCIAL MANAGEMENT PORTAL
    # ══════════════════════════════════════════════════════════════════════
    add_chapter_banner(
        doc,
        "Chapter 3",
        "Bursar & Financial Operations Portal",
        "Class fees, full/half/% fee tracking, debtors & exam clearance lists, custom receipts & signatures, staff payroll, procurement & cash flow.",
    )

    add_section_heading(doc, "3.1", "Bursar Financial Command Dashboard")
    add_body(
        doc,
        "When the School Bursar signs in, they get a dedicated Finance & Operations sidebar with direct 1-click access to Billing & Fees, Receipt Designs, "
        "Salaries & Payroll, WhatsApp Desk, Accounts Overview, Payment Gateway, Procurement, Cash Flow, and Staff Timesheets."
    )
    add_screenshot(doc, "17_bursar_dashboard.png", "Figure 3.1 — Bursar Financial Dashboard & Dedicated Finance Sidebar")

    add_section_heading(doc, "3.2", "Step 1 — Assigning Class Fee Structures & Discounts")
    add_body(
        doc,
        "Before recording student payments, set each class's expected fee in the Fee Structures tab so AcademyHub can automatically detect "
        "whether any payment is Full (100%), Half (50%), or any percentage, and compute exact remaining balances."
    )
    add_steps(doc, [
        ("Open Fee Structures Tab", "Go to Billing & Fees (/billing) and click the Fee Structures tab at the top."),
        ("Check Missing Class Alerts", "If any class does not yet have a fee assigned, a yellow alert strip lists those classes at the top — click any class chip to pre-select it."),
        ("Assign Single or Bulk Class Fees", "Select a class (or tick multiple classes under 'Bulk Apply to Multiple Classes at Once'), choose Category (e.g., Tuition), Session, Term, enter Amount Due (₦), and click Save."),
        ("Apply Student Scholarships / Concessions", "Open the Discounts & Scholarships tab to grant percentage (e.g., 50% Staff Child, 100% Scholarship) or fixed Naira waivers to specific students. Their personal 100% fee target adjusts automatically across Billing, Receipts, and WhatsApp!"),
    ])
    add_screenshot(doc, "21_bursar_fee_structures.png", "Figure 3.2 — Class Fee Structures Setup with Bulk Multi-Class Assignment")
    add_screenshot(doc, "22_bursar_discounts.png", "Figure 3.3 — Student Fee Discounts, Concessions & Scholarships")

    add_section_heading(doc, "3.3", "Step 2 — Recording Student Payments (Full, Half & Percentage Presets)")
    add_body(
        doc,
        "Recording a cash, bank transfer, or POS fee payment takes less than 10 seconds and immediately generates an official numbered PDF receipt."
    )
    add_steps(doc, [
        ("Smart Student Search", "In the Transactions tab (/billing), type the student's name, class/section, admission number, or parent phone. Optional class pills above the search box narrow results to one class. Notice each dropdown result already displays '✓ Paid Full (100%)', '◐ 50% Paid · Bal ₦...', or '0% · Due ₦...' so twins or already-paid students are never confused!"),
        ("Review Student Ledger & Progress Bar", "Selecting a student reveals their Current Term Due, Past Arrears, Total Paid, Net Balance Due, and a visual Current Term Completion progress bar."),
        ("Select Term, Method & Amount", "Verify Category (e.g., Tuition), Session, and Term. Choose Cash, Transfer, or POS. Use the Smart Fee Percentage Presets — Full (100%), 75%, Half (50%), 25%, or Clear Bal — or type any custom amount. A live preview banner beneath the input confirms the exact resulting percentage and remaining balance."),
        ("Save & Print Receipt", "Click Confirm & Record Payment. To fix any mistake later (wrong student, wrong term, or wrong amount), click the three-dot (⋮) menu on the row in Recent Payments and select Edit Payment, Void Payment, or Delete Payment."),
    ])
    add_screenshot(doc, "18_bursar_billing_terminal.png", "Figure 3.4 — Billing Cashier Terminal with Student Search & Smart Percentage Presets")
    add_screenshot(doc, "18b_bursar_recent_payments.png", "Figure 3.5 — Recent Payments Table Showing Live '% Paid' Badges, Remaining Balances & 3-Dot Action Menu")

    add_section_heading(doc, "3.4", "Tracking Full (100%), Half (50%), Part-Paid & Unpaid Students")
    add_body(
        doc,
        "Even when your school has thousands of payment records, AcademyHub gives you three instant ways to know who paid in full, who paid half/part, and who hasn't paid:"
    )
    add_steps(doc, [
        ("Filter Recent Payments by Fee Status", "In the Transactions tab filter bar, open the 'All Fee Statuses' dropdown and select Paid Full (100%), Part Paid (1%–99%), Paid >= 50%, or Paid < 50%."),
        ("Outstanding Balances (Debtors) Tab", "Click the Outstanding Balances tab (/billing?tab=debtors). Use the 1-click filter pills — All Owing, Part Paid (1%–99%), Paid >= 50%, Below 50%, or Unpaid (0%) — to separate partial payers from zero-payment debtors, and click Collect Fee on any row to prefill their exact remaining balance."),
        ("Class Fee Register & Exam Clearance Roster", "Click Class Fee Register (/billing?tab=class-register). Keep 'All Classes (Whole School)' selected to see everyone across the school, or pick a specific class/arm. Click any status pill (e.g., Paid Full 100%, Part Paid 1%–99%, Paid >= 50%) and click 'Print / PDF List' or 'Export CSV' to print an instant Exam Clearance or Fee Drive sheet!"),
    ])
    add_screenshot(doc, "19_bursar_billing_debtors.png", "Figure 3.6 — Outstanding Balances & Debtors Register with Part-Paid / >=50% / Unpaid Filter Pills")
    add_screenshot(doc, "20_bursar_class_fee_register.png", "Figure 3.7 — Whole-School & Class Fee Register with Completion Progress Bars & Printable Clearance PDF")

    add_section_heading(doc, "3.5", "Receipt Designs Gallery (6 Templates) & Handwritten Signature Studio")
    add_body(
        doc,
        "Just like Report Cards, Bursars can choose from 6 single-page A4 official Payment Receipt designs and auto-generate realistic fountain-pen cursive signatures "
        "simply by typing a name (or uploading a scanned signature image)."
    )
    add_steps(doc, [
        ("Open Receipt Designs", "Click Receipt Designs in the Bursar sidebar (or click 'Receipt Designs & Signatures' in the Billing header)."),
        ("Choose From 6 Receipt Templates", "Select Royal Wave (Navy & Gold waves), Classic Monochrome (Ink-Saver), Greenwood Emerald, Nordic Minimal, Royal Heritage, or Compact Voucher. Click Preview on any card to inspect it live."),
        ("Create or Upload Signatures", "In Section 2 (Signature Studio), configure both Bursar and Principal signatories: choose 'Write Name' and type any name or initials (e.g., 'Amina Bello' or 'yk'), pick Handwriting Style (Classic Flourish, Executive Loop, or Clean Script) and Pen Ink Color, or switch to 'Upload Image' / 'Blank Line'."),
        ("Save Settings", "Click Save Receipt Settings. Every receipt downloaded by the Bursar, Parent Portal, or sent via the WhatsApp Bot immediately uses your selected design and signatures!"),
    ])
    add_screenshot(doc, "23_bursar_receipt_designs.png", "Figure 3.8 — Bursar Receipt Designs Gallery (6 Single-Page A4 Templates)")
    add_screenshot(doc, "23b_bursar_signature_studio.png", "Figure 3.9 — Auto Handwritten Signature Generator & Image Upload Studio")
    add_screenshot(doc, "24_bursar_receipt_preview.png", "Figure 3.10 — Official Single-Page A4 Payment Receipt Output with Generated Handwritten Signatures", portrait=True)

    add_section_heading(doc, "3.6", "Staff Salaries, Teacher Salary Profiles & Monthly Payroll")
    add_body(
        doc,
        "The Salaries & Payroll module (/salaries) provides full CRUD over every teacher and staff member's salary structure, immutable salary revision history, "
        "1-click monthly payroll generation, partial/full salary payment recording, attendance-deduction sync, and single-page PDF payslips."
    )
    add_steps(doc, [
        ("Create Staff Salary Profiles", "Open Salaries & Payroll (/salaries) -> Staff Salary Profiles tab -> click New Salary Profile. Enter the staff member's Base Salary, Allowances, Recurring Deductions, and Bank/NUBAN details. Every future salary increment or change is automatically logged in their Salary History timeline."),
        ("Generate Monthly Payroll", "In the Monthly Payroll tab, select the Pay Month & Year and click Generate Monthly Payroll to create payroll entries for all active profiled staff."),
        ("Record Salary Payments & Download Payslips", "Use 'Mark All Paid' for bulk disbursement, or click the 3-dot (⋮) menu on any teacher to Record/Edit Payment (supports partial payments, bonuses, and 1-click Sync Attendance deductions), view their full Salary History drawer, or download their A4 PDF Payslip."),
    ])
    add_screenshot(doc, "25_bursar_salaries_payroll.png", "Figure 3.11 — Staff Salaries & Monthly Payroll Workspace")

    add_section_heading(doc, "3.7", "Procurement, Physical Asset Register & Cash Flow Treasury")
    add_body(
        doc,
        "Log all school purchases, operational expenses, vendor invoices, and physical classroom/laboratory assets in Procurement (/procurement), "
        "filter expenditure by specific Month & Year, and monitor net institutional liquidity in Cash Flow (/procurement/cash-flow)."
    )
    add_steps(doc, [
        ("Record Purchase or Physical Asset", "Open Procurement (/procurement) and click New Purchase / Asset. Enter item description, category, Quantity, and Unit Price (Total Amount calculates automatically as you type). Tick 'Track as Physical School Asset' to assign room location and condition, attach a receipt photo/PDF, and save."),
        ("Filter by Month & Export CSV", "Open the Date Range dropdown and choose 'By Specific Month' to step through any Month & Year with '<' and '>' arrows, updating the table, Selected Month KPI card, and CSV export."),
        ("Monitor Institutional Cash Flow", "Click Cash Flow (/procurement/cash-flow) to compare verified Tuition Inflows against Procurement Outflows, net surplus/liquidity, and category spend distribution."),
    ])
    add_screenshot(doc, "26_bursar_procurement.png", "Figure 3.12 — Procurement & Physical Asset Register with Month Filter")
    add_screenshot(doc, "26b_bursar_cashflow.png", "Figure 3.13 — Institutional Cash Flow & Treasury Ledger")

    # ══════════════════════════════════════════════════════════════════════
    # CHAPTER 4: TEACHER & ACADEMIC OPERATIONS PORTAL
    # ══════════════════════════════════════════════════════════════════════
    add_chapter_banner(
        doc,
        "Chapter 4",
        "Teacher & Educator Portal",
        "Recording CA & Exam scores, marking daily attendance, building CBT exams, and managing classroom schedules.",
    )

    add_section_heading(doc, "4.1", "Teacher Educator Dashboard")
    add_body(
        doc,
        "Teachers sign in via the Staff tab to a streamlined, distraction-free workspace showing only their allocated classes, subjects, "
        "recent score submissions, timetable, and teaching tools (no administrative or financial clutter)."
    )
    add_screenshot(doc, "27_teacher_dashboard.png", "Figure 4.1 — Teacher Educator Dashboard")

    add_section_heading(doc, "4.2", "Continuous Assessment (CA1, CA2) & Exam Score Entry")
    add_body(
        doc,
        "Teachers enter CA1, CA2, and Exam marks in a fast spreadsheet-style grid (/results/entry) that enforces maximum mark limits, "
        "auto-computes Totals, Grades, and Subject Positions, and supports CSV score upload/export."
    )
    add_steps(doc, [
        ("Select Allocated Class & Subject", "Navigate to Academics -> Score Entry (/results/entry) and choose Session, Term, Class, Section, and Subject."),
        ("Enter Scores", "Type CA1, CA2, and Exam scores for each student. Totals and letter grades compute automatically and highlight any out-of-range input."),
        ("Save & Submit for Review", "Click Save Scores to store drafts or Submit to forward completed subject scores to the School Administrator for Broadsheet publishing."),
    ])
    add_screenshot(doc, "28_teacher_score_entry.png", "Figure 4.2 — Teacher CA & Examination Score Entry Grid")

    add_section_heading(doc, "4.3", "Daily Class Attendance & Parent Excuse Requests")
    add_body(
        doc,
        "Class Teachers (or staff with attendance permission) mark daily student attendance (/attendance) as Present, Late, Absent, or Excused, "
        "and review absence excuse requests submitted by parents."
    )
    add_steps(doc, [
        ("Open Attendance Register", "Go to Academics -> Attendance (/attendance), verify the Date, Class, and Section."),
        ("Mark Statuses Quickly", "Use 'Mark All Present' first, then tap Absent, Late, or Excused only for exceptions, and click Save Attendance. Attendance totals feed automatically into each student's term Report Card."),
    ])
    add_screenshot(doc, "29_teacher_attendance.png", "Figure 4.3 — Daily Student Class Attendance Register")

    add_section_heading(doc, "4.4", "Computer-Based Testing (CBT) & Institutional Timetable")
    add_body(
        doc,
        "With the CBT module (/cbt), teachers author timed multiple-choice and theory assessments with randomized question shuffling, "
        "unique exam Access Codes (e.g., MTH2027), automatic objective grading, and printable exam question papers."
    )
    add_steps(doc, [
        ("Create CBT Exam", "Navigate to Teaching Tools -> CBT Exams (/cbt) and click Create Exam. Set Title, Class, Subject, Duration (minutes), and Access Code."),
        ("Add Questions & Publish", "Open the Exam Editor to add Multiple-Choice (MCQ) or Theory questions (or bulk import from sample template), then set Status to Published so students can sit the exam."),
        ("Check Timetable", "Open Academics -> Timetable (/timetable) to view daily period schedules or download a print-ready PDF timetable."),
    ])
    add_screenshot(doc, "30_teacher_cbt_exams.png", "Figure 4.4 — CBT Exam Management & Access Code Control")
    add_screenshot(doc, "31_teacher_timetable.png", "Figure 4.5 — Institutional Class & Teacher Timetable")

    # ══════════════════════════════════════════════════════════════════════
    # CHAPTER 5: PROPRIETOR EXECUTIVE PORTAL
    # ══════════════════════════════════════════════════════════════════════
    add_chapter_banner(
        doc,
        "Chapter 5",
        "Proprietor Executive Oversight Portal",
        "Real-time executive visibility into revenue, debtors, payroll, academic performance, and parent support.",
    )

    add_section_heading(doc, "5.1", "Proprietor Executive Dashboard & Analytics Intelligence")
    add_body(
        doc,
        "The Proprietor role provides 360-degree executive oversight across finances, payroll, attendance, and academics without risk of accidental "
        "data edits. Proprietors can inspect Academic Broadsheets, Hall of Fame, Tuition & Debtors, Salaries & Payroll, Cash Flow Intelligence, "
        "Staff Timesheets, School Analytics (/analytics), and the WhatsApp Parent Support Desk (/whatsapp-desk)."
    )
    add_screenshot(doc, "32_proprietor_dashboard.png", "Figure 5.1 — Proprietor Executive Oversight Dashboard")
    add_screenshot(doc, "33_proprietor_analytics.png", "Figure 5.2 — School Analytics & Performance Intelligence")
    add_screenshot(doc, "34_proprietor_whatsapp_desk.png", "Figure 5.3 — WhatsApp Parent Support Desk (Bursar & Proprietor Exclusive)")

    # ══════════════════════════════════════════════════════════════════════
    # CHAPTER 6: PARENT FAMILY PORTAL
    # ══════════════════════════════════════════════════════════════════════
    add_chapter_banner(
        doc,
        "Chapter 6",
        "Parent & Guardian Family Portal",
        "Monitoring multiple children, downloading official receipts & report cards, paying fees, and submitting absence excuses.",
    )

    add_section_heading(doc, "6.1", "Multi-Child Family Dashboard, Receipts & Report Cards")
    add_body(
        doc,
        "Parents sign in via the Parent tab on `/login` to view all of their linked children in one unified Family Dashboard (/parents/dashboard). "
        "Parents can switch seamlessly between children, check real-time attendance and fee balances, download official single-page PDF Payment Receipts "
        "for every recorded transaction, and download term Report Cards (automatically gated per child if Debtor Lock is enabled and fees are unpaid)."
    )
    add_steps(doc, [
        ("Switch Between Linked Children", "At the top of the Parent Dashboard, click any child's card/pill (e.g., Fatima Usman in JSS 1 or Sadiq Usman in Basic 4) to view that child's academic and fee records."),
        ("Download Official Payment Receipts", "In the Fee Payment History section, click Download Receipt next to any transaction to get the stamped & signed official PDF receipt."),
        ("Download Term Report Card", "Click Download Report Card to get the child's official term result PDF once fees are cleared."),
        ("Submit Absence Excuse Request", "Open Excuse Request (/parents/excuse-requests) in the sidebar, choose the child, date(s), and reason (e.g., medical appointment), and submit for class-teacher approval."),
    ])
    add_screenshot(doc, "35_parent_dashboard.png", "Figure 6.1 — Parent Multi-Child Family Dashboard with Fee & Result Access")
    add_screenshot(doc, "36_parent_excuse_requests.png", "Figure 6.2 — Parent Attendance Excuse Request Submission")

    # ══════════════════════════════════════════════════════════════════════
    # CHAPTER 7: STUDENT PORTAL & LIVE CBT PORTAL
    # ══════════════════════════════════════════════════════════════════════
    add_chapter_banner(
        doc,
        "Chapter 7",
        "Student Learning & CBT Examination Portal",
        "Accessing personal results, study resources, and sitting timed Computer-Based Tests.",
    )

    add_section_heading(doc, "7.1", "Student Personal Dashboard & Term Results")
    add_body(
        doc,
        "Students log in via the Student tab on `/login` using their Admission Number and password to view their personal attendance rate, "
        "subject averages, published Term Results (/student/results), Hall of Fame rankings, Homework assignments, and E-Learning notes."
    )
    add_screenshot(doc, "37_student_dashboard.png", "Figure 7.1 — Student Personal Learning Dashboard (/student/dashboard)")
    add_screenshot(doc, "38_student_results.png", "Figure 7.2 — Student Term Subject Scores & Grade Breakdown (/student/results)")

    add_section_heading(doc, "7.2", "Sitting a Live CBT Exam (/cbt/portal)")
    add_body(
        doc,
        "During ICT lab exams, students can launch assessments directly from `/cbt/portal` without needing email accounts — simply entering their "
        "Admission Number and the teacher's Exam Access Code (e.g., MTH2027)."
    )
    add_steps(doc, [
        ("Open CBT Portal", "Open https://yourschool.academyhub.com.ng/cbt/portal on any lab PC or tablet."),
        ("Enter Admission No. & Access Code", "Type the student's Admission Number (e.g., GMA-26-001) and Exam Access Code (e.g., MTH2027), then click Start Exam."),
        ("Answer & Submit Before Timer Ends", "Navigate questions using Next/Previous or the question palette; answers auto-save continuously and submit automatically if the countdown timer expires."),
    ])
    add_screenshot(doc, "39_cbt_student_portal.png", "Figure 7.3 — Dedicated Student CBT Examination Entry Terminal (/cbt/portal)")

    # ══════════════════════════════════════════════════════════════════════
    # CHAPTER 8: WHATSAPP AI BOT & BIOMETRICS OPERATIONS REFERENCE
    # ══════════════════════════════════════════════════════════════════════
    add_chapter_banner(
        doc,
        "Chapter 8",
        "WhatsApp AI Bot & Biometric Operations Guide",
        "24/7 parent self-service via official Meta WhatsApp Cloud API and ZKTeco K40 fingerprint attendance.",
    )

    add_section_heading(doc, "8.1", "WhatsApp AI Parent Assistant — Commands & Multi-Child Rules")
    add_body(
        doc,
        "AcademyHub connects to the official Meta WhatsApp Cloud API so verified parents can message the school's WhatsApp number in natural language "
        "(English, Hausa, Pidgin, etc.) to check balances, request official PDF receipts, check attendance, or receive PDF report cards instantly."
    )
    add_styled_table(
        doc,
        ["What the Parent Sends on WhatsApp", "What AcademyHub Bot Does Automatically"],
        [
            ['"Send me my child\'s report card"', "Checks every linked child individually: sends PDF report cards immediately for cleared children, and politely states remaining fee balance for any child with unpaid tuition."],
            ['"Send me receipt" / "I need my payment receipt"', "Generates the school's active single-page A4 Payment Receipt PDF (with custom design & signatures) and delivers it directly as a WhatsApp document attachment."],
            ['"How much school fees is remaining?"', "Computes live term fee due, discounts, cumulative paid, and remaining balance per child from BillingService."],
            ['"Did my child attend school today?"', "Checks today's class/biometric attendance log and replies with exact arrival/attendance status."],
            ['"I have a complaint / speak to bursar"', "Opens a tracked ticket on the Bursar & Proprietor WhatsApp Desk (/whatsapp-desk) — hidden from general school admins for privacy."],
        ],
    )
    add_callout(
        doc,
        "Credit-Saving Tip (Meta 1,000 Free Service Conversations / Month)",
        "Parent-initiated WhatsApp messages open a 24-hour free service window on Meta Cloud API — sending text replies AND PDF report card/receipt attachments inside that 24-hour reply window costs zero extra template charges.",
        "tip",
    )

    add_section_heading(doc, "8.2", "ZKTeco K40 Biometric Scanner & End-of-Term Checklist")
    add_steps(doc, [
        ("Assign K40 Biometric IDs", "Open K40 Control Center (/biometrics), click Auto-Assign K40 UIDs (or download the K40 Enrolment PDF sheet), and enroll fingerprints on the ZKTeco K40 terminal using each student/staff member's UID."),
        ("Real-Time Scan Ingestion", "Point the K40 device ADMS/Push server to your AcademyHub domain. Scans mark Present/Late automatically based on Western/Islamic shift thresholds."),
        ("Closing for School Holidays", "On the last day of term, pause attendance or close the active term in Academic Sessions (/academic-sessions) so automated absent-marking pauses over the holiday while Bursars continue recording next-term payments seamlessly."),
    ])

    doc.save(OUTPUT_DOCX)
    size_kb = os.path.getsize(OUTPUT_DOCX) // 1024
    print(f"MANUAL_GENERATED={OUTPUT_DOCX} ({size_kb} KB)")


if __name__ == "__main__":
    build_manual()
