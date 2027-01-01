"""
AcademyHub Illustrated FAQ & Troubleshooting Guide Generator (.docx)
Creates a clean, categorized, print-ready Word FAQ document with real solutions
and annotated screenshots from the isolated Greenfield Model Academy demo portal.
"""

import os
from io import BytesIO
from PIL import Image, ImageOps
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import qn, nsdecls

SCREENSHOT_DIR = r"C:\Users\AI ACADEMY\.gemini\antigravity\brain\2b404f2c-700b-47b4-bce5-10819f42bd95\scratch\manual_screenshots"
OUTPUT_DOCX = r"c:\Users\AI ACADEMY\Desktop\Projects\AcademyHub\docs\AcademyHub_FAQ_With_Screenshots.docx"

HEX_NAVY = "0B2A5B"
HEX_AMBER = "D97706"
HEX_TEAL = "0F766E"
HEX_LIGHT_BG = "F8FAFC"
HEX_Q_BG = "EFF6FF"
HEX_SOL_BG = "ECFDF5"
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


def add_category_banner(doc, cat_num: str, title: str, desc: str, first: bool = False):
    if not first:
        doc.add_page_break()
    tbl = doc.add_table(rows=1, cols=1)
    tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    cell = tbl.cell(0, 0)
    set_cell_shading(cell, HEX_NAVY)
    set_cell_margins(cell, top=150, bottom=150, left=200, right=200)

    p1 = cell.paragraphs[0]
    p1.paragraph_format.space_after = Pt(2)
    r1 = p1.add_run(cat_num.upper())
    r1.font.name = "Calibri"
    r1.font.size = Pt(9)
    r1.font.bold = True
    r1.font.color.rgb = RGBColor(0xFC, 0xD3, 0x4D)

    p2 = cell.add_paragraph()
    p2.paragraph_format.space_after = Pt(3)
    r2 = p2.add_run(title)
    r2.font.name = "Calibri"
    r2.font.size = Pt(16.5)
    r2.font.bold = True
    r2.font.color.rgb = RGB_WHITE

    p3 = cell.add_paragraph()
    p3.paragraph_format.space_after = Pt(0)
    r3 = p3.add_run(desc)
    r3.font.name = "Calibri"
    r3.font.size = Pt(9.8)
    r3.font.color.rgb = RGBColor(0xDB, 0xEA, 0xFE)

    sp = doc.add_paragraph()
    sp.paragraph_format.space_after = Pt(6)


def add_screenshot(doc, filename: str, caption: str, portrait: bool = False):
    img_path = os.path.join(SCREENSHOT_DIR, filename)
    if not os.path.exists(img_path):
        print(f"WARNING: Missing {img_path}")
        return

    with Image.open(img_path) as im:
        im = im.convert("RGB")
        max_w = 1050 if portrait else 1450
        if im.width > max_w:
            ratio = max_w / float(im.width)
            im = im.resize((max_w, int(im.height * ratio)), Image.Resampling.LANCZOS)
        im = ImageOps.expand(im, border=2, fill=(203, 213, 225))
        buf = BytesIO()
        im.save(buf, format="JPEG", quality=88, optimize=True)
        buf.seek(0)

    p_img = doc.add_paragraph()
    p_img.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_img.paragraph_format.space_before = Pt(4)
    p_img.paragraph_format.space_after = Pt(2)
    p_img.paragraph_format.keep_with_next = True
    p_img.add_run().add_picture(buf, width=Inches(4.0 if portrait else 6.15))

    p_cap = doc.add_paragraph()
    p_cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_cap.paragraph_format.space_before = Pt(0)
    p_cap.paragraph_format.space_after = Pt(10)
    rc = p_cap.add_run(caption)
    rc.font.name = "Calibri"
    rc.font.size = Pt(8.8)
    rc.font.italic = True
    rc.font.color.rgb = RGB_MUTED


def add_faq_item(doc, q_num: str, question: str, solution_summary: str, steps: list, screenshot: str, caption: str, portrait: bool = False):
    # Question Box
    qtbl = doc.add_table(rows=1, cols=1)
    qtbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    qc = qtbl.cell(0, 0)
    set_cell_shading(qc, HEX_Q_BG)
    set_cell_margins(qc, top=90, bottom=90, left=140, right=140)
    qc._tc.get_or_add_tcPr().append(parse_xml(
        f'<w:tcBorders {nsdecls("w")}>'
        f'  <w:left w:val="single" w:sz="18" w:space="0" w:color="1D4ED8"/>'
        f'  <w:top w:val="single" w:sz="4" w:space="0" w:color="{HEX_BORDER}"/>'
        f'  <w:right w:val="single" w:sz="4" w:space="0" w:color="{HEX_BORDER}"/>'
        f'  <w:bottom w:val="single" w:sz="4" w:space="0" w:color="{HEX_BORDER}"/>'
        f'</w:tcBorders>'
    ))
    qp = qc.paragraphs[0]
    qp.paragraph_format.space_after = Pt(0)
    qp.paragraph_format.keep_with_next = True
    rq1 = qp.add_run(f"FAQ {q_num}: ")
    rq1.font.name = "Calibri"
    rq1.font.size = Pt(11.5)
    rq1.font.bold = True
    rq1.font.color.rgb = RGB_BLUE
    rq2 = qp.add_run(question)
    rq2.font.name = "Calibri"
    rq2.font.size = Pt(11.5)
    rq2.font.bold = True
    rq2.font.color.rgb = RGB_NAVY

    # Solution Summary
    sp = doc.add_paragraph()
    sp.paragraph_format.space_before = Pt(5)
    sp.paragraph_format.space_after = Pt(4)
    sp.paragraph_format.line_spacing = 1.16
    rs_lbl = sp.add_run("Solution: ")
    rs_lbl.font.name = "Calibri"
    rs_lbl.font.size = Pt(10.2)
    rs_lbl.font.bold = True
    rs_lbl.font.color.rgb = RGB_TEAL
    rs_txt = sp.add_run(solution_summary)
    rs_txt.font.name = "Calibri"
    rs_txt.font.size = Pt(10.2)
    rs_txt.font.color.rgb = RGB_TEXT

    # Action Steps
    for idx, (lead, detail) in enumerate(steps, start=1):
        stp = doc.add_paragraph()
        stp.paragraph_format.left_indent = Inches(0.22)
        stp.paragraph_format.space_before = Pt(1)
        stp.paragraph_format.space_after = Pt(2.5)
        stp.paragraph_format.line_spacing = 1.14
        r_a = stp.add_run(f"{idx}. {lead}: ")
        r_a.font.name = "Calibri"
        r_a.font.size = Pt(9.8)
        r_a.font.bold = True
        r_a.font.color.rgb = RGB_NAVY
        r_b = stp.add_run(detail)
        r_b.font.name = "Calibri"
        r_b.font.size = Pt(9.8)
        r_b.font.color.rgb = RGB_TEXT

    if screenshot:
        add_screenshot(doc, screenshot, caption, portrait=portrait)


def build_faq():
    os.makedirs(os.path.dirname(OUTPUT_DOCX), exist_ok=True)
    doc = Document()

    for section in doc.sections:
        section.page_width = Inches(8.27)
        section.page_height = Inches(11.69)
        section.top_margin = Inches(0.75)
        section.bottom_margin = Inches(0.75)
        section.left_margin = Inches(0.85)
        section.right_margin = Inches(0.85)
        section.different_first_page_header_footer = True

        hp = section.header.paragraphs[0]
        hp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        hr = hp.add_run("AcademyHub Illustrated FAQ & Troubleshooting Guide")
        hr.font.name = "Calibri"
        hr.font.size = Pt(8.5)
        hr.font.color.rgb = RGB_MUTED

        fp = section.footer.paragraphs[0]
        fp.alignment = WD_ALIGN_PARAGRAPH.RIGHT
        add_page_number_fields(fp)

    # Cover Header
    cov = doc.add_table(rows=1, cols=1)
    cov.alignment = WD_TABLE_ALIGNMENT.CENTER
    cc = cov.cell(0, 0)
    set_cell_shading(cc, HEX_NAVY)
    set_cell_margins(cc, top=260, bottom=260, left=240, right=240)

    c0 = cc.paragraphs[0]
    c0.paragraph_format.space_after = Pt(6)
    rc0 = c0.add_run("FREQUENTLY ASKED QUESTIONS & SOLUTIONS")
    rc0.font.name = "Calibri"
    rc0.font.size = Pt(10)
    rc0.font.bold = True
    rc0.font.color.rgb = RGBColor(0xFC, 0xD3, 0x4D)

    c1 = cc.add_paragraph()
    c1.paragraph_format.space_after = Pt(8)
    rc1 = c1.add_run("AcademyHub Illustrated FAQ Guide")
    rc1.font.name = "Calibri"
    rc1.font.size = Pt(24)
    rc1.font.bold = True
    rc1.font.color.rgb = RGB_WHITE

    c2 = cc.add_paragraph()
    c2.paragraph_format.space_after = Pt(0)
    rc2 = c2.add_run(
        "Practical answers with step-by-step solutions and live portal screenshots for School Admins, "
        "Bursars, Teachers, Proprietors, Parents, and Students."
    )
    rc2.font.name = "Calibri"
    rc2.font.size = Pt(11)
    rc2.font.color.rgb = RGBColor(0xE2, 0xE8, 0xF0)

    sp0 = doc.add_paragraph()
    sp0.paragraph_format.space_before = Pt(10)

    # ── CATEGORY 1: LOGIN & ACCOUNT ACCESS ──
    add_category_banner(
        doc,
        "Section 1",
        "Login, Access & Onboarding FAQs",
        "Common questions about Staff, Parent, and Student sign-in and school setup.",
        first=True,
    )

    add_faq_item(
        doc,
        "1.1",
        "My Parent or Student account says 'role mismatch' or won't log in — why?",
        "The /login page has 3 separate tabs at the top (Staff, Parent, Student). Staff use the Staff tab, Parents must click the Parent tab, and Students must click the Student tab and sign in with their Admission Number (not email).",
        [
            ("For Staff (Admin, Bursar, Teacher, Proprietor)", "Keep the Staff tab selected and enter your email + password."),
            ("For Parents", "Click the Parent tab first, then enter your parent email + password."),
            ("For Students", "Click the Student tab, enter your Admission Number (e.g., GMA-26-001) + password."),
        ],
        "03_login_parent.png",
        "Screenshot 1.1 — Switching to the Parent (or Student) tab on the school login page.",
    )

    add_faq_item(
        doc,
        "1.2",
        "How do I onboard hundreds of students quickly without typing them one by one?",
        "Use the Bulk Student Import tool to upload an Excel/CSV spreadsheet of your entire student roster in seconds.",
        [
            ("Open Bulk Imports", "Go to Control Panel -> More Features -> Bulk Imports (/imports/students)."),
            ("Download & Fill Template", "Download the sample CSV/Excel template, fill student names, classes, sections, and guardian phones, then upload to import all records cleanly."),
        ],
        "40_admin_bulk_import.png",
        "Screenshot 1.2 — Bulk Student Import Screen (/imports/students).",
    )

    # ── CATEGORY 2: BILLING, FEES & RECEIPTS ──
    add_category_banner(
        doc,
        "Section 2",
        "Billing, Fees, Partial Payments & Receipts FAQs",
        "Managing class fees, full/half/% payments, receipt mistakes, custom signatures, and fee clearance.",
    )

    add_faq_item(
        doc,
        "2.1",
        "How does the system know if a student paid Full (100%), Half (50%), or another percentage?",
        "You assign each class its official fee once in Billing & Fees -> Fee Structures. Every payment recorded for a student in that class is automatically compared against their class fee (minus any student discount) to calculate exact % Paid and Remaining Balance.",
        [
            ("Open Fee Structures", "Go to Billing & Fees (/billing) and click the Fee Structures tab."),
            ("Assign Fees per Class", "Pick a Class (or tick multiple classes under Bulk Apply), set Category (e.g., Tuition), Session, Term, and Amount Due (₦), then click Save."),
            ("Grant Student Waivers (Optional)", "Use the Discounts & Scholarships tab for staff-child or scholarship reductions; the student's 100% target updates automatically."),
        ],
        "21_bursar_fee_structures.png",
        "Screenshot 2.1 — Assigning Class Fees in Billing & Fees -> Fee Structures.",
    )

    add_faq_item(
        doc,
        "2.2",
        "If many students pay half or partial fees, how do I find them so I don't forget their balances?",
        "AcademyHub highlights every partial payer with color-coded % badges and gives you 1-click filter pills in both Outstanding Balances and Class Fee Register.",
        [
            ("View Whole School or One Class", "Open Billing & Fees -> Class Fee Register (/billing?tab=class-register) and keep 'All Classes (Whole School)' selected or choose a class."),
            ("Filter by Percentage", "Click 'Part Paid • 1%–99%', 'Paid ≥ 50%', 'Below 50%', or 'Unpaid • 0%' to isolate exact groups immediately."),
            ("Print Clearance or Debtors List", "Click 'Print / PDF List' or 'Export CSV' to print the exact filtered list."),
        ],
        "20_bursar_class_fee_register.png",
        "Screenshot 2.2 — Whole-School Class Fee Register with 1-Click Full/Half/% Filter Pills.",
    )

    add_faq_item(
        doc,
        "2.3",
        "I recorded a payment under the wrong Term (e.g., Term 1 instead of Term 2) or wrong Student — how do I fix it?",
        "You do not need to delete and start over unless you want to. Use the 3-dot (⋮) action menu on the payment row in Recent Payments to edit the Student, Term, Session, Category, or Amount.",
        [
            ("Locate the Payment", "In Billing & Fees -> Transactions tab, scroll to Recent Payments & Transactions (or search by receipt # like REC-0004)."),
            ("Click the 3-Dot (⋮) Menu", "Select Edit Payment to fix the Student, Session, Term, or Amount, or choose Void / Delete Payment if it was a duplicate."),
        ],
        "18b_bursar_recent_payments.png",
        "Screenshot 2.3 — Recent Payments Table with Live '% Paid' Badges and 3-Dot (⋮) Edit/Delete Menu.",
    )

    add_faq_item(
        doc,
        "2.4",
        "How do I start collecting Second Term fees early without turning on Second Term attendance?",
        "Keep First Term active (or paused for holiday) in Academic Sessions. In the Billing & Fees payment form, simply change the Academic Term dropdown to 'Second Term' before clicking Confirm & Record Payment.",
        [
            ("Keep Current Term Paused/Active", "Do not activate Term 2 in Academic Sessions until school actually resumes."),
            ("Select Term 2 in Billing", "When recording an advance fee payment, pick 'Second Term' in the Academic Term field and save normally."),
        ],
        "18_bursar_billing_terminal.png",
        "Screenshot 2.4 — Selecting Academic Session, Term, and Fee Percentage Presets in Billing.",
    )

    add_faq_item(
        doc,
        "2.5",
        "How do I change the Receipt Design and replace the default 'yk' signature with our own?",
        "Open Receipt Designs in the Bursar sidebar (/billing/receipt-settings). You can pick from 6 single-page receipt layouts and either type a name to auto-generate a handwritten signature or upload a scanned PNG/JPG signature.",
        [
            ("Choose Receipt Template", "Select any of the 6 receipt designs (Royal Wave, Classic Monochrome, Greenwood Emerald, Nordic Minimal, Royal Heritage, Compact Voucher) and click Preview."),
            ("Write Name or Upload Signature", "In Signature Studio, type the Bursar and Principal names (or initials) to generate cursive fountain-pen signatures, or switch to 'Upload Image'."),
            ("Save Settings", "Click Save Receipt Settings; Bursar, Parent Portal, and WhatsApp receipts update immediately."),
        ],
        "23b_bursar_signature_studio.png",
        "Screenshot 2.5 — Bursar Signature Studio (Auto-Generated Cursive Signatures & Image Upload).",
    )

    # ── CATEGORY 3: SALARIES, PROCUREMENT & CASH FLOW ──
    add_category_banner(
        doc,
        "Section 3",
        "Staff Salaries, Procurement & Cash Flow FAQs",
        "Managing teacher payroll, salary history, monthly expenses, and school liquidity.",
    )

    add_faq_item(
        doc,
        "3.1",
        "How do I set up teacher salaries, track increments, and print monthly payslips?",
        "Use the Salaries & Payroll module (/salaries). Create each staff member's Salary Profile once; every future raise or adjustment is automatically saved in their Salary History timeline.",
        [
            ("Create Teacher Salary Profile", "Go to Salaries & Payroll -> Staff Salary Profiles -> New Salary Profile and enter Base Salary, Allowances, Deductions, and Bank details."),
            ("Generate Monthly Payroll", "On the Monthly Payroll tab, pick the month/year and click Generate Monthly Payroll, then Mark All Paid or record individual/partial payments."),
            ("Download Payslip or View History", "Click the 3-dot (⋮) menu on any staff row to download their PDF Payslip or open their Salary History drawer."),
        ],
        "25_bursar_salaries_payroll.png",
        "Screenshot 3.1 — Staff Salaries & Monthly Payroll Workspace (/salaries).",
    )

    add_faq_item(
        doc,
        "3.2",
        "How do I view Procurement expenses for a specific past month?",
        "Open Procurement (/procurement), click the Date Range dropdown, and choose 'By Specific Month' to pick any Month & Year or step backward/forward with '<' and '>' arrows.",
        [
            ("Select 'By Specific Month'", "Change the Date Range filter from 'This Month' to 'By Specific Month'."),
            ("Pick Month & Year", "Use the Month/Year dropdowns or '<' / '>' buttons; the table, Selected Month KPI card, and CSV export all update automatically."),
        ],
        "26_bursar_procurement.png",
        "Screenshot 3.2 — Procurement Register with 'By Specific Month' Filter.",
    )

    # ── CATEGORY 4: ACADEMICS, REPORT CARDS & ATTENDANCE ──
    add_category_banner(
        doc,
        "Section 4",
        "Academics, Report Cards, Attendance & Biometrics FAQs",
        "Handling holidays, class transfers, report card designs, CBT, and ZKTeco K40 scanners.",
    )

    add_faq_item(
        doc,
        "4.1",
        "When school closes for holiday, how do we stop the system from marking students Absent every day?",
        "Pause attendance (or add a School Holiday date range) inside Academic Sessions & Terms (/academic-sessions) on your closing day. Automated absent-marking stops immediately until school resumes.",
        [
            ("Open Academic Sessions", "Go to Control Panel -> More Features -> Academic Sessions (/academic-sessions)."),
            ("Enable Holiday / Pause Attendance", "Toggle Attendance Paused ON or add your holiday break dates so no absent marks are generated during vacation."),
        ],
        "06_admin_academic_sessions.png",
        "Screenshot 4.1 — Academic Sessions & Holiday Attendance Controls (/academic-sessions).",
    )

    add_faq_item(
        doc,
        "4.2",
        "How do we change the Report Card design or hide scores for unpaid debtors?",
        "Administrators can switch between 8 free report card designs and toggle Debtor Lock in Report Card Templates (/settings/templates).",
        [
            ("Open Report Card Templates", "Navigate to Control Panel -> Settings -> Report Card Templates (/settings/templates)."),
            ("Pick Template & Toggle Debtor Lock", "Select your preferred template (e.g., Elegant, Riverdale, Greenwood), toggle 'Block Debtors from Downloading Results', and click Save."),
        ],
        "14_admin_report_card_templates.png",
        "Screenshot 4.2 — Report Card Design Gallery & Settings (/settings/templates).",
    )

    add_faq_item(
        doc,
        "4.3",
        "How do I set up ZKTeco K40 fingerprint attendance for students and staff?",
        "Open K40 Control Center (/biometrics), click Auto-Assign K40 UIDs, print the K40 Enrolment PDF, and enroll each person's fingerprint on the K40 machine using their assigned UID.",
        [
            ("Auto-Assign K40 UIDs", "Go to Academics -> K40 Control Center (/biometrics) and click Auto-Assign K40 UIDs."),
            ("Enroll on Device", "Register each user's finger on the ZKTeco K40 terminal under their exact assigned ID; scans then sync live to AcademyHub."),
        ],
        "41_admin_biometrics_k40.png",
        "Screenshot 4.3 — ZKTeco K40 Biometrics Control Center (/biometrics).",
    )

    # ── CATEGORY 5: PARENTS, WHATSAPP BOT & STUDENTS ──
    add_category_banner(
        doc,
        "Section 5",
        "Parents, WhatsApp Bot & Student Portal FAQs",
        "Multi-child parent access, WhatsApp bot report cards/receipts, and student CBT.",
    )

    add_faq_item(
        doc,
        "5.1",
        "A parent has two children — one paid fees and one has not. Why couldn't they get the paid child's report card?",
        "AcademyHub evaluates each linked child independently! Both the Parent Portal and WhatsApp Bot will immediately send the PDF report card for the paid child while politely showing the remaining balance for the unpaid child.",
        [
            ("Link All Children to One Parent", "Ensure both children are linked to the same parent account in Registry & Users -> Parents (/parents)."),
            ("Independent Child Switching", "In the Parent Dashboard (/parents/dashboard), the parent can switch between children to download receipts and cleared report cards per child."),
        ],
        "35_parent_dashboard.png",
        "Screenshot 5.1 — Parent Multi-Child Family Dashboard (/parents/dashboard).",
    )

    add_faq_item(
        doc,
        "5.2",
        "Can parents download their own payment receipts or ask the WhatsApp Bot for a receipt?",
        "Yes! Parents can download any payment receipt directly from their Parent Dashboard, or simply message the school's WhatsApp Bot (e.g., 'Send me my payment receipt') to receive the official PDF attachment.",
        [
            ("Via Parent Portal", "Log in as Parent -> open Fee Payment History -> click Download Receipt."),
            ("Via WhatsApp Bot", "Message the school's WhatsApp number from the registered parent phone asking for 'receipt' — the bot sends the active A4 PDF receipt automatically."),
        ],
        "24_bursar_receipt_preview.png",
        "Screenshot 5.2 — Official Single-Page Payment Receipt Delivered to Parents & WhatsApp.",
        portrait=True,
    )

    add_faq_item(
        doc,
        "5.3",
        "Where do Bursar and Proprietor view parent complaints or WhatsApp escalation tickets?",
        "Parent escalations from WhatsApp appear exclusively in the WhatsApp Desk (/whatsapp-desk) for Bursars and Proprietors — hidden from general school admins.",
        [
            ("Open WhatsApp Desk", "Click WhatsApp Desk in the Bursar or Proprietor sidebar (/whatsapp-desk)."),
            ("Review & Resolve", "Read parent inquiries/complaints, reply, and mark tickets resolved."),
        ],
        "34_proprietor_whatsapp_desk.png",
        "Screenshot 5.3 — WhatsApp Parent Support Desk (/whatsapp-desk).",
    )

    add_faq_item(
        doc,
        "5.4",
        "How do students take a Computer-Based Test (CBT) in the ICT lab?",
        "Students visit /cbt/portal (or click Exams in their Student Dashboard), enter their Admission Number and the teacher's Exam Access Code, and answer before the countdown timer ends.",
        [
            ("Publish Exam & Share Access Code", "The teacher sets the CBT exam status to Published in /cbt and gives the class the Access Code (e.g., MTH2027)."),
            ("Student Enters /cbt/portal", "Student types Admission Number + Access Code, completes the test, and submits (or auto-submits when time expires)."),
        ],
        "39_cbt_student_portal.png",
        "Screenshot 5.4 — Student CBT Examination Entry Terminal (/cbt/portal).",
    )

    doc.save(OUTPUT_DOCX)
    print(f"FAQ_GENERATED={OUTPUT_DOCX} ({os.path.getsize(OUTPUT_DOCX) // 1024} KB)")


if __name__ == "__main__":
    build_faq()
